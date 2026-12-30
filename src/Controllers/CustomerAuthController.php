<?php

declare(strict_types=1);

namespace OpKit\Controllers;

use OpKit\Helpers;
use OpKit\Services\CustomerAuthService;
use OpKit\Services\RateLimiterService;
use OpKit\Services\SettingsService;

class CustomerAuthController
{
    public static function authPage(): void
    {
        $next = CustomerAuthService::sanitizeNext((string) ($_GET['next'] ?? '/akun'));
        if (CustomerAuthService::current()) {
            Helpers::redirect($next);
        }

        $tab = ($_GET['tab'] ?? 'login') === 'register' ? 'register' : 'login';
        $settings = SettingsService::all();

        Helpers::render('storefront/auth', [
            'pageTitle' => 'Masuk / Daftar Pembeli — ' . ($settings['brand_name'] ?? 'Operator Kit'),
            'settings' => $settings,
            'tab' => $tab,
            'next' => $next,
            'googleConfigured' => CustomerAuthService::isGoogleConfigured(),
        ]);
    }

    public static function loginEmail(): void
    {
        $next = CustomerAuthService::sanitizeNext((string) ($_POST['next'] ?? '/akun'));
        if (!Helpers::verifyCsrf($_POST['_csrf'] ?? null)) {
            Helpers::flash('error', 'Sesi formulir habis. Silakan ulangi.');
            Helpers::redirect('/masuk?next=' . rawurlencode($next));
        }

        $email = (string) ($_POST['email'] ?? '');
        $lockSec = RateLimiterService::lockoutRemainingSeconds('customer_login', $email);
        if ($lockSec > 0) {
            $mins = (int) ceil($lockSec / 60);
            Helpers::flash('error', "Terlalu banyak percobaan login gagal. Coba lagi dalam {$mins} menit.");
            Helpers::redirect('/masuk?tab=login&next=' . rawurlencode($next));
        }

        try {
            $customer = CustomerAuthService::loginEmail(
                $email,
                (string) ($_POST['password'] ?? '')
            );
            RateLimiterService::clear('customer_login', $email);
            Helpers::flash('success', 'Selamat datang kembali, ' . $customer['name'] . '! Data Anda siap digunakan saat checkout.');
            Helpers::redirect($next);
        } catch (\Throwable $e) {
            RateLimiterService::recordFailure('customer_login', $email);
            Helpers::flash('error', $e->getMessage());
            Helpers::redirect('/masuk?tab=login&next=' . rawurlencode($next));
        }
    }

    public static function registerEmail(): void
    {
        $next = CustomerAuthService::sanitizeNext((string) ($_POST['next'] ?? '/akun'));
        if (!Helpers::verifyCsrf($_POST['_csrf'] ?? null)) {
            Helpers::flash('error', 'Sesi formulir habis. Silakan ulangi.');
            Helpers::redirect('/masuk?tab=register&next=' . rawurlencode($next));
        }

        try {
            $customer = CustomerAuthService::registerEmail(
                (string) ($_POST['name'] ?? ''),
                (string) ($_POST['email'] ?? ''),
                (string) ($_POST['password'] ?? ''),
                (string) ($_POST['school_name'] ?? ''),
                (string) ($_POST['whatsapp'] ?? '')
            );
            Helpers::flash('success', 'Akun berhasil dibuat! Selamat datang, ' . $customer['name'] . '.');
            Helpers::redirect($next);
        } catch (\Throwable $e) {
            Helpers::flash('error', $e->getMessage());
            Helpers::redirect('/masuk?tab=register&next=' . rawurlencode($next));
        }
    }

    public static function googleRedirect(): void
    {
        $next = CustomerAuthService::sanitizeNext((string) ($_GET['next'] ?? '/checkout'));

        if (!CustomerAuthService::isGoogleConfigured()) {
            Helpers::flash('error', 'Login Google belum diaktifkan oleh admin. Silakan masuk atau daftar menggunakan Email.');
            Helpers::redirect('/masuk?next=' . rawurlencode($next));
        }

        Helpers::redirect(CustomerAuthService::googleAuthUrl($next));
    }

    public static function googleDemoSubmit(): void
    {
        $next = CustomerAuthService::sanitizeNext((string) ($_POST['next'] ?? '/checkout'));
        if (!Helpers::verifyCsrf($_POST['_csrf'] ?? null)) {
            Helpers::flash('error', 'Token keamanan tidak valid.');
            Helpers::redirect('/masuk?next=' . rawurlencode($next));
        }

        if (CustomerAuthService::isGoogleConfigured()) {
            Helpers::redirect(CustomerAuthService::googleAuthUrl($next));
        }

        $email = strtolower(trim((string) ($_POST['email'] ?? '')));
        $name = trim((string) ($_POST['name'] ?? ''));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            Helpers::flash('error', 'Masukkan email Google yang valid.');
            Helpers::redirect('/auth/google?next=' . rawurlencode($next));
        }

        $googleId = 'demo_google_' . substr(hash('sha256', $email), 0, 16);
        $customer = CustomerAuthService::loginOrCreateGoogle($googleId, $email, $name ?: explode('@', $email)[0], null);
        Helpers::flash('success', 'Berhasil masuk dengan akun Google (' . $customer['email'] . ').');
        Helpers::redirect($next);
    }

    public static function googleCallback(): void
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }
        $next = CustomerAuthService::sanitizeNext((string) ($_SESSION['_auth_next'] ?? '/checkout'));
        $expectedState = (string) ($_SESSION['_google_oauth_state'] ?? '');
        unset($_SESSION['_google_oauth_state'], $_SESSION['_auth_next']);

        $state = (string) ($_GET['state'] ?? '');
        $code = (string) ($_GET['code'] ?? '');
        $error = (string) ($_GET['error'] ?? '');

        if ($error !== '') {
            Helpers::flash('error', 'Login Google dibatalkan.');
            Helpers::redirect('/masuk?next=' . rawurlencode($next));
        }

        if ($expectedState === '' || !hash_equals($expectedState, $state) || $code === '') {
            Helpers::flash('error', 'Verifikasi state Google OAuth gagal. Silakan coba lagi.');
            Helpers::redirect('/masuk?next=' . rawurlencode($next));
        }

        try {
            $profile = CustomerAuthService::exchangeGoogleCode($code);
            $customer = CustomerAuthService::loginOrCreateGoogle(
                $profile['google_id'],
                $profile['email'],
                $profile['name'],
                $profile['avatar_url'] ?: null
            );
            Helpers::flash('success', 'Berhasil masuk dengan Google sebagai ' . $customer['name'] . '!');
            Helpers::redirect($next);
        } catch (\Throwable $e) {
            Helpers::flash('error', $e->getMessage());
            Helpers::redirect('/masuk?next=' . rawurlencode($next));
        }
    }

    public static function logout(): void
    {
        if (!Helpers::verifyCsrf($_POST['_csrf'] ?? null)) {
            Helpers::flash('error', 'Token keamanan logout tidak valid.');
            Helpers::redirect('/akun');
        }
        CustomerAuthService::logout();
        Helpers::flash('success', 'Anda telah keluar dari akun pembeli.');
        Helpers::redirect('/');
    }

    public static function account(): void
    {
        $customer = CustomerAuthService::current();
        if (!$customer) {
            Helpers::redirect('/masuk?next=/akun');
        }

        $settings = SettingsService::all();
        $orders = CustomerAuthService::customerOrders($customer);
        $licenses = CustomerAuthService::customerLicenses($customer);

        Helpers::render('storefront/account', [
            'pageTitle' => 'Akun Saya & Unduh Modul — ' . ($settings['brand_name'] ?? 'Operator Kit'),
            'settings' => $settings,
            'customer' => $customer,
            'orders' => $orders,
            'licenses' => $licenses,
        ]);
    }

    public static function updateProfile(): void
    {
        $customer = CustomerAuthService::current();
        if (!$customer) {
            Helpers::redirect('/masuk?next=/akun');
        }
        if (!Helpers::verifyCsrf($_POST['_csrf'] ?? null)) {
            Helpers::flash('error', 'Token keamanan tidak valid.');
            Helpers::redirect('/akun');
        }

        CustomerAuthService::updateProfile((int) $customer['id'], $_POST);
        Helpers::flash('success', 'Profil sekolah & kontak berhasil disimpan. Checkout berikutnya otomatis terisi!');
        Helpers::redirect('/akun');
    }
}
