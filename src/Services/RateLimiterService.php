<?php

declare(strict_types=1);

namespace OpKit\Services;

use OpKit\Database;
use OpKit\Helpers;

/**
 * Proteksi Anti-Brute-Force berbasis database (SQLite & MySQL) untuk login Admin & Pembeli.
 */
class RateLimiterService
{
    public const MAX_ATTEMPTS = 5;
    public const WINDOW_SECONDS = 900; // 15 menit

    public static function clientIp(): string
    {
        $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0');
        // Jika di belakang proxy lokal/Cloudflare yang sah, gunakan CF-Connecting-IP bila valid
        if (!empty($_SERVER['HTTP_CF_CONNECTING_IP']) && filter_var($_SERVER['HTTP_CF_CONNECTING_IP'], FILTER_VALIDATE_IP)) {
            $ip = (string) $_SERVER['HTTP_CF_CONNECTING_IP'];
        }
        return substr($ip, 0, 64);
    }

    /**
     * Mengembalikan jumlah detik tersisa jika terkunci, atau 0 jika masih diizinkan.
     */
    public static function lockoutRemainingSeconds(string $scope, string $identifier = ''): int
    {
        $pdo = Database::pdo();
        $now = time();
        $cutoff = $now - self::WINDOW_SECONDS;
        $ip = self::clientIp();
        $ident = strtolower(trim($identifier));

        // Bersihkan catatan kadaluarsa
        $del = $pdo->prepare('DELETE FROM login_attempts WHERE attempted_at < ?');
        $del->execute([$cutoff]);

        if ($ident !== '') {
            $stmt = $pdo->prepare('SELECT COUNT(*) AS cnt, MIN(attempted_at) AS oldest FROM login_attempts WHERE scope = ? AND attempted_at >= ? AND (ip_address = ? OR identifier = ?)');
            $stmt->execute([$scope, $cutoff, $ip, $ident]);
        } else {
            $stmt = $pdo->prepare('SELECT COUNT(*) AS cnt, MIN(attempted_at) AS oldest FROM login_attempts WHERE scope = ? AND attempted_at >= ? AND ip_address = ?');
            $stmt->execute([$scope, $cutoff, $ip]);
        }

        $row = $stmt->fetch();
        $count = (int) ($row['cnt'] ?? 0);
        if ($count < self::MAX_ATTEMPTS) {
            return 0;
        }

        $oldest = (int) ($row['oldest'] ?? $now);
        return max(1, ($oldest + self::WINDOW_SECONDS) - $now);
    }

    public static function recordFailure(string $scope, string $identifier = ''): void
    {
        $pdo = Database::pdo();
        $stmt = $pdo->prepare('INSERT INTO login_attempts (scope, ip_address, identifier, attempted_at) VALUES (?, ?, ?, ?)');
        $stmt->execute([$scope, self::clientIp(), strtolower(trim($identifier)) ?: null, time()]);
    }

    public static function clear(string $scope, string $identifier = ''): void
    {
        $pdo = Database::pdo();
        $ip = self::clientIp();
        $ident = strtolower(trim($identifier));
        if ($ident !== '') {
            $stmt = $pdo->prepare('DELETE FROM login_attempts WHERE scope = ? AND (ip_address = ? OR identifier = ?)');
            $stmt->execute([$scope, $ip, $ident]);
        } else {
            $stmt = $pdo->prepare('DELETE FROM login_attempts WHERE scope = ? AND ip_address = ?');
            $stmt->execute([$scope, $ip]);
        }
    }
}
