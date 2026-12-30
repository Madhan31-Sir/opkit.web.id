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
        if ($totalAmount <= 0) {
            throw new RuntimeException('Total tagihan pesanan tidak valid.');
        }

        // Validasi kepemilikan existing_license_key bila diisi agar tidak bisa membajak lisensi milik sekolah lain
        if ($existingLicense !== '') {
            $pdoCheck = Database::pdo();
            $licCheck = $pdoCheck->prepare('SELECT customer_id, customer_email, status FROM licenses WHERE license_key = ? LIMIT 1');
            $licCheck->execute([$existingLicense]);
            $licRow = $licCheck->fetch();
            if (!$licRow) {
                throw new RuntimeException('License Key lama tidak ditemukan. Kosongkan kolom tersebut jika ingin menerbitkan License Key baru.');
            }
            if (($licRow['status'] ?? '') !== 'ACTIVE') {
                throw new RuntimeException('License Key lama tidak aktif. Hubungi admin via WhatsApp.');
            }
            $emailMatches = strtolower((string) ($licRow['customer_email'] ?? '')) === strtolower($email);
            $custMatches = $customerId !== null && (int) ($licRow['customer_id'] ?? 0) === $customerId;
            if (!$emailMatches && !$custMatches) {
                throw new RuntimeException('License Key lama tersebut terdaftar atas email yang berbeda. Gunakan email pemilik lisensi atau login dengan akun yang sama.');
            }
        }

        // Entropi 48-bit (12 hex char) agar kode pesanan tidak mudah ditebak
        $orderCode = 'OPK-' . date('ymd') . '-' . strtoupper(bin2hex(random_bytes(6)));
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
            self::grantSessionOrderAccess($orderCode);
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
                self::grantSessionOrderAccess((string) $row['order_code']);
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
            $addonKeys = array_values(array_filter($purchasedKeys, fn($k) => !in_array($k, ['free_edition', 'free_edition_win', 'core'], true)));

            $licenseKey = null;

            // Jika pembeli menyertakan License Key lama (upgrade add-on), gabungkan modul ke lisensi tersebut HANYA jika pemiliknya cocok
            if (!empty($order['existing_license_key'])) {
                $licStmt = $pdo->prepare('SELECT * FROM licenses WHERE license_key = ? LIMIT 1');
                $licStmt->execute([$order['existing_license_key']]);
                $existingLic = $licStmt->fetch();
                $ownerMatch = $existingLic && (
                    strtolower((string) ($existingLic['customer_email'] ?? '')) === strtolower((string) $order['customer_email'])
                    || (!empty($order['customer_id']) && (int) ($existingLic['customer_id'] ?? 0) === (int) $order['customer_id'])
                );
                if ($ownerMatch) {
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

    public static function resetLicenseDomain(int $id): void
    {
        $pdo = Database::pdo();
        $stmt = $pdo->prepare('UPDATE licenses SET domain = NULL, updated_at = ? WHERE id = ?');
        $stmt->execute([date('Y-m-d H:i:s'), $id]);
    }

    public static function updateLicenseModules(int $id, array $moduleKeys, ?string $domain = null): void
    {
        $cleanKeys = array_values(array_unique(array_filter(
            array_map(fn($k) => strtolower(trim((string) $k)), $moduleKeys),
            fn($k) => $k !== '' && !in_array($k, ['free_edition', 'core'], true)
        )));

        $pdo = Database::pdo();
        $now = date('Y-m-d H:i:s');
        if ($domain !== null) {
            $normDom = self::normalizeDomain($domain);
            $stmt = $pdo->prepare('UPDATE licenses SET modules_json = ?, domain = ?, updated_at = ? WHERE id = ?');
            $stmt->execute([json_encode($cleanKeys), $normDom !== '' ? $normDom : null, $now, $id]);
        } else {
            $stmt = $pdo->prepare('UPDATE licenses SET modules_json = ?, updated_at = ? WHERE id = ?');
            $stmt->execute([json_encode($cleanKeys), $now, $id]);
        }
    }

    public static function createManualLicense(array $data): array
    {
        $schoolName = trim((string) ($data['school_name'] ?? ''));
        $customerName = trim((string) ($data['customer_name'] ?? '')) ?: $schoolName;
        $email = trim((string) ($data['customer_email'] ?? '')) ?: 'manual@opkit.web.id';
        $whatsapp = trim((string) ($data['customer_whatsapp'] ?? '')) ?: '-';
        $domain = self::normalizeDomain((string) ($data['domain'] ?? ''));
        $moduleKeys = $data['modules'] ?? [];
        if (is_string($moduleKeys)) {
            $moduleKeys = array_filter(explode(',', $moduleKeys));
        }

        if ($schoolName === '') {
            throw new RuntimeException('Nama sekolah/madrasah wajib diisi.');
        }

        $cleanKeys = array_values(array_unique(array_filter(
            array_map(fn($k) => strtolower(trim((string) $k)), (array) $moduleKeys),
            fn($k) => $k !== '' && !in_array($k, ['free_edition', 'core'], true)
        )));

        if (empty($cleanKeys)) {
            throw new RuntimeException('Pilih minimal 1 modul add-on atau tema premium untuk lisensi ini.');
        }

        $licenseKey = self::generateLicenseKey();
        $now = date('Y-m-d H:i:s');
        $pdo = Database::pdo();
        $stmt = $pdo->prepare("
            INSERT INTO licenses (
                customer_id, license_key, school_name, customer_name, customer_email, customer_whatsapp,
                domain, modules_json, status, created_at, updated_at
            ) VALUES (NULL, ?, ?, ?, ?, ?, ?, ?, 'ACTIVE', ?, ?)
        ");
        $stmt->execute([
            $licenseKey,
            $schoolName,
            $customerName,
            $email,
            $whatsapp,
            $domain !== '' ? $domain : null,
            json_encode($cleanKeys),
            $now,
            $now,
        ]);

        return [
            'id' => (int) $pdo->lastInsertId(),
            'license_key' => $licenseKey,
            'school_name' => $schoolName,
            'domain' => $domain,
            'modules' => $cleanKeys,
        ];
    }

    /**
     * Pisahkan key produk pada `licenses.modules_json` menjadi daftar key modul SekolahSite (`modules`)
     * dan daftar key tema publik (`themes`), lengkap dengan ekspansi bundel tema & alias lama.
     *
     * @return array{modules:list<string>, themes:list<string>, raw:list<string>}
     */
    public static function resolveLicenseEntitlements(array $rawKeys): array
    {
        $modules = [];
        $themes = [];
        $cleanRaw = [];

        foreach ($rawKeys as $rawKey) {
            $k = strtolower(trim((string) $rawKey));
            if ($k === '' || in_array($k, ['free_edition', 'free_edition_win', 'core'], true)) {
                continue;
            }
            $cleanRaw[] = $k;

            if ($k === 'tema_premium') {
                $themes[] = 'klasik';
                $themes[] = 'minimalis';
                $themes[] = 'futuristik';
                $modules[] = 'tema_klasik';
                $modules[] = 'tema_minimalis';
                $modules[] = 'tema_futuristik';
                continue;
            }
            if ($k === 'tema_klasik') {
                $themes[] = 'klasik';
                $modules[] = 'tema_klasik';
                continue;
            }
            if ($k === 'tema_minimalis') {
                $themes[] = 'minimalis';
                $modules[] = 'tema_minimalis';
                continue;
            }
            if ($k === 'tema_futuristik') {
                $themes[] = 'futuristik';
                $modules[] = 'tema_futuristik';
                continue;
            }
            if (str_starts_with($k, 'tema_')) {
                $themes[] = substr($k, 5);
                $modules[] = $k;
                continue;
            }

            // Alias kompatibilitas mundur
            if ($k === 'siswa' || $k === 'guru') {
                $modules[] = 'siswa_guru';
                continue;
            }
            if ($k === 'upgrade_pro') {
                $modules[] = 'siswa_guru';
                $modules[] = 'akun';
                continue;
            }

            $modules[] = $k;
        }

        return [
            'modules' => array_values(array_unique($modules)),
            'themes' => array_values(array_unique($themes)),
            'raw' => array_values(array_unique($cleanRaw)),
        ];
    }

    /**
     * Cek apakah suatu lisensi berhak mengunduh paket ZIP dengan module_key tertentu.
     */
    public static function canDownloadModule(array $licenseRow, string $moduleKey): bool
    {
        $k = strtolower(trim($moduleKey));
        if ($k === 'free_edition') {
            return true;
        }

        $ownedRaw = json_decode((string) ($licenseRow['modules_json'] ?? '[]'), true);
        if (!is_array($ownedRaw)) {
            return false;
        }
        $ent = self::resolveLicenseEntitlements($ownedRaw);

        if (in_array($k, $ent['raw'], true) || in_array($k, $ent['modules'], true)) {
            return true;
        }

        if (str_starts_with($k, 'tema_')) {
            $themeSlug = substr($k, 5);
            if ($themeSlug === 'premium') {
                return count(array_intersect(['klasik', 'minimalis', 'futuristik'], $ent['themes'])) === 3;
            }
            return in_array($themeSlug, $ent['themes'], true);
        }

        return false;
    }

    public static function grantSessionOrderAccess(string $orderCode): void
    {
        Helpers::startSecureSession();
        $code = strtoupper(trim($orderCode));
        if ($code === '') {
            return;
        }
        $list = is_array($_SESSION['owned_orders'] ?? null) ? $_SESSION['owned_orders'] : [];
        if (!in_array($code, $list, true)) {
            $list[] = $code;
            if (count($list) > 30) {
                $list = array_slice($list, -30);
            }
            $_SESSION['owned_orders'] = $list;
        }
    }

    public static function canCurrentVisitorAccessOrder(array $order): bool
    {
        if (Helpers::isAdminLoggedIn()) {
            return true;
        }

        Helpers::startSecureSession();
        $code = strtoupper((string) ($order['order_code'] ?? ''));
        $owned = is_array($_SESSION['owned_orders'] ?? null) ? $_SESSION['owned_orders'] : [];
        if ($code !== '' && in_array($code, $owned, true)) {
            return true;
        }

        $customer = CustomerAuthService::current();
        if ($customer) {
            if (!empty($order['customer_id']) && (int) $order['customer_id'] === (int) $customer['id']) {
                return true;
            }
            if (strtolower((string) ($order['customer_email'] ?? '')) === strtolower((string) ($customer['email'] ?? ''))) {
                return true;
            }
        }

        return false;
    }

    public static function appSecret(): string
    {
        $secret = trim(SettingsService::get('app_secret'));
        if ($secret === '') {
            $secret = bin2hex(random_bytes(32));
            SettingsService::setMany(['app_secret' => $secret]);
        }
        return $secret;
    }

    public static function makeDownloadSignature(array $licenseRow, string $moduleKey, string $boundDomain = ''): string
    {
        $payload = strtoupper((string) $licenseRow['license_key']) . '|' . strtolower(trim($moduleKey)) . '|' . self::normalizeDomain($boundDomain);
        return hash_hmac('sha256', $payload, self::appSecret() . '|' . (string) $licenseRow['created_at']);
    }

    public static function verifyDownloadSignature(array $licenseRow, string $moduleKey, string $boundDomain, string $sig): bool
    {
        if ($sig === '') {
            return false;
        }
        $payloadNew = strtoupper((string) $licenseRow['license_key']) . '|' . strtolower(trim($moduleKey)) . '|' . self::normalizeDomain($boundDomain);
        $expectedStrong = hash_hmac('sha256', $payloadNew, self::appSecret() . '|' . (string) $licenseRow['created_at']);
        $expectedPrev = hash_hmac('sha256', $payloadNew, (string) $licenseRow['created_at']);
        $expectedLegacy = hash_hmac('sha256', (string) $licenseRow['license_key'] . '|' . strtolower(trim($moduleKey)), (string) $licenseRow['created_at']);

        return hash_equals($expectedStrong, $sig)
            || hash_equals($expectedPrev, $sig)
            || hash_equals($expectedLegacy, $sig);
    }

    /**
     * Endpoint terproteksi kompatibel langsung dengan SekolahSite SystemUpdateController (/api/v1/check)
     * - Wajib aktif (ACTIVE)
     * - 1 License Key = 1 Domain produksi (auto-bind pada aktivasi pertama; localhost/127.0.0.1 diizinkan tanpa mengunci slot domain)
     * - Mendukung parameter opsional require_module & require_theme untuk verifikasi hak pasang ZIP sebelum ekstraksi
     * - Mengembalikan catalog URL 1-klik bertanda tangan HMAC untuk setiap modul & tema yang dimiliki lisensi
     */
    public static function checkLicenseApi(
        string $licenseKey,
        string $domain,
        string $currentVersion,
        ?string $requireModule = null,
        ?string $requireTheme = null
    ): array {
        $pdo = Database::pdo();
        $stmt = $pdo->prepare('SELECT * FROM licenses WHERE license_key = ? LIMIT 1');
        $stmt->execute([strtoupper(trim($licenseKey))]);
        $lic = $stmt->fetch();

        if (!$lic) {
            return [
                'valid' => false,
                'authorized' => false,
                'code' => 'NOT_FOUND',
                'message' => 'License Key tidak ditemukan di server resmi Operator Kit (opkit.web.id).',
                'school_name' => '',
                'licensed_domain' => '',
                'latest_version' => $currentVersion,
                'sync_modules' => true,
                'modules' => [],
                'themes' => [],
                'changelog' => [],
                'download_url' => '',
                'catalog' => [],
            ];
        }

        if ($lic['status'] !== 'ACTIVE') {
            return [
                'valid' => false,
                'authorized' => false,
                'code' => 'SUSPENDED',
                'message' => 'Lisensi ini sedang dinonaktifkan (SUSPENDED). Hubungi WhatsApp support opkit.web.id.',
                'school_name' => (string) ($lic['school_name'] ?? ''),
                'licensed_domain' => self::normalizeDomain((string) ($lic['domain'] ?? '')),
                'latest_version' => $currentVersion,
                'sync_modules' => true,
                'modules' => [],
                'themes' => [],
                'changelog' => [],
                'download_url' => '',
                'catalog' => [],
            ];
        }

        $cleanDomain = self::normalizeDomain($domain);
        $boundDomain = self::normalizeDomain((string) ($lic['domain'] ?? ''));
        $isLocal = self::isLocalHost($cleanDomain);
        $now = date('Y-m-d H:i:s');

        // Auto-bind domain produksi pada pengecekan pertama jika belum terikat
        if ($boundDomain === '' && $cleanDomain !== '' && !$isLocal) {
            $upd = $pdo->prepare('UPDATE licenses SET domain = ?, last_checked_at = ?, updated_at = ? WHERE id = ?');
            $upd->execute([$cleanDomain, $now, $now, $lic['id']]);
            $boundDomain = $cleanDomain;
        } else {
            $upd = $pdo->prepare('UPDATE licenses SET last_checked_at = ? WHERE id = ?');
            $upd->execute([$now, $lic['id']]);
        }

        // Tolak jika diakses dari domain produksi berbeda
        if ($boundDomain !== '' && $cleanDomain !== '' && !$isLocal && $boundDomain !== $cleanDomain) {
            return [
                'valid' => false,
                'authorized' => false,
                'code' => 'DOMAIN_MISMATCH',
                'message' => "Lisensi ini terdaftar untuk domain {$boundDomain}, bukan {$cleanDomain}. Satu License Key hanya berlaku untuk 1 domain sekolah. Hubungi admin opkit.web.id jika ingin pindah domain.",
                'school_name' => (string) ($lic['school_name'] ?? ''),
                'licensed_domain' => $boundDomain,
                'latest_version' => $currentVersion,
                'sync_modules' => true,
                'modules' => [],
                'themes' => [],
                'changelog' => [],
                'download_url' => '',
                'catalog' => [],
            ];
        }

        $rawOwned = json_decode((string) ($lic['modules_json'] ?? '[]'), true);
        if (!is_array($rawOwned)) {
            $rawOwned = [];
        }
        $ent = self::resolveLicenseEntitlements($rawOwned);

        // Cek apakah permintaan instalasi modul tertentu diizinkan untuk lisensi ini
        $authorized = true;
        $code = 'OK';
        $message = 'Lisensi aktif untuk ' . $lic['school_name'] . ($boundDomain !== '' ? " ({$boundDomain})" : ' (siap diikat ke domain produksi)');

        if ($requireModule !== null && trim($requireModule) !== '') {
            $reqMods = array_values(array_filter(array_map(
                fn($m) => strtolower(trim($m)),
                explode(',', $requireModule)
            )));
            $missingMods = [];
            foreach ($reqMods as $rm) {
                $normRm = ($rm === 'siswa' || $rm === 'guru') ? 'siswa_guru' : $rm;
                if (!in_array($normRm, $ent['modules'], true)) {
                    $modInfo = ModuleService::findByKey($normRm);
                    $missingMods[] = $modInfo ? ($modInfo['short_name'] . " ({$normRm})") : $normRm;
                }
            }
            if (!empty($missingMods)) {
                $authorized = false;
                $code = 'MODULE_NOT_LICENSED';
                $message = 'Lisensi Anda belum mencakup modul: ' . implode(', ', $missingMods) . '. Silakan beli modul tersebut di opkit.web.id menggunakan License Key yang sama.';
            }
        }

        if ($authorized && $requireTheme !== null && trim($requireTheme) !== '') {
            $reqThemes = array_values(array_filter(array_map(
                fn($t) => strtolower(trim($t)),
                explode(',', $requireTheme)
            ), fn($t) => $t !== '' && $t !== 'modern'));
            $missingThemes = [];
            foreach ($reqThemes as $rt) {
                $cleanT = str_starts_with($rt, 'tema_') ? substr($rt, 5) : $rt;
                if (!in_array($cleanT, $ent['themes'], true)) {
                    $missingThemes[] = $cleanT;
                }
            }
            if (!empty($missingThemes)) {
                $authorized = false;
                $code = 'THEME_NOT_LICENSED';
                $message = 'Lisensi Anda belum mencakup tema premium: ' . implode(', ', $missingThemes) . '. Silakan beli tema tersebut di opkit.web.id menggunakan License Key yang sama.';
            }
        }

        // Ambil info versi terbaru dari Paket Gratis utama (atau fallback settings)
        $basePackage = ModuleService::findByKey('free_edition') ?: ModuleService::findByKey('core');
        $latestVersion = $basePackage['version'] ?? SettingsService::get('app_latest_version', '1.0.0');
        $changelog = [];
        if (!empty($basePackage['changelog'])) {
            $changelog = array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', (string) $basePackage['changelog']) ?: [])));
        }

        $downloadUrl = '';
        if ($basePackage && $basePackage['is_downloadable'] && version_compare($latestVersion, $currentVersion, '>')) {
            $sig = self::makeDownloadSignature($lic, $basePackage['module_key'], $boundDomain);
            $downloadUrl = Helpers::baseUrl(
                '/api/v1/download?license_key=' . rawurlencode($lic['license_key'])
                . '&module=' . rawurlencode($basePackage['module_key'])
                . '&domain=' . rawurlencode($boundDomain)
                . '&sig=' . $sig
            );
        }

        // Bangun katalog paket 1-klik yang dimiliki lisensi ini
        $catalog = [];
        $addedCatalogKeys = [];
        $catalogCandidates = $ent['raw'];
        foreach ($ent['modules'] as $mk) {
            if (!in_array($mk, $catalogCandidates, true)) {
                $catalogCandidates[] = $mk;
            }
        }

        foreach ($catalogCandidates as $ck) {
            if (isset($addedCatalogKeys[$ck])) {
                continue;
            }
            $mod = ModuleService::findByKey($ck);
            if (!$mod || !$mod['is_downloadable']) {
                continue;
            }
            $addedCatalogKeys[$ck] = true;
            $sig = self::makeDownloadSignature($lic, $mod['module_key'], $boundDomain);
            $catalog[] = [
                'module_key' => $mod['module_key'],
                'name' => $mod['short_name'] ?: $mod['name'],
                'category' => $mod['category'] === 'theme' ? 'Tema Premium' : 'Modul Add-on',
                'version' => $mod['version'],
                'filename' => $mod['zip_original_name'] ?: ($mod['recommended_zip'] ?: ($mod['module_key'] . '.zip')),
                'size' => $mod['zip_size'] ? Helpers::formatBytes((int) $mod['zip_size']) : '',
                'download_url' => Helpers::baseUrl(
                    '/api/v1/download?license_key=' . rawurlencode($lic['license_key'])
                    . '&module=' . rawurlencode($mod['module_key'])
                    . '&domain=' . rawurlencode($boundDomain)
                    . '&sig=' . $sig
                ),
            ];
        }

        return [
            'valid' => true,
            'authorized' => $authorized,
            'code' => $code,
            'message' => $message,
            'school_name' => (string) ($lic['school_name'] ?? ''),
            'licensed_domain' => $boundDomain,
            'latest_version' => $latestVersion,
            'sync_modules' => true,
            'modules' => $ent['modules'],
            'themes' => $ent['themes'],
            'changelog' => $changelog,
            'download_url' => $downloadUrl,
            'catalog' => $catalog,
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

    public static function normalizeDomain(string $domain): string
    {
        $domain = strtolower(trim($domain));
        $domain = preg_replace('#^https?://#', '', $domain);
        $domain = explode('/', (string) $domain)[0];
        $domain = explode(':', $domain)[0];
        return preg_replace('/^www\./', '', $domain);
    }

    public static function isLocalHost(string $domain): bool
    {
        $d = self::normalizeDomain($domain);
        if ($d === '' || in_array($d, ['localhost', '127.0.0.1', '::1'], true)) {
            return true;
        }

        if (str_ends_with($d, '.localhost')
            || str_ends_with($d, '.local')
            || str_ends_with($d, '.test')
            || str_ends_with($d, '.trycloudflare.com')) {
            return true;
        }

        if (filter_var($d, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
            if (str_starts_with($d, '10.') || str_starts_with($d, '192.168.')) {
                return true;
            }
            if (preg_match('/^172\.(1[6-9]|2[0-9]|3[0-1])\./', $d)) {
                return true;
            }
        }

        return false;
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
