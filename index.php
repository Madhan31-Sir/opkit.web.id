<?php

declare(strict_types=1);

// Front Controller Operator Kit (opkit.web.id)
$defaults = require __DIR__ . '/config/defaults.php';
date_default_timezone_set($defaults['app']['timezone'] ?? 'Asia/Jakarta');

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

// Simple PSR-4 Autoloader untuk namespace OpKit\
spl_autoload_register(function (string $class): void {
    $prefix = 'OpKit\\';
    if (!str_starts_with($class, $prefix)) {
        return;
    }
    $relative = substr($class, strlen($prefix));
    $file = __DIR__ . '/src/' . str_replace('\\', '/', $relative) . '.php';
    if (is_file($file)) {
        require_once $file;
    }
});

use OpKit\Controllers\AdminController;
use OpKit\Controllers\CustomerAuthController;
use OpKit\Controllers\StorefrontController;
use OpKit\Controllers\WebhookController;
use OpKit\Database;
use OpKit\Helpers;

// Pastikan database & tabel awal siap
Database::pdo();

$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
$uriPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$path = '/' . trim($uriPath, '/');
if ($path !== '/' && str_ends_with($path, '/')) {
    $path = rtrim($path, '/');
}

// --- PUBLIC STOREFRONT ROUTES ---
if ($path === '/' && $method === 'GET') {
    StorefrontController::home();
    exit;
}

if ($path === '/download-gratis' && $method === 'GET') {
    StorefrontController::downloadFree(null);
    exit;
}

if (preg_match('#^/download-gratis/([a-z0-9\-]+)$#', $path, $m) && $method === 'GET') {
    StorefrontController::downloadFree($m[1]);
    exit;
}

if ($path === '/checkout' && $method === 'GET') {
    StorefrontController::checkoutForm();
    exit;
}

if ($path === '/checkout' && $method === 'POST') {
    StorefrontController::checkoutSubmit();
    exit;
}

if ($path === '/cek-pesanan' && in_array($method, ['GET', 'POST'], true)) {
    StorefrontController::trackOrders();
    exit;
}

if (in_array($path, ['/kebijakan-privasi', '/privacy-policy', '/privacy'], true) && $method === 'GET') {
    StorefrontController::privacyPolicy();
    exit;
}

if (in_array($path, ['/syarat-ketentuan', '/terms-of-service', '/terms'], true) && $method === 'GET') {
    StorefrontController::termsOfService();
    exit;
}

// --- CUSTOMER AUTH & ACCOUNT ROUTES (Google & Email) ---
if ($path === '/masuk' && $method === 'GET') {
    CustomerAuthController::authPage();
    exit;
}
if ($path === '/masuk' && $method === 'POST') {
    CustomerAuthController::loginEmail();
    exit;
}
if ($path === '/daftar' && $method === 'POST') {
    CustomerAuthController::registerEmail();
    exit;
}
if ($path === '/auth/google' && $method === 'GET') {
    CustomerAuthController::googleRedirect();
    exit;
}
if ($path === '/auth/google/callback' && $method === 'GET') {
    CustomerAuthController::googleCallback();
    exit;
}
if ($path === '/keluar' && $method === 'POST') {
    CustomerAuthController::logout();
    exit;
}
if ($path === '/akun' && $method === 'GET') {
    CustomerAuthController::account();
    exit;
}
if ($path === '/akun/profil' && $method === 'POST') {
    CustomerAuthController::updateProfile();
    exit;
}

if (preg_match('#^/order/([A-Za-z0-9\-]+)$#', $path, $m) && $method === 'GET') {
    StorefrontController::orderDetail($m[1]);
    exit;
}

if (preg_match('#^/order/([A-Za-z0-9\-]+)/status$#', $path, $m) && $method === 'GET') {
    StorefrontController::orderStatusApi($m[1]);
    exit;
}

if (preg_match('#^/order/([A-Za-z0-9\-]+)/simulate-pay$#', $path, $m) && $method === 'POST') {
    WebhookController::simulatePay($m[1]);
    exit;
}

if (preg_match('#^/order/([A-Za-z0-9\-]+)/download/(\d+)$#', $path, $m) && $method === 'GET') {
    StorefrontController::downloadModule($m[1], (int) $m[2]);
    exit;
}

// --- WEBHOOK & PUBLIC LICENSE API ROUTES ---
if ($path === '/api/webhook/midtrans' && $method === 'POST') {
    WebhookController::midtrans();
    exit;
}

if ($path === '/api/webhook/tripay' && $method === 'POST') {
    WebhookController::tripay();
    exit;
}

if ($path === '/api/webhook/doku' && $method === 'POST') {
    WebhookController::doku();
    exit;
}

if ($path === '/api/v1/check' && $method === 'GET') {
    StorefrontController::apiLicenseCheck();
    exit;
}

if ($path === '/api/v1/download' && $method === 'GET') {
    StorefrontController::apiLicenseDownload();
    exit;
}

if ($path === '/api/v1/catalog' && $method === 'GET') {
    StorefrontController::apiCatalog();
    exit;
}

// --- ADMIN PANEL ROUTES ---
if ($path === '/admin/login' && $method === 'GET') {
    AdminController::loginForm();
    exit;
}
if ($path === '/admin/login' && $method === 'POST') {
    AdminController::loginSubmit();
    exit;
}
if ($path === '/admin/logout' && $method === 'POST') {
    AdminController::logout();
    exit;
}
if ($path === '/admin' && $method === 'GET') {
    AdminController::dashboard();
    exit;
}
if ($path === '/admin/modules' && $method === 'GET') {
    AdminController::modulesIndex();
    exit;
}
if ($path === '/admin/modules/sync-catalog' && $method === 'POST') {
    AdminController::modulesSyncCatalog();
    exit;
}
if ($path === '/admin/modules/create' && $method === 'GET') {
    AdminController::moduleCreateForm();
    exit;
}
if ($path === '/admin/modules' && $method === 'POST') {
    AdminController::moduleStore();
    exit;
}
if (preg_match('#^/admin/modules/(\d+)/edit$#', $path, $m) && $method === 'GET') {
    AdminController::moduleEditForm((int) $m[1]);
    exit;
}
if (preg_match('#^/admin/modules/(\d+)/update$#', $path, $m) && $method === 'POST') {
    AdminController::moduleUpdate((int) $m[1]);
    exit;
}
if (preg_match('#^/admin/modules/(\d+)/toggle$#', $path, $m) && $method === 'POST') {
    AdminController::moduleToggle((int) $m[1]);
    exit;
}
if (preg_match('#^/admin/modules/(\d+)/delete$#', $path, $m) && $method === 'POST') {
    AdminController::moduleDelete((int) $m[1]);
    exit;
}
if (preg_match('#^/admin/modules/(\d+)/download$#', $path, $m) && $method === 'GET') {
    AdminController::moduleTestDownload((int) $m[1]);
    exit;
}
if ($path === '/admin/orders' && $method === 'GET') {
    AdminController::ordersIndex();
    exit;
}
if (preg_match('#^/admin/orders/([A-Za-z0-9\-]+)/mark-paid$#', $path, $m) && $method === 'POST') {
    AdminController::orderMarkPaid($m[1]);
    exit;
}
if (preg_match('#^/admin/orders/([A-Za-z0-9\-]+)/cancel$#', $path, $m) && $method === 'POST') {
    AdminController::orderCancel($m[1]);
    exit;
}
if ($path === '/admin/licenses' && $method === 'GET') {
    AdminController::licensesIndex();
    exit;
}
if ($path === '/admin/licenses/create' && $method === 'POST') {
    AdminController::licenseCreate();
    exit;
}
if (preg_match('#^/admin/licenses/(\d+)/toggle$#', $path, $m) && $method === 'POST') {
    AdminController::licenseToggle((int) $m[1]);
    exit;
}
if (preg_match('#^/admin/licenses/(\d+)/reset-domain$#', $path, $m) && $method === 'POST') {
    AdminController::licenseResetDomain((int) $m[1]);
    exit;
}
if (preg_match('#^/admin/licenses/(\d+)/modules$#', $path, $m) && $method === 'POST') {
    AdminController::licenseUpdateModules((int) $m[1]);
    exit;
}
if ($path === '/admin/settings' && $method === 'GET') {
    AdminController::settingsForm();
    exit;
}
if ($path === '/admin/settings' && $method === 'POST') {
    AdminController::settingsSave();
    exit;
}
if ($path === '/admin/settings/test-tripay' && $method === 'POST') {
    AdminController::testTripay();
    exit;
}
if ($path === '/admin/settings/test-midtrans' && $method === 'POST') {
    AdminController::testMidtrans();
    exit;
}
if ($path === '/admin/settings/test-doku' && $method === 'POST') {
    AdminController::testDoku();
    exit;
}

// 404 Fallback
http_response_code(404);
Helpers::render('storefront/track', [
    'pageTitle' => 'Halaman Tidak Ditemukan — Operator Kit',
    'settings' => \OpKit\Services\SettingsService::all(),
    'results' => [],
    'searched' => false,
    'query' => '',
    'contact' => '',
    'notFoundMessage' => 'Halaman yang Anda cari tidak ditemukan.',
]);
