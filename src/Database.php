<?php

declare(strict_types=1);

namespace OpKit;

use PDO;
use PDOException;
use ZipArchive;

class Database
{
    private static ?PDO $pdo = null;
    private static array $config = [];

    public static function config(): array
    {
        if (empty(self::$config)) {
            self::$config = require __DIR__ . '/../config/defaults.php';
        }
        return self::$config;
    }

    public static function pdo(): PDO
    {
        if (self::$pdo !== null) {
            return self::$pdo;
        }

        $cfg = self::config()['database'];
        $driver = $cfg['driver'] ?? 'sqlite';

        try {
            if ($driver === 'mysql') {
                $m = $cfg['mysql'];
                $dsn = sprintf(
                    'mysql:host=%s;port=%s;dbname=%s;charset=%s',
                    $m['host'],
                    $m['port'],
                    $m['database'],
                    $m['charset'] ?? 'utf8mb4'
                );
                self::$pdo = new PDO($dsn, $m['username'], $m['password'], [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false,
                ]);
            } else {
                $dbPath = $cfg['sqlite_path'];
                $dir = dirname($dbPath);
                if (!is_dir($dir)) {
                    mkdir($dir, 0755, true);
                }
                self::$pdo = new PDO('sqlite:' . $dbPath, null, null, [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                ]);
                self::$pdo->exec('PRAGMA foreign_keys = ON;');
                self::$pdo->exec('PRAGMA journal_mode = WAL;');
            }
        } catch (PDOException $e) {
            http_response_code(500);
            exit('Database connection failed: ' . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8'));
        }

        self::migrate($driver);
        self::seed();

        return self::$pdo;
    }

    public static function driver(): string
    {
        return self::config()['database']['driver'] ?? 'sqlite';
    }

    private static function migrate(string $driver): void
    {
        $pdo = self::$pdo;
        $autoInc = $driver === 'mysql' ? 'INT AUTO_INCREMENT PRIMARY KEY' : 'INTEGER PRIMARY KEY AUTOINCREMENT';
        $textType = $driver === 'mysql' ? 'LONGTEXT' : 'TEXT';

        $pdo->exec("
            CREATE TABLE IF NOT EXISTS admins (
                id {$autoInc},
                name VARCHAR(120) NOT NULL,
                email VARCHAR(160) NOT NULL UNIQUE,
                password_hash VARCHAR(255) NOT NULL,
                created_at VARCHAR(32) NOT NULL,
                updated_at VARCHAR(32) NOT NULL
            )
        ");

        $pdo->exec("
            CREATE TABLE IF NOT EXISTS settings (
                setting_key VARCHAR(120) PRIMARY KEY,
                setting_value {$textType} NULL,
                updated_at VARCHAR(32) NOT NULL
            )
        ");

        $pdo->exec("
            CREATE TABLE IF NOT EXISTS modules (
                id {$autoInc},
                module_key VARCHAR(80) NOT NULL UNIQUE,
                slug VARCHAR(120) NOT NULL UNIQUE,
                name VARCHAR(180) NOT NULL,
                short_name VARCHAR(100) NOT NULL,
                category VARCHAR(30) NOT NULL DEFAULT 'addon',
                badge VARCHAR(80) NULL,
                icon VARCHAR(50) NOT NULL DEFAULT 'puzzle',
                price INT NOT NULL DEFAULT 0,
                original_price INT NULL,
                version VARCHAR(40) NOT NULL DEFAULT '1.0.0',
                summary TEXT NOT NULL,
                description {$textType} NULL,
                features_json {$textType} NULL,
                changelog {$textType} NULL,
                zip_filename VARCHAR(255) NULL,
                zip_original_name VARCHAR(255) NULL,
                zip_size BIGINT NULL,
                zip_uploaded_at VARCHAR(32) NULL,
                sort_order INT NOT NULL DEFAULT 10,
                is_active TINYINT NOT NULL DEFAULT 1,
                is_featured TINYINT NOT NULL DEFAULT 0,
                created_at VARCHAR(32) NOT NULL,
                updated_at VARCHAR(32) NOT NULL
            )
        ");

        $pdo->exec("
            CREATE TABLE IF NOT EXISTS module_releases (
                id {$autoInc},
                module_id INT NOT NULL,
                version VARCHAR(40) NOT NULL,
                zip_filename VARCHAR(255) NOT NULL,
                zip_original_name VARCHAR(255) NOT NULL,
                zip_size BIGINT NOT NULL DEFAULT 0,
                changelog TEXT NULL,
                created_at VARCHAR(32) NOT NULL,
                FOREIGN KEY (module_id) REFERENCES modules(id) ON DELETE CASCADE
            )
        ");

        $pdo->exec("
            CREATE TABLE IF NOT EXISTS orders (
                id {$autoInc},
                order_code VARCHAR(50) NOT NULL UNIQUE,
                customer_name VARCHAR(150) NOT NULL,
                school_name VARCHAR(180) NOT NULL,
                customer_email VARCHAR(160) NOT NULL,
                customer_whatsapp VARCHAR(40) NOT NULL,
                target_domain VARCHAR(180) NULL,
                existing_license_key VARCHAR(80) NULL,
                notes TEXT NULL,
                payment_method VARCHAR(30) NOT NULL,
                payment_provider VARCHAR(30) NOT NULL,
                payment_reference VARCHAR(120) NULL,
                payment_payload {$textType} NULL,
                subtotal INT NOT NULL DEFAULT 0,
                total_amount INT NOT NULL DEFAULT 0,
                status VARCHAR(30) NOT NULL DEFAULT 'PENDING',
                license_key VARCHAR(80) NULL,
                paid_at VARCHAR(32) NULL,
                expires_at VARCHAR(32) NULL,
                created_at VARCHAR(32) NOT NULL,
                updated_at VARCHAR(32) NOT NULL
            )
        ");

        $pdo->exec("
            CREATE TABLE IF NOT EXISTS order_items (
                id {$autoInc},
                order_id INT NOT NULL,
                module_id INT NULL,
                module_key VARCHAR(80) NOT NULL,
                module_name VARCHAR(180) NOT NULL,
                category VARCHAR(30) NOT NULL,
                version VARCHAR(40) NOT NULL DEFAULT '1.0.0',
                price INT NOT NULL DEFAULT 0,
                FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE
            )
        ");

        $pdo->exec("
            CREATE TABLE IF NOT EXISTS licenses (
                id {$autoInc},
                license_key VARCHAR(80) NOT NULL UNIQUE,
                school_name VARCHAR(180) NOT NULL,
                customer_name VARCHAR(150) NOT NULL,
                customer_email VARCHAR(160) NOT NULL,
                customer_whatsapp VARCHAR(40) NOT NULL,
                domain VARCHAR(180) NULL,
                modules_json {$textType} NOT NULL,
                status VARCHAR(20) NOT NULL DEFAULT 'ACTIVE',
                last_checked_at VARCHAR(32) NULL,
                created_at VARCHAR(32) NOT NULL,
                updated_at VARCHAR(32) NOT NULL
            )
        ");

        $pdo->exec("
            CREATE TABLE IF NOT EXISTS webhook_logs (
                id {$autoInc},
                provider VARCHAR(40) NOT NULL,
                order_code VARCHAR(60) NULL,
                status_code INT NOT NULL DEFAULT 200,
                payload {$textType} NULL,
                notes TEXT NULL,
                created_at VARCHAR(32) NOT NULL
            )
        ");

        $pdo->exec("
            CREATE TABLE IF NOT EXISTS customers (
                id {$autoInc},
                name VARCHAR(150) NOT NULL,
                email VARCHAR(160) NOT NULL UNIQUE,
                password_hash VARCHAR(255) NULL,
                google_id VARCHAR(120) NULL,
                avatar_url VARCHAR(500) NULL,
                school_name VARCHAR(180) NULL,
                whatsapp VARCHAR(40) NULL,
                target_domain VARCHAR(180) NULL,
                created_at VARCHAR(32) NOT NULL,
                updated_at VARCHAR(32) NOT NULL
            )
        ");

        $pdo->exec("
            CREATE TABLE IF NOT EXISTS login_attempts (
                id {$autoInc},
                scope VARCHAR(30) NOT NULL,
                ip_address VARCHAR(64) NOT NULL,
                identifier VARCHAR(160) NULL,
                attempted_at INT NOT NULL
            )
        ");

        self::ensureColumn($pdo, $driver, 'orders', 'customer_id', 'INT NULL');
        self::ensureColumn($pdo, $driver, 'licenses', 'customer_id', 'INT NULL');
        self::ensureColumn($pdo, $driver, 'modules', 'external_download_url', 'VARCHAR(500) NULL');
        self::ensureColumn($pdo, $driver, 'modules', 'recommended_zip', 'VARCHAR(160) NULL');
        self::ensureColumn($pdo, $driver, 'modules', 'download_count', 'INT NOT NULL DEFAULT 0');
    }

    private static function ensureColumn(PDO $pdo, string $driver, string $table, string $column, string $definition): void
    {
        if ($driver === 'mysql') {
            $stmt = $pdo->prepare("SHOW COLUMNS FROM `{$table}` LIKE ?");
            $stmt->execute([$column]);
            if (!$stmt->fetch()) {
                $pdo->exec("ALTER TABLE `{$table}` ADD COLUMN `{$column}` {$definition}");
            }
        } else {
            $cols = $pdo->query("PRAGMA table_info({$table})")->fetchAll();
            foreach ($cols as $col) {
                if (($col['name'] ?? '') === $column) {
                    return;
                }
            }
            $pdo->exec("ALTER TABLE {$table} ADD COLUMN {$column} {$definition}");
        }
    }

    private static function seed(): void
    {
        $pdo = self::$pdo;
        $cfg = self::config();
        $now = date('Y-m-d H:i:s');

        // Seed default admin if none exists
        $adminCount = (int) $pdo->query('SELECT COUNT(*) FROM admins')->fetchColumn();
        if ($adminCount === 0) {
            $stmt = $pdo->prepare('INSERT INTO admins (name, email, password_hash, created_at, updated_at) VALUES (?, ?, ?, ?, ?)');
            $stmt->execute([
                $cfg['admin']['name'],
                $cfg['admin']['email'],
                password_hash($cfg['admin']['default_password'], PASSWORD_DEFAULT),
                $now,
                $now,
            ]);
        }

        // Seed default settings if empty
        $settingCount = (int) $pdo->query('SELECT COUNT(*) FROM settings')->fetchColumn();
        if ($settingCount === 0) {
            $defaults = [
                'brand_name' => $cfg['store']['brand_name'],
                'brand_domain' => $cfg['store']['brand_domain'],
                'product_name' => $cfg['store']['product_name'],
                'whatsapp_number' => $cfg['store']['whatsapp_number'],
                'whatsapp_display' => $cfg['store']['whatsapp_display'],
                'whatsapp_default_message' => $cfg['store']['whatsapp_default_message'],
                'support_email' => $cfg['store']['support_email'],
                'demo_url' => $cfg['store']['demo_url'],
                'demo_admin_note' => $cfg['store']['demo_admin_note'],
                'app_latest_version' => $cfg['store']['app_latest_version'],
                'footer_note' => $cfg['store']['footer_note'],
                'payment_provider' => $cfg['payment']['provider'],
                'payment_sandbox' => $cfg['payment']['sandbox'] ? '1' : '0',
                'payment_expiry_hours' => (string) $cfg['payment']['expiry_hours'],
                'midtrans_server_key' => $cfg['payment']['midtrans']['server_key'],
                'midtrans_signature_key' => $cfg['payment']['midtrans']['signature_key'] ?? '',
                'midtrans_client_key' => $cfg['payment']['midtrans']['client_key'],
                'midtrans_merchant_id' => $cfg['payment']['midtrans']['merchant_id'],
                'tripay_api_key' => $cfg['payment']['tripay']['api_key'],
                'tripay_private_key' => $cfg['payment']['tripay']['private_key'],
                'tripay_merchant_code' => $cfg['payment']['tripay']['merchant_code'],
                'tripay_qris_channel' => $cfg['payment']['tripay']['qris_channel'] ?? 'QRIS2',
                'doku_client_id' => $cfg['payment']['doku']['client_id'] ?? '',
                'doku_secret_key' => $cfg['payment']['doku']['secret_key'] ?? '',
                'app_secret' => bin2hex(random_bytes(32)),
                'google_client_id' => $cfg['oauth']['google_client_id'] ?? '',
                'google_client_secret' => $cfg['oauth']['google_client_secret'] ?? '',
            ];
            $stmt = $pdo->prepare('INSERT INTO settings (setting_key, setting_value, updated_at) VALUES (?, ?, ?)');
            foreach ($defaults as $k => $v) {
                $stmt->execute([$k, $v, $now]);
            }
        }

        // Seed default modules if empty
        $moduleCount = (int) $pdo->query('SELECT COUNT(*) FROM modules')->fetchColumn();
        if ($moduleCount === 0) {
            $packagesDir = __DIR__ . '/../storage/packages';
            $bundledDir = __DIR__ . '/../storage/bundled-packages';
            if (!is_dir($packagesDir)) {
                mkdir($packagesDir, 0755, true);
            }
            if (is_dir($bundledDir)) {
                foreach (glob($bundledDir . '/*.zip') ?: [] as $srcZip) {
                    $dstZip = $packagesDir . '/' . basename($srcZip);
                    if (!is_file($dstZip)) {
                        @copy($srcZip, $dstZip);
                    }
                }
            }

            $stmt = $pdo->prepare("
                INSERT INTO modules (
                    module_key, slug, name, short_name, category, badge, icon,
                    price, original_price, version, summary, description, features_json,
                    changelog, zip_filename, zip_original_name, zip_size, zip_uploaded_at,
                    recommended_zip, sort_order, is_active, is_featured, created_at, updated_at
                ) VALUES (
                    ?, ?, ?, ?, ?, ?, ?,
                    ?, ?, ?, ?, ?, ?,
                    ?, ?, ?, ?, ?,
                    ?, ?, ?, ?, ?, ?
                )
            ");

            foreach ($cfg['seed_modules'] as $m) {
                $recZip = basename(trim((string) ($m['recommended_zip'] ?? '')));
                $hasBundledZip = $recZip !== '' && is_file($packagesDir . '/' . $recZip);
                $stmt->execute([
                    $m['module_key'],
                    $m['slug'],
                    $m['name'],
                    $m['short_name'],
                    $m['category'],
                    $m['badge'],
                    $m['icon'],
                    $m['price'],
                    $m['original_price'],
                    $m['version'],
                    $m['summary'],
                    $m['description'],
                    json_encode($m['features'], JSON_UNESCAPED_UNICODE),
                    $m['changelog'],
                    $hasBundledZip ? $recZip : null,
                    $hasBundledZip ? $recZip : null,
                    $hasBundledZip ? (int) filesize($packagesDir . '/' . $recZip) : null,
                    $hasBundledZip ? $now : null,
                    $m['recommended_zip'] ?? null,
                    $m['sort_order'],
                    $m['is_active'],
                    $m['is_featured'],
                    $now,
                    $now,
                ]);
            }
        }
    }

    /**
     * Membuat paket ZIP starter yang valid (berisi module.json / update.json & panduan)
     * sehingga alur unduh & integrasi SekolahSite dapat langsung diuji.
     * Pemilik website tinggal mengunggah file .zip rilis asli melalui /admin/modules.
     */
    private static function createStarterZip(string $packagesDir, array $module): array
    {
        if (!class_exists(ZipArchive::class)) {
            return ['filename' => null, 'original_name' => null, 'size' => null];
        }

        $safeKey = preg_replace('/[^a-z0-9_\-]/i', '_', $module['module_key']);
        $originalName = sprintf('opkit-%s-v%s.zip', $safeKey, $module['version']);
        $storedName = sprintf('starter_%s_v%s.zip', $safeKey, str_replace('.', '_', $module['version']));
        $fullPath = $packagesDir . '/' . $storedName;

        $zip = new ZipArchive();
        if ($zip->open($fullPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            return ['filename' => null, 'original_name' => null, 'size' => null];
        }

        $manifestName = $module['category'] === 'core' ? 'update.json' : 'module.json';
        $manifest = [
            'name' => $module['name'],
            'module' => $module['module_key'],
            'key' => $module['module_key'],
            'category' => $module['category'],
            'version' => $module['version'],
            'publisher' => 'Operator Kit (opkit.web.id)',
            'generated_at' => date('c'),
            'note' => 'Starter package placeholder. Unggah file ZIP produksi Anda di /admin/modules.',
        ];
        $zip->addFromString($manifestName, json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

        $readme = "Operator Kit (opkit.web.id)\n"
            . "=========================================\n"
            . "Paket   : {$module['name']}\n"
            . "Key     : {$module['module_key']}\n"
            . "Versi   : v{$module['version']}\n"
            . "Kategori: {$module['category']}\n\n"
            . "Catatan:\n"
            . "File ini adalah paket starter bawaan untuk uji coba alur pembelian & download.\n"
            . "Silakan ganti dengan file .zip aplikasi/modul produksi Anda melalui menu:\n"
            . "Admin Panel -> Modul & Paket -> Edit Modul -> Upload File .zip.\n";
        $zip->addFromString('README-OPKIT.txt', $readme);
        $zip->close();

        return [
            'filename' => $storedName,
            'original_name' => $originalName,
            'size' => is_file($fullPath) ? (int) filesize($fullPath) : 0,
        ];
    }
}
