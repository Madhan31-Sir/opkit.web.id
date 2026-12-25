<?php

declare(strict_types=1);

namespace OpKit\Services;

use OpKit\Database;
use OpKit\Helpers;
use RuntimeException;

class CustomerAuthService
{
    public static function current(): ?array
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }
        $id = (int) ($_SESSION['customer_id'] ?? 0);
        if ($id <= 0) {
            return null;
        }
        $customer = self::find($id);
        if (!$customer) {
            unset($_SESSION['customer_id']);
            return null;
        }
        return $customer;
    }

    public static function find(int $id): ?array
    {
        $pdo = Database::pdo();
        $stmt = $pdo->prepare('SELECT * FROM customers WHERE id = ? LIMIT 1');
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function findByEmail(string $email): ?array
    {
        $pdo = Database::pdo();
        $stmt = $pdo->prepare('SELECT * FROM customers WHERE LOWER(email) = LOWER(?) LIMIT 1');
        $stmt->execute([trim($email)]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function loginSession(array $customer): void
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }
        session_regenerate_id(true);
        $_SESSION['customer_id'] = (int) $customer['id'];
    }

    public static function logout(): void
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }
        unset($_SESSION['customer_id']);
    }

    public static function registerEmail(string $name, string $email, string $password, string $schoolName = '', string $whatsapp = ''): array
    {
        $name = trim($name);
        $email = strtolower(trim($email));
        if ($name === '') {
            throw new RuntimeException('Nama lengkap wajib diisi.');
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new RuntimeException('Alamat email tidak valid.');
        }
        if (strlen($password) < 6) {
            throw new RuntimeException('Password minimal 6 karakter.');
        }

        $existing = self::findByEmail($email);
        if ($existing) {
            if (!empty($existing['password_hash'])) {
                throw new RuntimeException('Email ini sudah terdaftar. Silakan masuk menggunakan email & password atau tombol Google.');
            }
            // Akun sebelumnya daftar via Google: tambahkan password agar bisa login via email juga
            $pdo = Database::pdo();
            $stmt = $pdo->prepare('UPDATE customers SET name = ?, password_hash = ?, school_name = COALESCE(NULLIF(?, ""), school_name), whatsapp = COALESCE(NULLIF(?, ""), whatsapp), updated_at = ? WHERE id = ?');
            $stmt->execute([
                $name,
                password_hash($password, PASSWORD_DEFAULT),
                trim($schoolName),
                trim($whatsapp),
                date('Y-m-d H:i:s'),
                $existing['id'],
            ]);
            $customer = self::find((int) $existing['id']);
            self::loginSession($customer);
            return $customer;
        }

        $pdo = Database::pdo();
        $now = date('Y-m-d H:i:s');
        $stmt = $pdo->prepare('INSERT INTO customers (name, email, password_hash, school_name, whatsapp, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?)');
        $stmt->execute([
            $name,
            $email,
            password_hash($password, PASSWORD_DEFAULT),
            trim($schoolName) ?: null,
            trim($whatsapp) ?: null,
            $now,
            $now,
        ]);

        $customer = self::find((int) $pdo->lastInsertId());
        self::linkPreviousOrdersByEmail($customer);
        self::loginSession($customer);
        return $customer;
    }

    public static function loginEmail(string $email, string $password): array
    {
        $customer = self::findByEmail($email);
        if (!$customer) {
            throw new RuntimeException('Email belum terdaftar. Silakan daftar cepat atau masuk dengan Google.');
        }
        if (empty($customer['password_hash'])) {
            throw new RuntimeException('Akun ini terdaftar menggunakan Google. Silakan klik "Masuk dengan Google" atau atur password lewat tab Daftar.');
        }
        if (!password_verify($password, (string) $customer['password_hash'])) {
            throw new RuntimeException('Password yang Anda masukkan salah.');
        }
        self::linkPreviousOrdersByEmail($customer);
        self::loginSession($customer);
        return $customer;
    }

    public static function loginOrCreateGoogle(string $googleId, string $email, string $name, ?string $avatarUrl = null): array
    {
        $email = strtolower(trim($email));
        $name = trim($name) ?: explode('@', $email)[0];
        $pdo = Database::pdo();
        $now = date('Y-m-d H:i:s');

        $stmt = $pdo->prepare('SELECT * FROM customers WHERE google_id = ? OR LOWER(email) = LOWER(?) LIMIT 1');
        $stmt->execute([$googleId, $email]);
        $existing = $stmt->fetch();

        if ($existing) {
            $upd = $pdo->prepare('UPDATE customers SET google_id = ?, name = COALESCE(NULLIF(name, ""), ?), avatar_url = COALESCE(?, avatar_url), updated_at = ? WHERE id = ?');
            $upd->execute([$googleId, $name, $avatarUrl, $now, $existing['id']]);
            $customer = self::find((int) $existing['id']);
        } else {
            $ins = $pdo->prepare('INSERT INTO customers (name, email, google_id, avatar_url, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?)');
            $ins->execute([$name, $email, $googleId, $avatarUrl, $now, $now]);
            $customer = self::find((int) $pdo->lastInsertId());
        }

        self::linkPreviousOrdersByEmail($customer);
        self::loginSession($customer);
        return $customer;
    }

    public static function updateProfile(int $customerId, array $data): array
    {
        $pdo = Database::pdo();
        $name = trim((string) ($data['name'] ?? ''));
        $school = trim((string) ($data['school_name'] ?? ''));
        $wa = trim((string) ($data['whatsapp'] ?? ''));
        $domain = trim((string) ($data['target_domain'] ?? ''));

        $stmt = $pdo->prepare('
            UPDATE customers
            SET name = COALESCE(NULLIF(?, ""), name),
                school_name = COALESCE(NULLIF(?, ""), school_name),
                whatsapp = COALESCE(NULLIF(?, ""), whatsapp),
                target_domain = COALESCE(NULLIF(?, ""), target_domain),
                updated_at = ?
            WHERE id = ?
        ');
        $stmt->execute([$name, $school, $wa, $domain, date('Y-m-d H:i:s'), $customerId]);
        return self::find($customerId) ?? [];
    }

    public static function isGoogleConfigured(): bool
    {
        return trim(SettingsService::get('google_client_id')) !== ''
            && trim(SettingsService::get('google_client_secret')) !== '';
    }

    public static function googleRedirectUri(): string
    {
        return Helpers::baseUrl('/auth/google/callback');
    }

    public static function googleAuthUrl(string $next = '/checkout'): string
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }
        $state = bin2hex(random_bytes(16));
        $_SESSION['_google_oauth_state'] = $state;
        $_SESSION['_auth_next'] = self::sanitizeNext($next);

        $params = [
            'client_id' => trim(SettingsService::get('google_client_id')),
            'redirect_uri' => self::googleRedirectUri(),
            'response_type' => 'code',
            'scope' => 'openid email profile',
            'state' => $state,
            'prompt' => 'select_account',
        ];
        return 'https://accounts.google.com/o/oauth2/v2/auth?' . http_build_query($params);
    }

    public static function exchangeGoogleCode(string $code): array
    {
        if (!function_exists('curl_init')) {
            throw new RuntimeException('Ekstensi PHP cURL dibutuhkan untuk Google OAuth.');
        }

        // 1. Exchange code -> access_token
        $ch = curl_init('https://oauth2.googleapis.com/token');
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => http_build_query([
                'code' => $code,
                'client_id' => trim(SettingsService::get('google_client_id')),
                'client_secret' => trim(SettingsService::get('google_client_secret')),
                'redirect_uri' => self::googleRedirectUri(),
                'grant_type' => 'authorization_code',
            ]),
            CURLOPT_TIMEOUT => 15,
        ]);
        $rawToken = curl_exec($ch);
        $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        $tokenData = json_decode((string) $rawToken, true);
        if ($httpCode !== 200 || empty($tokenData['access_token'])) {
            throw new RuntimeException('Gagal menukar token Google OAuth. Periksa Client ID, Client Secret, dan Redirect URI.');
        }

        // 2. Fetch userinfo
        $ch2 = curl_init('https://www.googleapis.com/oauth2/v3/userinfo');
        curl_setopt_array($ch2, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => ['Authorization: Bearer ' . $tokenData['access_token']],
            CURLOPT_TIMEOUT => 15,
        ]);
        $rawUser = curl_exec($ch2);
        $httpCode2 = (int) curl_getinfo($ch2, CURLINFO_HTTP_CODE);
        curl_close($ch2);

        $user = json_decode((string) $rawUser, true);
        if ($httpCode2 !== 200 || empty($user['email'])) {
            throw new RuntimeException('Gagal membaca profil akun Google Anda.');
        }

        return [
            'google_id' => (string) ($user['sub'] ?? $user['id'] ?? $user['email']),
            'email' => (string) $user['email'],
            'name' => (string) ($user['name'] ?? explode('@', (string) $user['email'])[0]),
            'avatar_url' => (string) ($user['picture'] ?? ''),
        ];
    }

    public static function sanitizeNext(string $next): string
    {
        $next = trim($next);
        if ($next === '' || !str_starts_with($next, '/') || str_starts_with($next, '//')) {
            return '/checkout';
        }
        return $next;
    }

    public static function customerOrders(array $customer): array
    {
        $pdo = Database::pdo();
        $stmt = $pdo->prepare('SELECT order_code FROM orders WHERE customer_id = ? OR LOWER(customer_email) = LOWER(?) ORDER BY id DESC');
        $stmt->execute([$customer['id'], $customer['email']]);
        $codes = $stmt->fetchAll(\PDO::FETCH_COLUMN);
        $orders = [];
        foreach ($codes as $code) {
            $o = OrderService::findByCode((string) $code);
            if ($o) {
                $orders[] = $o;
            }
        }
        return $orders;
    }

    public static function customerLicenses(array $customer): array
    {
        $pdo = Database::pdo();
        $stmt = $pdo->prepare('SELECT * FROM licenses WHERE customer_id = ? OR LOWER(customer_email) = LOWER(?) ORDER BY id DESC');
        $stmt->execute([$customer['id'], $customer['email']]);
        $rows = $stmt->fetchAll();
        foreach ($rows as &$r) {
            $mods = json_decode((string) ($r['modules_json'] ?? '[]'), true);
            $r['modules'] = is_array($mods) ? $mods : [];
        }
        return $rows;
    }

    private static function linkPreviousOrdersByEmail(array $customer): void
    {
        $pdo = Database::pdo();
        $stmt1 = $pdo->prepare('UPDATE orders SET customer_id = ? WHERE customer_id IS NULL AND LOWER(customer_email) = LOWER(?)');
        $stmt1->execute([$customer['id'], $customer['email']]);

        $stmt2 = $pdo->prepare('UPDATE licenses SET customer_id = ? WHERE customer_id IS NULL AND LOWER(customer_email) = LOWER(?)');
        $stmt2->execute([$customer['id'], $customer['email']]);
    }
}
