<?php

declare(strict_types=1);

namespace OpKit\Controllers;

use OpKit\Database;
use OpKit\Helpers;
use OpKit\Services\ModuleService;
use OpKit\Services\OrderService;
use OpKit\Services\PaymentService;
use OpKit\Services\RateLimiterService;
use OpKit\Services\SettingsService;

class AdminController
{
    public static function loginForm(): void
    {
        Helpers::sendSecurityHeaders(true);
        if (Helpers::isAdminLoggedIn()) {
            Helpers::redirect('/admin');
        }
        Helpers::render('admin/login', [
            'pageTitle' => 'Login Admin — Operator Kit',
            'settings' => SettingsService::all(),
        ], null);
    }

    public static function loginSubmit(): void
    {
        Helpers::sendSecurityHeaders(true);
        if (!Helpers::verifyCsrf($_POST['_csrf'] ?? null)) {
            Helpers::flash('error', 'Token keamanan tidak valid. Silakan coba lagi.');
            Helpers::redirect('/admin/login');
        }

        $email = trim((string) ($_POST['email'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');

        $lockSec = RateLimiterService::lockoutRemainingSeconds('admin_login', $email);
        if ($lockSec > 0) {
            $mins = (int) ceil($lockSec / 60);
            Helpers::flash('error', "Terlalu banyak percobaan login gagal. Coba lagi dalam {$mins} menit.");
            Helpers::redirect('/admin/login');
        }

        $pdo = Database::pdo();
        $stmt = $pdo->prepare('SELECT * FROM admins WHERE LOWER(email) = LOWER(?) LIMIT 1');
        $stmt->execute([$email]);
        $admin = $stmt->fetch();

        // Konstanta hash dummy untuk mencegah timing side-channel bila email tidak ditemukan
        $dummyHash = '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi';
        $valid = $admin
            ? password_verify($password, (string) $admin['password_hash'])
            : (password_verify($password, $dummyHash) && false);

        if (!$admin || !$valid) {
            RateLimiterService::recordFailure('admin_login', $email);
            usleep(250000); // Perlambat brute-force
            Helpers::flash('error', 'Email atau password admin salah.');
            Helpers::redirect('/admin/login');
        }

        RateLimiterService::clear('admin_login', $email);
        Helpers::startSecureSession();
        session_regenerate_id(true);
        $_SESSION['admin_id'] = (int) $admin['id'];
        $_SESSION['admin_name'] = (string) $admin['name'];
        $_SESSION['admin_email'] = (string) $admin['email'];
        $_SESSION['admin_last_active'] = time();
        $_SESSION['admin_ua_hash'] = hash('sha256', (string) ($_SERVER['HTTP_USER_AGENT'] ?? ''));
        $_SESSION['admin_default_pw_warn'] = password_verify(
            (string) (Database::config()['admin']['default_password'] ?? 'opkit12345'),
            (string) $admin['password_hash']
        );

        Helpers::flash('success', 'Selamat datang kembali, ' . $admin['name'] . '!');
        Helpers::redirect('/admin');
    }

    public static function logout(): void
    {
        Helpers::startSecureSession();
        if (!Helpers::verifyCsrf($_POST['_csrf'] ?? null)) {
            Helpers::flash('error', 'Token keamanan logout tidak valid.');
            Helpers::redirect('/admin');
        }
        unset(
            $_SESSION['admin_id'],
            $_SESSION['admin_name'],
            $_SESSION['admin_email'],
            $_SESSION['admin_last_active'],
            $_SESSION['admin_ua_hash'],
            $_SESSION['admin_default_pw_warn']
        );
        session_regenerate_id(true);
        Helpers::flash('success', 'Anda telah keluar dari Admin Panel.');
        Helpers::redirect('/admin/login');
    }

    public static function dashboard(): void
    {
        Helpers::requireAdmin();
        $stats = OrderService::stats();
        $recentOrders = array_slice(OrderService::all(), 0, 8);
        $modules = ModuleService::all(false);

        Helpers::render('admin/dashboard', [
            'pageTitle' => 'Dashboard Admin — Operator Kit',
            'activeNav' => 'dashboard',
            'settings' => SettingsService::all(),
            'stats' => $stats,
            'recentOrders' => $recentOrders,
            'modules' => $modules,
        ], 'layouts/admin');
    }

    public static function modulesIndex(): void
    {
        Helpers::requireAdmin();
        Helpers::render('admin/modules', [
            'pageTitle' => 'Kelola Produk, Tema & Modul — Admin OpKit',
            'activeNav' => 'modules',
            'settings' => SettingsService::all(),
            'modules' => ModuleService::all(false),
        ], 'layouts/admin');
    }

    public static function modulesSyncCatalog(): void
    {
        Helpers::requireAdmin();
        if (!Helpers::verifyCsrf($_POST['_csrf'] ?? null)) {
            Helpers::flash('error', 'Token CSRF tidak valid.');
            Helpers::redirect('/admin/modules');
        }
        $res = ModuleService::syncDefaultCatalog();
        Helpers::flash(
            'success',
            sprintf(
                'Sinkronisasi katalog selesai: %d paket baru ditambahkan, %d diperbarui, %d item lawas dinonaktifkan.',
                $res['added'],
                $res['updated'],
                $res['deactivated']
            )
        );
        Helpers::redirect('/admin/modules');
    }

    public static function moduleCreateForm(): void
    {
        Helpers::requireAdmin();
        Helpers::render('admin/module_form', [
            'pageTitle' => 'Tambah Modul Baru — Admin OpKit',
            'activeNav' => 'modules',
            'settings' => SettingsService::all(),
            'module' => null,
            'releases' => [],
        ], 'layouts/admin');
    }

    public static function moduleStore(): void
    {
        Helpers::requireAdmin();
        if (!Helpers::verifyCsrf($_POST['_csrf'] ?? null)) {
            Helpers::flash('error', 'Token CSRF tidak valid.');
            Helpers::redirect('/admin/modules');
        }

        try {
            $zipFile = $_FILES['zip_file'] ?? null;
            $mod = ModuleService::create($_POST, $zipFile);
            Helpers::flash('success', 'Modul "' . $mod['name'] . '" berhasil ditambahkan dan siap dijual di halaman utama.');
            Helpers::redirect('/admin/modules');
        } catch (\Throwable $e) {
            Helpers::flash('error', 'Gagal menambah modul: ' . $e->getMessage());
            Helpers::redirect('/admin/modules/create');
        }
    }

    public static function moduleEditForm(int $id): void
    {
        Helpers::requireAdmin();
        $module = ModuleService::find($id);
        if (!$module) {
            Helpers::flash('error', 'Modul tidak ditemukan.');
            Helpers::redirect('/admin/modules');
        }

        Helpers::render('admin/module_form', [
            'pageTitle' => 'Edit Modul: ' . $module['short_name'] . ' — Admin OpKit',
            'activeNav' => 'modules',
            'settings' => SettingsService::all(),
            'module' => $module,
            'releases' => ModuleService::releases($id),
        ], 'layouts/admin');
    }

    public static function moduleUpdate(int $id): void
    {
        Helpers::requireAdmin();
        if (!Helpers::verifyCsrf($_POST['_csrf'] ?? null)) {
            Helpers::flash('error', 'Token CSRF tidak valid.');
            Helpers::redirect('/admin/modules');
        }

        try {
            $zipFile = $_FILES['zip_file'] ?? null;
            $mod = ModuleService::update($id, $_POST, $zipFile);
            Helpers::flash('success', 'Perubahan modul "' . $mod['name'] . '" berhasil disimpan.');
            Helpers::redirect('/admin/modules/' . $id . '/edit');
        } catch (\Throwable $e) {
            Helpers::flash('error', 'Gagal memperbarui modul: ' . $e->getMessage());
            Helpers::redirect('/admin/modules/' . $id . '/edit');
        }
    }

    public static function moduleToggle(int $id): void
    {
        Helpers::requireAdmin();
        if (Helpers::verifyCsrf($_POST['_csrf'] ?? null)) {
            ModuleService::toggleActive($id);
            Helpers::flash('success', 'Status tampil modul berhasil diperbarui.');
        }
        Helpers::redirect('/admin/modules');
    }

    public static function moduleDelete(int $id): void
    {
        Helpers::requireAdmin();
        if (!Helpers::verifyCsrf($_POST['_csrf'] ?? null)) {
            Helpers::flash('error', 'Token CSRF tidak valid.');
            Helpers::redirect('/admin/modules');
        }

        try {
            ModuleService::delete($id);
            Helpers::flash('success', 'Modul berhasil dihapus.');
        } catch (\Throwable $e) {
            Helpers::flash('error', $e->getMessage());
        }
        Helpers::redirect('/admin/modules');
    }

    public static function moduleTestDownload(int $id): void
    {
        Helpers::requireAdmin();
        $module = ModuleService::find($id);
        $path = $module ? ModuleService::zipPath($module) : null;
        if (!$module || !$path) {
            Helpers::flash('error', 'File ZIP belum tersedia untuk modul ini.');
            Helpers::redirect('/admin/modules');
        }
        $downloadName = $module['zip_original_name'] ?: ('opkit-' . $module['module_key'] . '-v' . $module['version'] . '.zip');
        header('Content-Type: application/zip');
        header('Content-Disposition: attachment; filename="' . basename($downloadName) . '"');
        header('Content-Length: ' . filesize($path));
        readfile($path);
        exit;
    }

    public static function ordersIndex(): void
    {
        Helpers::requireAdmin();
        $status = strtoupper(trim((string) ($_GET['status'] ?? '')));
        Helpers::render('admin/orders', [
            'pageTitle' => 'Pesanan & Transaksi — Admin OpKit',
            'activeNav' => 'orders',
            'settings' => SettingsService::all(),
            'orders' => OrderService::all($status),
            'statusFilter' => $status,
        ], 'layouts/admin');
    }

    public static function orderMarkPaid(string $orderCode): void
    {
        Helpers::requireAdmin();
        if (!Helpers::verifyCsrf($_POST['_csrf'] ?? null)) {
            Helpers::flash('error', 'Token CSRF tidak valid.');
            Helpers::redirect('/admin/orders');
        }
        try {
            OrderService::markAsPaid($orderCode, 'admin_manual');
            Helpers::flash('success', 'Pesanan ' . $orderCode . ' ditandai LUNAS dan lisensi telah diterbitkan.');
        } catch (\Throwable $e) {
            Helpers::flash('error', $e->getMessage());
        }
        Helpers::redirect('/admin/orders');
    }

    public static function orderCancel(string $orderCode): void
    {
        Helpers::requireAdmin();
        if (Helpers::verifyCsrf($_POST['_csrf'] ?? null)) {
            OrderService::markStatus($orderCode, 'CANCELLED');
            Helpers::flash('success', 'Pesanan ' . $orderCode . ' dibatalkan.');
        }
        Helpers::redirect('/admin/orders');
    }

    public static function licensesIndex(): void
    {
        Helpers::requireAdmin();
        $paidModules = array_values(array_filter(
            ModuleService::all(false),
            fn($m) => $m['is_active'] && $m['category'] !== 'free' && !in_array($m['module_key'], ModuleService::OBSOLETE_KEYS, true)
        ));

        Helpers::render('admin/licenses', [
            'pageTitle' => 'Manajemen Lisensi Sekolah — Admin OpKit',
            'activeNav' => 'licenses',
            'settings' => SettingsService::all(),
            'licenses' => OrderService::allLicenses(),
            'paidModules' => $paidModules,
        ], 'layouts/admin');
    }

    public static function licenseCreate(): void
    {
        Helpers::requireAdmin();
        if (!Helpers::verifyCsrf($_POST['_csrf'] ?? null)) {
            Helpers::flash('error', 'Token CSRF tidak valid.');
            Helpers::redirect('/admin/licenses');
        }
        try {
            $lic = OrderService::createManualLicense($_POST);
            Helpers::flash('success', 'Lisensi manual berhasil diterbitkan: ' . $lic['license_key'] . ' untuk ' . $lic['school_name'] . '.');
        } catch (\Throwable $e) {
            Helpers::flash('error', 'Gagal menerbitkan lisensi: ' . $e->getMessage());
        }
        Helpers::redirect('/admin/licenses');
    }

    public static function licenseToggle(int $id): void
    {
        Helpers::requireAdmin();
        if (Helpers::verifyCsrf($_POST['_csrf'] ?? null)) {
            OrderService::toggleLicenseStatus($id);
            Helpers::flash('success', 'Status lisensi berhasil diubah.');
        }
        Helpers::redirect('/admin/licenses');
    }

    public static function licenseResetDomain(int $id): void
    {
        Helpers::requireAdmin();
        if (Helpers::verifyCsrf($_POST['_csrf'] ?? null)) {
            OrderService::resetLicenseDomain($id);
            Helpers::flash('success', 'Ikatan domain lisensi berhasil direset. Sekolah dapat mengaktifkan ulang di domain baru.');
        }
        Helpers::redirect('/admin/licenses');
    }

    public static function licenseUpdateModules(int $id): void
    {
        Helpers::requireAdmin();
        if (Helpers::verifyCsrf($_POST['_csrf'] ?? null)) {
            $mods = is_array($_POST['modules'] ?? null) ? $_POST['modules'] : [];
            $domain = isset($_POST['domain']) ? (string) $_POST['domain'] : null;
            OrderService::updateLicenseModules($id, $mods, $domain);
            Helpers::flash('success', 'Daftar modul & domain lisensi berhasil diperbarui.');
        }
        Helpers::redirect('/admin/licenses');
    }

    public static function settingsForm(): void
    {
        Helpers::requireAdmin();
        $pdo = Database::pdo();
        $logs = $pdo->query('SELECT * FROM webhook_logs ORDER BY id DESC LIMIT 15')->fetchAll();

        Helpers::render('admin/settings', [
            'pageTitle' => 'Pengaturan Toko, WA & Payment Gateway — Admin OpKit',
            'activeNav' => 'settings',
            'settings' => SettingsService::all(),
            'webhookLogs' => $logs,
        ], 'layouts/admin');
    }

    public static function settingsSave(): void
    {
        Helpers::requireAdmin();
        if (!Helpers::verifyCsrf($_POST['_csrf'] ?? null)) {
            Helpers::flash('error', 'Token CSRF tidak valid.');
            Helpers::redirect('/admin/settings');
        }

        $allowed = [
            'brand_name',
            'brand_domain',
            'product_name',
            'whatsapp_number',
            'whatsapp_display',
            'whatsapp_default_message',
            'support_email',
            'demo_url',
            'demo_admin_note',
            'footer_note',
            'payment_provider',
            'payment_expiry_hours',
            'midtrans_server_key',
            'midtrans_signature_key',
            'midtrans_client_key',
            'midtrans_merchant_id',
            'tripay_api_key',
            'tripay_private_key',
            'tripay_merchant_code',
            'tripay_qris_channel',
            'doku_client_id',
            'doku_secret_key',
            'google_client_id',
            'google_client_secret',
        ];

        $updates = [];
        foreach ($allowed as $key) {
            if (array_key_exists($key, $_POST)) {
                $updates[$key] = trim((string) $_POST[$key]);
            }
        }
        $updates['payment_sandbox'] = !empty($_POST['payment_sandbox']) ? '1' : '0';

        SettingsService::setMany($updates);

        // Optional: update email/password admin (wajib verifikasi password saat ini)
        $newEmail = strtolower(trim((string) ($_POST['new_admin_email'] ?? '')));
        $newPass = (string) ($_POST['new_admin_password'] ?? '');
        $currentPass = (string) ($_POST['current_admin_password'] ?? '');
        $currentEmail = strtolower((string) ($_SESSION['admin_email'] ?? ''));
        $wantsCredChange = ($newPass !== '') || ($newEmail !== '' && $newEmail !== $currentEmail);

        if ($wantsCredChange) {
            $pdo = Database::pdo();
            $admStmt = $pdo->prepare('SELECT * FROM admins WHERE id = ? LIMIT 1');
            $admStmt->execute([(int) $_SESSION['admin_id']]);
            $admRow = $admStmt->fetch();

            if (!$admRow || $currentPass === '' || !password_verify($currentPass, (string) $admRow['password_hash'])) {
                Helpers::flash('error', 'Pengaturan toko disimpan, tetapi perubahan email/password admin ditolak karena Password Admin Saat Ini salah atau kosong.');
                Helpers::redirect('/admin/settings');
            }

            if ($newEmail !== '' && !filter_var($newEmail, FILTER_VALIDATE_EMAIL)) {
                Helpers::flash('error', 'Pengaturan toko disimpan, tetapi format Email Admin baru tidak valid.');
                Helpers::redirect('/admin/settings');
            }

            if ($newPass !== '' && strlen($newPass) < 10) {
                Helpers::flash('error', 'Pengaturan toko disimpan, tetapi password admin baru minimal 10 karakter agar kuat.');
                Helpers::redirect('/admin/settings');
            }

            $finalEmail = $newEmail !== '' ? $newEmail : (string) $admRow['email'];
            $finalHash = $newPass !== '' ? password_hash($newPass, PASSWORD_DEFAULT) : (string) $admRow['password_hash'];

            $updAdm = $pdo->prepare('UPDATE admins SET email = ?, password_hash = ?, updated_at = ? WHERE id = ?');
            $updAdm->execute([$finalEmail, $finalHash, date('Y-m-d H:i:s'), (int) $_SESSION['admin_id']]);
            $_SESSION['admin_email'] = $finalEmail;
            if ($newPass !== '') {
                $_SESSION['admin_default_pw_warn'] = false;
            }
            session_regenerate_id(true);
        }

        Helpers::flash('success', 'Pengaturan toko, WhatsApp, dan Payment Gateway berhasil disimpan.');
        Helpers::redirect('/admin/settings');
    }

    public static function testTripay(): void
    {
        Helpers::requireAdmin();
        if (!Helpers::verifyCsrf($_POST['_csrf'] ?? null)) {
            Helpers::flash('error', 'Token keamanan tidak valid.');
            Helpers::redirect('/admin/settings');
        }

        $res = PaymentService::testTripayConnection();
        Helpers::flash($res['ok'] ? 'success' : 'error', $res['message']);
        Helpers::redirect('/admin/settings');
    }

    public static function testMidtrans(): void
    {
        Helpers::requireAdmin();
        if (!Helpers::verifyCsrf($_POST['_csrf'] ?? null)) {
            Helpers::flash('error', 'Token keamanan tidak valid.');
            Helpers::redirect('/admin/settings');
        }

        $res = PaymentService::testMidtransConnection();
        Helpers::flash($res['ok'] ? 'success' : 'error', $res['message']);
        Helpers::redirect('/admin/settings');
    }

    public static function testDoku(): void
    {
        Helpers::requireAdmin();
        if (!Helpers::verifyCsrf($_POST['_csrf'] ?? null)) {
            Helpers::flash('error', 'Token keamanan tidak valid.');
            Helpers::redirect('/admin/settings');
        }

        $res = PaymentService::testDokuConnection();
        Helpers::flash($res['ok'] ? 'success' : 'error', $res['message']);
        Helpers::redirect('/admin/settings');
    }
}
