<?php

declare(strict_types=1);

namespace OpKit\Controllers;

use OpKit\Database;
use OpKit\Helpers;
use OpKit\Services\CustomerAuthService;
use OpKit\Services\ModuleService;
use OpKit\Services\OrderService;
use OpKit\Services\PaymentService;
use OpKit\Services\SettingsService;

class StorefrontController
{
    public static function home(): void
    {
        $settings = SettingsService::all();
        $modules = ModuleService::all(true);

        $freeModule = null;
        $freeWinModule = null;
        $coreModules = [];
        $themeModules = [];
        $addonModules = [];
        foreach ($modules as $m) {
            if ($m['category'] === 'free') {
                if ($m['module_key'] === 'free_edition_win') {
                    $freeWinModule = $m;
                } elseif ($freeModule === null) {
                    $freeModule = $m;
                }
            } elseif ($m['category'] === 'core') {
                $coreModules[] = $m;
            } elseif ($m['category'] === 'theme') {
                $themeModules[] = $m;
            } else {
                $addonModules[] = $m;
            }
        }

        Helpers::render('storefront/home', [
            'pageTitle' => ($settings['brand_name'] ?? 'Operator Kit') . ' — Website & Sistem Informasi Sekolah / Madrasah (Paket Gratis + Add-on)',
            'settings' => $settings,
            'freeModule' => $freeModule,
            'freeWinModule' => $freeWinModule,
            'coreModules' => $coreModules,
            'themeModules' => $themeModules,
            'addonModules' => $addonModules,
            'allModules' => $modules,
            'paymentMethods' => PaymentService::METHODS,
        ]);
    }

    public static function downloadFree(?string $slug = null): void
    {
        $module = $slug ? ModuleService::findBySlug($slug) : ModuleService::findFreeEdition();
        if (!$module || ($module['category'] !== 'free' && (int) $module['price'] > 0)) {
            Helpers::flash('error', 'Paket gratis tidak ditemukan.');
            Helpers::redirect('/');
        }

        $path = ModuleService::zipPath($module);
        if ($path) {
            ModuleService::incrementDownload($module['id']);
            $downloadName = $module['zip_original_name'] ?: ($module['recommended_zip'] ?: ('opkit-' . $module['module_key'] . '-v' . $module['version'] . '.zip'));
            $isExe = str_ends_with(strtolower($downloadName), '.exe');
            header('Content-Type: ' . ($isExe ? 'application/octet-stream' : 'application/zip'));
            header('Content-Disposition: attachment; filename="' . basename($downloadName) . '"');
            header('Content-Length: ' . filesize($path));
            header('Cache-Control: no-store, no-cache, must-revalidate');
            readfile($path);
            exit;
        }

        if (!empty($module['external_download_url']) && preg_match('#^https?://#i', $module['external_download_url'])) {
            ModuleService::incrementDownload($module['id']);
            Helpers::redirect($module['external_download_url']);
        }

        $settings = SettingsService::all();
        Helpers::flash('error', 'File paket gratis (' . ($module['recommended_zip'] ?: 'paket-gratis-v1.0.0.zip') . ') sedang disiapkan oleh admin. Silakan klik Chat WhatsApp untuk mendapatkan link unduh langsung!');
        Helpers::redirect('/#edisi-gratis');
    }

    public static function checkoutForm(): void
    {
        $settings = SettingsService::all();
        // Hanya tampilkan produk berbayar (price > 0) di halaman checkout; Edisi Gratis langsung unduh tanpa bayar
        $modules = array_values(array_filter(ModuleService::all(true), fn($m) => $m['category'] !== 'free' && (int) $m['price'] > 0));

        $rawIds = (string) ($_GET['modules'] ?? $_GET['items'] ?? '');
        $selectedIds = array_values(array_unique(array_filter(array_map('intval', explode(',', $rawIds)), fn($v) => $v > 0)));

        // Default: pilih add-on utama (siswa_guru) jika user langsung membuka /checkout
        if (empty($selectedIds) && !empty($modules)) {
            foreach ($modules as $m) {
                if ($m['module_key'] === 'siswa_guru') {
                    $selectedIds[] = $m['id'];
                    break;
                }
            }
            if (empty($selectedIds)) {
                $selectedIds[] = $modules[0]['id'];
            }
        }

        $oldInput = Helpers::flash('old_checkout') ?? [];
        $customer = CustomerAuthService::current();
        $customerLicenses = $customer ? CustomerAuthService::customerLicenses($customer) : [];
        $defaultLicenseKey = (string) ($_GET['license'] ?? ($customerLicenses[0]['license_key'] ?? ''));

        Helpers::render('storefront/checkout', [
            'pageTitle' => 'Checkout Pembayaran Otomatis — ' . ($settings['brand_name'] ?? 'Operator Kit'),
            'settings' => $settings,
            'modules' => $modules,
            'selectedIds' => $selectedIds,
            'paymentMethods' => PaymentService::METHODS,
            'provider' => PaymentService::activeProvider(),
            'paymentReady' => PaymentService::isReady(),
            'googleConfigured' => CustomerAuthService::isGoogleConfigured(),
            'oldInput' => is_array($oldInput) ? $oldInput : [],
            'customer' => $customer,
            'customerLicenses' => $customerLicenses,
            'defaultLicenseKey' => $defaultLicenseKey,
        ]);
    }

    public static function checkoutSubmit(): void
    {
        if (!Helpers::verifyCsrf($_POST['_csrf'] ?? null)) {
            Helpers::flash('error', 'Sesi formulir kadaluarsa. Silakan ulangi submit.');
            Helpers::redirect('/checkout');
        }

        try {
            $order = OrderService::create($_POST);
            Helpers::flash('success', 'Pesanan berhasil dibuat! Silakan selesaikan pembayaran otomatis di bawah ini.');
            Helpers::redirect('/order/' . rawurlencode($order['order_code']));
        } catch (\Throwable $e) {
            Helpers::flash('error', $e->getMessage());
            Helpers::flash('old_checkout', $_POST);
            $ids = is_array($_POST['module_ids'] ?? null) ? implode(',', array_map('intval', $_POST['module_ids'])) : '';
            Helpers::redirect('/checkout' . ($ids ? '?modules=' . $ids : ''));
        }
    }

    public static function orderDetail(string $orderCode): void
    {
        $settings = SettingsService::all();
        $order = OrderService::findByCode($orderCode);
        if (!$order) {
            http_response_code(404);
            Helpers::render('storefront/track', [
                'pageTitle' => 'Pesanan Tidak Ditemukan — ' . ($settings['brand_name'] ?? 'Operator Kit'),
                'settings' => $settings,
                'results' => [],
                'searched' => true,
                'query' => $orderCode,
                'contact' => '',
                'notFoundMessage' => 'Kode pesanan "' . $orderCode . '" tidak ditemukan.',
            ]);
            return;
        }

        if (!OrderService::canCurrentVisitorAccessOrder($order)) {
            Helpers::flash('error', 'Untuk melindungi data & License Key Anda, silakan verifikasi Email atau Nomor WhatsApp pesanan Anda terlebih dahulu.');
            Helpers::redirect('/cek-pesanan?q=' . rawurlencode($order['order_code']));
        }

        if ($order['status'] === 'PENDING') {
            $synced = match ($order['payment_provider']) {
                'doku' => PaymentService::syncDokuStatus($order),
                'tripay' => PaymentService::syncTripayStatus($order),
                'midtrans' => PaymentService::syncMidtransStatus($order),
                default => null,
            };
            if ($synced !== null && $synced !== 'PENDING') {
                $order = OrderService::findByCode($orderCode) ?? $order;
            }
        }

        Helpers::render('storefront/order', [
            'pageTitle' => 'Pesanan ' . $order['order_code'] . ' — ' . ($settings['brand_name'] ?? 'Operator Kit'),
            'settings' => $settings,
            'order' => $order,
            'paymentMethodMeta' => PaymentService::METHODS[$order['payment_method']] ?? PaymentService::METHODS['qris'],
        ]);
    }

    public static function orderStatusApi(string $orderCode): void
    {
        $order = OrderService::findByCode($orderCode);
        if (!$order) {
            Helpers::json(['ok' => false, 'message' => 'Order not found'], 404);
        }
        if (!OrderService::canCurrentVisitorAccessOrder($order)) {
            Helpers::json(['ok' => false, 'message' => 'Forbidden'], 403);
        }
        if (!OrderService::canCurrentVisitorAccessOrder($order)) {
            Helpers::flash('error', 'Untuk melindungi data & License Key Anda, silakan verifikasi Email atau Nomor WhatsApp pesanan Anda terlebih dahulu.');
            Helpers::redirect('/cek-pesanan?q=' . rawurlencode($order['order_code']));
        }

        if ($order['status'] === 'PENDING') {
            $synced = match ($order['payment_provider']) {
                'doku' => PaymentService::syncDokuStatus($order),
                'tripay' => PaymentService::syncTripayStatus($order),
                'midtrans' => PaymentService::syncMidtransStatus($order),
                default => null,
            };
            if ($synced !== null && $synced !== 'PENDING') {
                $order = OrderService::findByCode($orderCode) ?? $order;
            }
        }
        Helpers::json([
            'ok' => true,
            'order_code' => $order['order_code'],
            'status' => $order['status'],
            'license_key' => $order['status'] === 'PAID' ? $order['license_key'] : null,
            'paid_at' => $order['paid_at'],
        ]);
    }

    public static function downloadModule(string $orderCode, int $moduleId): void
    {
        $order = OrderService::findByCode($orderCode);
        if (!$order || !OrderService::canCurrentVisitorAccessOrder($order)) {
            http_response_code(403);
            exit('Akses ditolak. Silakan login akun pembeli atau verifikasi pesanan Anda di /cek-pesanan terlebih dahulu.');
        }
        if ($order['status'] !== 'PAID') {
            http_response_code(403);
            exit('Akses unduhan hanya tersedia untuk pesanan dengan status LUNAS (PAID).');
        }

        $authorized = false;
        foreach ($order['items'] as $item) {
            if ((int) $item['module_id'] === $moduleId) {
                $authorized = true;
                break;
            }
        }

        if (!$authorized) {
            http_response_code(403);
            exit('Modul ini tidak termasuk dalam pesanan Anda.');
        }

        $module = ModuleService::find($moduleId);
        if (!$module) {
            http_response_code(404);
            exit('Modul tidak ditemukan.');
        }

        $path = ModuleService::zipPath($module);
        if ($path) {
            ModuleService::incrementDownload($module['id']);
            $downloadName = $module['zip_original_name'] ?: ($module['recommended_zip'] ?: ('opkit-' . $module['module_key'] . '-v' . $module['version'] . '.zip'));
            $isExe = str_ends_with(strtolower($downloadName), '.exe');
            header('Content-Type: ' . ($isExe ? 'application/octet-stream' : 'application/zip'));
            header('Content-Disposition: attachment; filename="' . basename($downloadName) . '"');
            header('Content-Length: ' . filesize($path));
            header('Cache-Control: no-store, no-cache, must-revalidate');
            readfile($path);
            exit;
        }

        if (!empty($module['external_download_url']) && preg_match('#^https?://#i', $module['external_download_url'])) {
            ModuleService::incrementDownload($module['id']);
            Helpers::redirect($module['external_download_url']);
        }

        http_response_code(404);
        exit('File paket .zip untuk modul ini belum diunggah oleh admin. Silakan hubungi WhatsApp support dengan kode pesanan Anda.');
    }

    public static function trackOrders(): void
    {
        $settings = SettingsService::all();
        $query = trim((string) ($_GET['q'] ?? $_POST['q'] ?? ''));
        $contact = trim((string) ($_GET['contact'] ?? $_POST['contact'] ?? ''));
        $searched = ($query !== '' && $contact !== '');
        $results = $searched ? OrderService::searchForCustomer($query, $contact) : [];

        Helpers::render('storefront/track', [
            'pageTitle' => 'Cek Pesanan & Unduh Modul — ' . ($settings['brand_name'] ?? 'Operator Kit'),
            'settings' => $settings,
            'results' => $results,
            'searched' => $searched,
            'query' => $query,
            'contact' => $contact,
            'notFoundMessage' => null,
        ]);
    }

    public static function privacyPolicy(): void
    {
        $settings = SettingsService::all();
        Helpers::render('storefront/privacy', [
            'pageTitle' => 'Kebijakan Privasi — ' . ($settings['brand_name'] ?? 'Operator Kit'),
            'settings' => $settings,
        ]);
    }

    public static function termsOfService(): void
    {
        $settings = SettingsService::all();
        Helpers::render('storefront/terms', [
            'pageTitle' => 'Syarat & Ketentuan — ' . ($settings['brand_name'] ?? 'Operator Kit'),
            'settings' => $settings,
        ]);
    }

    /**
     * API v1: Kompatibel dengan SekolahSite SystemUpdateController::check() & update()
     * GET /api/v1/check?license_key=...&domain=...&version=...&require_module=...&require_theme=...
     */
    public static function apiLicenseCheck(): void
    {
        $licenseKey = (string) ($_GET['license_key'] ?? '');
        $domain = (string) ($_GET['domain'] ?? '');
        $version = (string) ($_GET['version'] ?? '1.0.0');
        $requireModule = isset($_GET['require_module']) ? (string) $_GET['require_module'] : null;
        $requireTheme = isset($_GET['require_theme']) ? (string) $_GET['require_theme'] : null;

        if (trim($licenseKey) === '') {
            Helpers::json([
                'valid' => false,
                'authorized' => false,
                'code' => 'MISSING_KEY',
                'message' => 'Parameter license_key wajib diisi.',
            ], 400);
        }

        $result = OrderService::checkLicenseApi($licenseKey, $domain, $version, $requireModule, $requireTheme);
        Helpers::json($result, 200);
    }

    /**
     * API v1: Unduh paket update / add-on / tema .zip berlisensi langsung dari SekolahSite (1-Klik)
     * GET /api/v1/download?license_key=...&module=...&domain=...&sig=...
     */
    public static function apiLicenseDownload(): void
    {
        $licenseKey = strtoupper(trim((string) ($_GET['license_key'] ?? '')));
        $moduleKey = strtolower(trim((string) ($_GET['module'] ?? '')));
        $reqDomain = OrderService::normalizeDomain((string) ($_GET['domain'] ?? ''));
        $sig = (string) ($_GET['sig'] ?? '');

        if ($licenseKey === '' || $moduleKey === '') {
            http_response_code(400);
            exit('Parameter license_key dan module wajib diisi.');
        }

        $pdo = Database::pdo();
        $stmt = $pdo->prepare("SELECT * FROM licenses WHERE license_key = ? AND status = 'ACTIVE' LIMIT 1");
        $stmt->execute([$licenseKey]);
        $lic = $stmt->fetch();

        if (!$lic) {
            http_response_code(403);
            exit('Lisensi tidak valid atau sedang dinonaktifkan.');
        }

        $boundDomain = OrderService::normalizeDomain((string) ($lic['domain'] ?? ''));
        if ($boundDomain !== '' && $reqDomain !== '' && !OrderService::isLocalHost($reqDomain) && $boundDomain !== $reqDomain) {
            http_response_code(403);
            exit("Lisensi terikat ke domain {$boundDomain}, tidak dapat diunduh untuk {$reqDomain}.");
        }

        // Validasi HMAC signature (256-bit app_secret + kompatibilitas mundur)
        if (!OrderService::verifyDownloadSignature($lic, $moduleKey, $boundDomain, $sig)) {
            http_response_code(403);
            exit('Signature unduhan tidak valid atau sudah kadaluarsa. Silakan klik Cek Lisensi ulang.');
        }

        if (!OrderService::canDownloadModule($lic, $moduleKey)) {
            http_response_code(403);
            exit('Modul atau tema ini belum terdaftar pada License Key Anda.');
        }

        $module = ModuleService::findByKey($moduleKey);
        if (!$module) {
            http_response_code(404);
            exit('Paket modul tidak ditemukan di katalog.');
        }

        $path = ModuleService::zipPath($module);
        if ($path) {
            ModuleService::incrementDownload($module['id']);
            $downloadName = $module['zip_original_name'] ?: ($module['recommended_zip'] ?: ('opkit-' . $moduleKey . '-v' . $module['version'] . '.zip'));
            header('Content-Type: application/zip');
            header('Content-Disposition: attachment; filename="' . basename($downloadName) . '"');
            header('Content-Length: ' . filesize($path));
            header('Cache-Control: no-store, no-cache, must-revalidate');
            readfile($path);
            exit;
        }

        if (!empty($module['external_download_url']) && preg_match('#^https?://#i', $module['external_download_url'])) {
            ModuleService::incrementDownload($module['id']);
            Helpers::redirect($module['external_download_url']);
        }

        http_response_code(404);
        exit('File paket ZIP belum diunggah oleh admin.');
    }

    /**
     * API publik katalog modul (berguna untuk integrasi eksternal/widget)
     */
    public static function apiCatalog(): void
    {
        $modules = ModuleService::all(true);
        $clean = array_map(fn($m) => [
            'id' => $m['id'],
            'module_key' => $m['module_key'],
            'name' => $m['name'],
            'category' => $m['category'],
            'price' => $m['price'],
            'original_price' => $m['original_price'],
            'version' => $m['version'],
            'summary' => $m['summary'],
            'features' => $m['features'],
        ], $modules);

        Helpers::json(['ok' => true, 'modules' => $clean]);
    }
}
