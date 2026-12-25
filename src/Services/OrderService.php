<?php

declare(strict_types=1);

namespace OpKit\Services;

use OpKit\Database;
use OpKit\Helpers;
use RuntimeException;

class OrderService
{
    public static function create(array $input): array
    {
        $moduleIds = $input['module_ids'] ?? [];
        if (is_string($moduleIds)) {
            $moduleIds = array_filter(explode(',', $moduleIds));
        }
        $modules = array_values(array_filter(
            ModuleService::findByIds((array) $moduleIds, true),
            fn($m) => $m['category'] !== 'free' && (int) $m['price'] > 0
        ));
        if (empty($modules)) {
            throw new RuntimeException('Pilih minimal 1 paket Pro, Tema Premium, atau Modul Add-on berbayar. Untuk Edisi Gratis, silakan langsung klik tombol Unduh Gratis di beranda.');
        }

        $loggedCustomer = CustomerAuthService::current();
        $customerId = $loggedCustomer ? (int) $loggedCustomer['id'] : null;

        $customerName = trim((string) ($input['customer_name'] ?? ($loggedCustomer['name'] ?? '')));
        $schoolName = trim((string) ($input['school_name'] ?? ($loggedCustomer['school_name'] ?? '')));
        $email = trim((string) ($input['customer_email'] ?? ($loggedCustomer['email'] ?? '')));
        $whatsapp = trim((string) ($input['customer_whatsapp'] ?? ($loggedCustomer['whatsapp'] ?? '')));
        $targetDomain = self::normalizeDomain((string) ($input['target_domain'] ?? ($loggedCustomer['target_domain'] ?? '')));
        $existingLicense = strtoupper(trim((string) ($input['existing_license_key'] ?? '')));
        $notes = trim((string) ($input['notes'] ?? ''));
        $paymentMethod = strtolower(trim((string) ($input['payment_method'] ?? 'qris')));

        if ($schoolName === '' && $customerName !== '') {
            $schoolName = $customerName;
        }
        if ($customerName === '' && $schoolName !== '') {
            $customerName = $schoolName;
        }
        if ($customerName === '' || $schoolName === '') {
            throw new RuntimeException('Nama pemesan atau nama sekolah/madrasah wajib diisi.');
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new RuntimeException('Alamat email tidak valid.');
        }
        if ($whatsapp !== '' && strlen(preg_replace('/[^0-9]/', '', $whatsapp)) < 9) {
            throw new RuntimeException('Nomor WhatsApp tidak valid.');
        }
        if ($whatsapp === '') {
            $whatsapp = '-';
        }
        if (!array_key_exists($paymentMethod, PaymentService::METHODS)) {
            $paymentMethod = 'qris';
        }

        // Simpan balik profil sekolah/WA ke akun pembeli agar checkout selanjutnya 1 klik
        if ($loggedCustomer) {
            CustomerAuthService::updateProfile((int) $loggedCustomer['id'], [
                'name' => $customerName,
                'school_name' => $schoolName,
                'whatsapp' => $whatsapp !== '-' ? $whatsapp : '',
                'target_domain' => $targetDomain,
            ]);
        }

        $subtotal = 0;
        foreach ($modules as $m) {
            $subtotal += (int) $m['price'];
        }
        $totalAmount = $subtotal;

        $orderCode = 'OPK-' . date('ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
        $now = date('Y-m-d H:i:s');
        $expiryHours = max(1, (int) SettingsService::get('payment_expiry_hours', '24'));
        $expiresAt = date('Y-m-d H:i:s', time() + ($expiryHours * 3600));
        $provider = PaymentService::activeProvider();

        $pdo = Database::pdo();
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare("
                INSERT INTO orders (
                    customer_id, order_code, customer_name, school_name, customer_email, customer_whatsapp,
                    target_domain, existing_license_key, notes, payment_method, payment_provider,
                    subtotal, total_amount, status, expires_at, created_at, updated_at
                ) VALUES (
                    ?, ?, ?, ?, ?, ?,
                    ?, ?, ?, ?, ?,
                    ?, ?, 'PENDING', ?, ?, ?
                )
            ");
            $stmt->execute([
                $customerId,
                $orderCode,
                $customerName,
                $schoolName,
                $email,
                $whatsapp,
                $targetDomain ?: null,
                $existingLicense ?: null,
                $notes ?: null,
                $paymentMethod,
                $provider,
                $subtotal,
                $totalAmount,
                $expiresAt,
                $now,
                $now,
            ]);

            $orderId = (int) $pdo->lastInsertId();
            $itemStmt = $pdo->prepare("
                INSERT INTO order_items (order_id, module_id, module_key, module_name, category, version, price)
                VALUES (?, ?, ?, ?, ?, ?, ?)
            ");
            $itemsData = [];
            foreach ($modules as $m) {
                $itemStmt->execute([
                    $orderId,
                    $m['id'],
                    $m['module_key'],
                    $m['name'],
                    $m['category'],
                    $m['version'],
                    $m['price'],
                ]);
                $itemsData[] = [
                    'module_id' => $m['id'],
                    'module_key' => $m['module_key'],
                    'module_name' => $m['name'],
                    'category' => $m['category'],
                    'version' => $m['version'],
                    'price' => $m['price'],
                ];
            }

            $orderRow = [
                'id' => $orderId,
                'order_code' => $orderCode,
                'customer_name' => $customerName,
                'school_name' => $schoolName,
                'customer_email' => $email,
                'customer_whatsapp' => $whatsapp,
                'payment_method' => $paymentMethod,
                'total_amount' => $totalAmount,
            ];

            $payment = PaymentService::createTransaction($orderRow, $itemsData);

            $upd = $pdo->prepare('UPDATE orders SET payment_provider = ?, payment_reference = ?, payment_payload = ?, updated_at = ? WHERE id = ?');
            $upd->execute([
                $payment['provider'],
                $payment['reference'],
                json_encode($payment['payload'], JSON_UNESCAPED_UNICODE),
                $now,
                $orderId,
            ]);

            $pdo->commit();
            return self::findByCode($orderCode) ?? [];
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    public static function findByCode(string $orderCode): ?array
    {
        $pdo = Database::pdo();
        $stmt = $pdo->prepare('SELECT * FROM orders WHERE order_code = ? LIMIT 1');
        $stmt->execute([trim($orderCode)]);
        $order = $stmt->fetch();
        if (!$order) {
            return null;
        }
        return self::hydrateOrder($order);
    }

    public static function findById(int $id): ?array
    {
        $pdo = Database::pdo();
        $stmt = $pdo->prepare('SELECT * FROM orders WHERE id = ? LIMIT 1');
        $stmt->execute([$id]);
        $order = $stmt->fetch();
        return $order ? self::hydrateOrder($order) : null;
    }

    public static function searchForCustomer(string $query, string $contact): array
    {
        $pdo = Database::pdo();
        $q = strtoupper(trim($query));
        $c = strtolower(trim($contact));
        $cDigits = preg_replace('/[^0-9]/', '', $contact);

        $stmt = $pdo->prepare('SELECT * FROM orders WHERE UPPER(order_code) = ? OR UPPER(license_key) = ? ORDER BY id DESC');
        $stmt->execute([$q, $q]);
        $rows = $stmt->fetchAll();

        $matched = [];
        foreach ($rows as $row) {
            $emailMatch = strtolower((string) $row['customer_email']) === $c;
            $waDigits = preg_replace('/[^0-9]/', '', (string) $row['customer_whatsapp']);
            $waMatch = $cDigits !== '' && strlen($cDigits) >= 6 && str_ends_with($waDigits, substr($cDigits, -8));
            if ($emailMatch || $waMatch) {
                $matched[] = self::hydrateOrder($row);
            }
        }
        return $matched;
    }

    public static function all(string $statusFilter = ''): array
    {
        $pdo = Database::pdo();
        if ($statusFilter !== '' && in_array($statusFilter, ['PENDING', 'PAID', 'EXPIRED', 'CANCELLED'], true)) {
            $stmt = $pdo->prepare('SELECT * FROM orders WHERE status = ? ORDER BY id DESC');
            $stmt->execute([$statusFilter]);
            $rows = $stmt->fetchAll();
        } else {
            $rows = $pdo->query('SELECT * FROM orders ORDER BY id DESC')->fetchAll();
        }
        return array_map([self::class, 'hydrateOrder'], $rows);
    }

    public static function markAsPaid(string $orderCode, string $source = 'webhook', ?string $paymentRef = null): array
    {
        $order = self::findByCode($orderCode);
        if (!$order) {
            throw new RuntimeException('Pesanan tidak ditemukan.');
        }
        if ($order['status'] === 'PAID') {
            return $order;
        }

        $pdo = Database::pdo();
        $now = date('Y-m-d H:i:s');
        $pdo->beginTransaction();

        try {
            $purchasedKeys = array_values(array_unique(array_map(fn($i) => $i['module_key'], $order['items'])));
            $addonKeys = array_values(array_filter($purchasedKeys, fn($k) => $k !== 'core'));

            $licenseKey = null;

            // Jika pembeli menyertakan License Key lama (upgrade add-on), gabungkan modul ke lisensi tersebut
            if (!empty($order['existing_license_key'])) {
                $licStmt = $pdo->prepare('SELECT * FROM licenses WHERE license_key = ? LIMIT 1');
                $licStmt->execute([$order['existing_license_key']]);
                $existingLic = $licStmt->fetch();
                if ($existingLic) {
                    $licenseKey = $existingLic['license_key'];
                    $currentMods = json_decode((string) $existingLic['modules_json'], true);
                    if (!is_array($currentMods)) {
                        $currentMods = [];
                    }
                    $merged = array_values(array_unique(array_merge($currentMods, $addonKeys)));
                    $updLic = $pdo->prepare('UPDATE licenses SET modules_json = ?, domain = COALESCE(NULLIF(?, ""), domain), updated_at = ? WHERE id = ?');
                    $updLic->execute([
                        json_encode($merged),
                        (string) ($order['target_domain'] ?? ''),
                        $now,
                        $existingLic['id'],
                    ]);
                }
            }

            if ($licenseKey === null) {
                $licenseKey = self::generateLicenseKey();
                $insLic = $pdo->prepare("
                    INSERT INTO licenses (
                        customer_id, license_key, school_name, customer_name, customer_email, customer_whatsapp,
                        domain, modules_json, status, created_at, updated_at
                    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'ACTIVE', ?, ?)
                ");
                $insLic->execute([
                    $order['customer_id'] ?? null,
                    $licenseKey,
                    $order['school_name'],
                    $order['customer_name'],
                    $order['customer_email'],
                    $order['customer_whatsapp'],
                    $order['target_domain'],
                    json_encode($addonKeys),
                    $now,
                    $now,
                ]);
            }

            $upd = $pdo->prepare("
                UPDATE orders
                SET status = 'PAID',
                    license_key = ?,
                    payment_reference = COALESCE(?, payment_reference),
                    paid_at = ?,
                    updated_at = ?
                WHERE id = ?
            ");
            $upd->execute([$licenseKey, $paymentRef, $now, $now, $order['id']]);

            self::logWebhook($source, $order['order_code'], 200, json_encode([
                'event' => 'payment_confirmed',
                'source' => $source,
                'license_key' => $licenseKey,
                'modules' => $purchasedKeys,
            ]), 'Pembayaran terkonfirmasi & lisensi aktif.');

            $pdo->commit();
            return self::findByCode($orderCode) ?? $order;
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    public static function markStatus(string $orderCode, string $status): void
    {
        if (!in_array($status, ['PENDING', 'EXPIRED', 'CANCELLED'], true)) {
            return;
        }
        $pdo = Database::pdo();
        $stmt = $pdo->prepare("UPDATE orders SET status = ?, updated_at = ? WHERE order_code = ? AND status != 'PAID'");
        $stmt->execute([$status, date('Y-m-d H:i:s'), $orderCode]);
    }

    public static function allLicenses(): array
    {
        $pdo = Database::pdo();
        $rows = $pdo->query('SELECT * FROM licenses ORDER BY id DESC')->fetchAll();
        foreach ($rows as &$r) {
            $mods = json_decode((string) ($r['modules_json'] ?? '[]'), true);
            $r['modules'] = is_array($mods) ? $mods : [];
        }
        return $rows;
    }

    public static function toggleLicenseStatus(int $id): void
    {
        $pdo = Database::pdo();
        $stmt = $pdo->prepare("UPDATE licenses SET status = CASE WHEN status = 'ACTIVE' THEN 'SUSPENDED' ELSE 'ACTIVE' END, updated_at = ? WHERE id = ?");
        $stmt->execute([date('Y-m-d H:i:s'), $id]);
    }

    /**
     * Endpoint kompatibel langsung dengan SekolahSite SystemUpdateController (/api/v1/check)
     */
    public static function checkLicenseApi(string $licenseKey, string $domain, string $currentVersion): array
    {
        $pdo = Database::pdo();
        $stmt = $pdo->prepare('SELECT * FROM licenses WHERE license_key = ? LIMIT 1');
        $stmt->execute([strtoupper(trim($licenseKey))]);
        $lic = $stmt->fetch();

        if (!$lic) {
            return [
                'valid' => false,
                'message' => 'License Key tidak ditemukan di server Operator Kit (opkit.web.id).',
                'latest_version' => $currentVersion,
                'modules' => [],
                'changelog' => [],
                'download_url' => '',
            ];
        }

        if ($lic['status'] !== 'ACTIVE') {
            return [
                'valid' => false,
                'message' => 'Lisensi saat ini sedang dinonaktifkan. Hubungi WhatsApp support opkit.web.id.',
                'latest_version' => $currentVersion,
                'modules' => [],
                'changelog' => [],
                'download_url' => '',
            ];
        }

        $cleanDomain = self::normalizeDomain($domain);
        $boundDomain = self::normalizeDomain((string) ($lic['domain'] ?? ''));

        // Auto-bind domain pada pengecekan pertama jika belum diisi
        if ($boundDomain === '' && $cleanDomain !== '' && $cleanDomain !== 'localhost' && $cleanDomain !== '127.0.0.1') {
            $upd = $pdo->prepare('UPDATE licenses SET domain = ?, last_checked_at = ?, updated_at = ? WHERE id = ?');
            $upd->execute([$cleanDomain, date('Y-m-d H:i:s'), date('Y-m-d H:i:s'), $lic['id']]);
            $boundDomain = $cleanDomain;
        } else {
            $upd = $pdo->prepare('UPDATE licenses SET last_checked_at = ? WHERE id = ?');
            $upd->execute([date('Y-m-d H:i:s'), $lic['id']]);
        }

        if ($boundDomain !== '' && $cleanDomain !== '' && $cleanDomain !== 'localhost' && $cleanDomain !== '127.0.0.1' && $boundDomain !== $cleanDomain) {
            return [
                'valid' => false,
                'message' => "Lisensi terdaftar untuk domain {$boundDomain}, bukan {$cleanDomain}. Hubungi admin untuk pindah domain.",
                'latest_version' => $currentVersion,
                'modules' => [],
                'changelog' => [],
                'download_url' => '',
            ];
        }

        $modules = json_decode((string) ($lic['modules_json'] ?? '[]'), true);
        if (!is_array($modules)) {
            $modules = [];
        }

        $coreModule = ModuleService::findByKey('core');
        $latestVersion = $coreModule['version'] ?? SettingsService::get('app_latest_version', '1.0.0');
        $changelog = [];
        if (!empty($coreModule['changelog'])) {
            $changelog = array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', (string) $coreModule['changelog']) ?: [])));
        }

        $downloadUrl = '';
        if ($coreModule && $coreModule['has_zip']) {
            $sig = hash_hmac('sha256', $lic['license_key'] . '|core', $lic['created_at']);
            $downloadUrl = Helpers::baseUrl('/api/v1/download?license_key=' . rawurlencode($lic['license_key']) . '&module=core&sig=' . $sig);
        }

        return [
            'valid' => true,
            'message' => 'Lisensi aktif untuk ' . $lic['school_name'] . ($boundDomain ? " ({$boundDomain})" : ''),
            'latest_version' => $latestVersion,
            'modules' => array_values($modules),
            'changelog' => $changelog,
            'download_url' => $downloadUrl,
        ];
    }

    public static function logWebhook(string $provider, ?string $orderCode, int $statusCode, ?string $payload, string $notes = ''): void
    {
        $pdo = Database::pdo();
        $stmt = $pdo->prepare('INSERT INTO webhook_logs (provider, order_code, status_code, payload, notes, created_at) VALUES (?, ?, ?, ?, ?, ?)');
        $stmt->execute([$provider, $orderCode, $statusCode, $payload, $notes, date('Y-m-d H:i:s')]);
    }

    public static function stats(): array
    {
        $pdo = Database::pdo();
        $revenue = (int) $pdo->query("SELECT COALESCE(SUM(total_amount), 0) FROM orders WHERE status = 'PAID'")->fetchColumn();
        $paidOrders = (int) $pdo->query("SELECT COUNT(*) FROM orders WHERE status = 'PAID'")->fetchColumn();
        $pendingOrders = (int) $pdo->query("SELECT COUNT(*) FROM orders WHERE status = 'PENDING'")->fetchColumn();
        $activeModules = (int) $pdo->query("SELECT COUNT(*) FROM modules WHERE is_active = 1")->fetchColumn();
        $activeLicenses = (int) $pdo->query("SELECT COUNT(*) FROM licenses WHERE status = 'ACTIVE'")->fetchColumn();

        return [
            'revenue' => $revenue,
            'paid_orders' => $paidOrders,
            'pending_orders' => $pendingOrders,
            'active_modules' => $activeModules,
            'active_licenses' => $activeLicenses,
        ];
    }

    private static function generateLicenseKey(): string
    {
        $parts = [];
        for ($i = 0; $i < 4; $i++) {
            $parts[] = strtoupper(bin2hex(random_bytes(2)));
        }
        return 'OPKIT-' . implode('-', $parts);
    }

    private static function normalizeDomain(string $domain): string
    {
        $domain = strtolower(trim($domain));
        $domain = preg_replace('#^https?://#', '', $domain);
        $domain = explode('/', (string) $domain)[0];
        $domain = explode(':', $domain)[0];
        return preg_replace('/^www\./', '', $domain);
    }

    private static function hydrateOrder(array $order): array
    {
        $pdo = Database::pdo();
        $stmt = $pdo->prepare('SELECT * FROM order_items WHERE order_id = ? ORDER BY id ASC');
        $stmt->execute([$order['id']]);
        $items = $stmt->fetchAll();

        foreach ($items as &$item) {
            $item['id'] = (int) $item['id'];
            $item['module_id'] = $item['module_id'] !== null ? (int) $item['module_id'] : null;
            $item['price'] = (int) $item['price'];
            $liveMod = $item['module_id'] ? ModuleService::find($item['module_id']) : ModuleService::findByKey($item['module_key']);
            $item['live_module'] = $liveMod;
            $item['has_zip'] = $liveMod ? (bool) $liveMod['is_downloadable'] : false;
        }

        $order['id'] = (int) $order['id'];
        $order['subtotal'] = (int) $order['subtotal'];
        $order['total_amount'] = (int) $order['total_amount'];
        $order['items'] = $items;
        $order['payment_data'] = json_decode((string) ($order['payment_payload'] ?? '{}'), true) ?: [];
        return $order;
    }
}
