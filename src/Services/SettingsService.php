<?php

declare(strict_types=1);

namespace OpKit\Services;

use OpKit\Database;

class SettingsService
{
    private static ?array $cache = null;

    public static function all(): array
    {
        if (self::$cache !== null) {
            return self::$cache;
        }

        $pdo = Database::pdo();
        $rows = $pdo->query('SELECT setting_key, setting_value FROM settings')->fetchAll();
        $map = [];
        foreach ($rows as $row) {
            $map[$row['setting_key']] = (string) ($row['setting_value'] ?? '');
        }
        self::$cache = $map;
        return $map;
    }

    public static function get(string $key, string $default = ''): string
    {
        $all = self::all();
        return array_key_exists($key, $all) ? $all[$key] : $default;
    }

    public static function setMany(array $pairs): void
    {
        $pdo = Database::pdo();
        $now = date('Y-m-d H:i:s');
        $driver = Database::driver();

        if ($driver === 'mysql') {
            $stmt = $pdo->prepare('INSERT INTO settings (setting_key, setting_value, updated_at) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value), updated_at = VALUES(updated_at)');
        } else {
            $stmt = $pdo->prepare('INSERT INTO settings (setting_key, setting_value, updated_at) VALUES (?, ?, ?) ON CONFLICT(setting_key) DO UPDATE SET setting_value = excluded.setting_value, updated_at = excluded.updated_at');
        }

        foreach ($pairs as $k => $v) {
            $stmt->execute([(string) $k, (string) $v, $now]);
        }

        self::$cache = null;
    }
}
