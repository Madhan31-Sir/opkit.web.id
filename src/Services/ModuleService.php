<?php

declare(strict_types=1);

namespace OpKit\Services;

use OpKit\Database;
use OpKit\Helpers;
use RuntimeException;
use ZipArchive;

class ModuleService
{
    public const CATEGORIES = [
        'free' => 'Paket Gratis (Rp 0)',
        'theme' => 'Tema Premium',
        'addon' => 'Modul Add-on',
        'core' => 'Paket Bundel / Legacy',
    ];

    /**
     * Key produk lawas yang sudah digantikan struktur Paket Gratis + 7 Add-on Modular.
     * Saat syncDefaultCatalog dijalankan, item ini dinonaktifkan (tidak dihapus agar riwayat order tetap aman).
     */
    public const OBSOLETE_KEYS = ['upgrade_pro', 'core', 'raport_rdm', 'tugas'];

    public static function packagesDir(): string
    {
        $dir = __DIR__ . '/../../storage/packages';
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
        return $dir;
    }

    public static function bundledPackagesDir(): string
    {
        return __DIR__ . '/../../storage/bundled-packages';
    }

    /**
     * Hitung berapa item katalog default terbaru yang belum ada di database.
     */
    public static function pendingCatalogCount(): int
    {
        $cfg = Database::config();
        $pdo = Database::pdo();
        $existing = $pdo->query('SELECT module_key FROM modules')->fetchAll(\PDO::FETCH_COLUMN);
        $existingMap = array_flip(array_map('strval', $existing ?: []));
        $missing = 0;
        foreach (($cfg['seed_modules'] ?? []) as $m) {
            if (!isset($existingMap[$m['module_key']])) {
                $missing++;
            }
        }
        return $missing;
    }

    public static function all(bool $onlyActive = false): array
    {
        $pdo = Database::pdo();
        $sql = 'SELECT * FROM modules';
        if ($onlyActive) {
            $sql .= ' WHERE is_active = 1';
        }
        $sql .= " ORDER BY CASE category WHEN 'free' THEN 0 WHEN 'core' THEN 1 WHEN 'theme' THEN 2 ELSE 3 END, sort_order ASC, id ASC";
        $rows = $pdo->query($sql)->fetchAll();
        return array_map([self::class, 'hydrate'], $rows);
    }

    public static function find(int $id): ?array
    {
        $pdo = Database::pdo();
        $stmt = $pdo->prepare('SELECT * FROM modules WHERE id = ? LIMIT 1');
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row ? self::hydrate($row) : null;
    }

    public static function findBySlug(string $slug): ?array
    {
        $pdo = Database::pdo();
        $stmt = $pdo->prepare('SELECT * FROM modules WHERE slug = ? LIMIT 1');
        $stmt->execute([$slug]);
        $row = $stmt->fetch();
        return $row ? self::hydrate($row) : null;
    }

    public static function findFreeEdition(): ?array
    {
        $pdo = Database::pdo();
        $row = $pdo->query("SELECT * FROM modules WHERE category = 'free' AND is_active = 1 ORDER BY sort_order ASC, id ASC LIMIT 1")->fetch();
        return $row ? self::hydrate($row) : null;
    }

    public static function incrementDownload(int $id): void
    {
        $pdo = Database::pdo();
        $stmt = $pdo->prepare('UPDATE modules SET download_count = COALESCE(download_count, 0) + 1 WHERE id = ?');
        $stmt->execute([$id]);
    }

    /**
     * Sinkronisasi katalog default terbaru (Paket Gratis, Tema Premium, & 7 Add-on Modular)
     * ke database existing, sekaligus menonaktifkan key lawas tanpa menghapus riwayat pesanan.
     *
     * @return array{added:int, updated:int, deactivated:int}
     */
    public static function syncDefaultCatalog(): array
    {
        $cfg = Database::config();
        $pdo = Database::pdo();
        $now = date('Y-m-d H:i:s');
        $added = 0;
        $updated = 0;
        $deactivated = 0;

        $check = $pdo->prepare('SELECT id, recommended_zip, zip_filename FROM modules WHERE module_key = ? LIMIT 1');
        $ins = $pdo->prepare("
            INSERT INTO modules (
                module_key, slug, name, short_name, category, badge, icon,
                price, original_price, version, summary, description, features_json,
                changelog, recommended_zip, sort_order, is_active, is_featured, created_at, updated_at
            ) VALUES (
                ?, ?, ?, ?, ?, ?, ?,
                ?, ?, ?, ?, ?, ?,
                ?, ?, ?, ?, ?, ?, ?
            )
        ");

        foreach (($cfg['seed_modules'] ?? []) as $m) {
            $check->execute([$m['module_key']]);
            $existing = $check->fetch();
            if ($existing) {
                // Perbarui metadata Paket Gratis & Modul Akun (fitur baru pilih add-on per akun)
                if (in_array($m['module_key'], ['free_edition', 'akun'], true)) {
                    $u = $pdo->prepare("
                        UPDATE modules
                        SET name = ?, short_name = ?, badge = ?, summary = ?, description = ?,
                            features_json = ?, changelog = ?, recommended_zip = ?, sort_order = ?, is_active = 1, updated_at = ?
                        WHERE id = ?
                    ");
                    $u->execute([
                        $m['name'],
                        $m['short_name'],
                        $m['badge'],
                        $m['summary'],
                        $m['description'],
                        json_encode($m['features'], JSON_UNESCAPED_UNICODE),
                        $m['changelog'],
                        $m['recommended_zip'] ?? null,
                        $m['sort_order'],
                        $now,
                        $existing['id'],
                    ]);
                    $updated++;
                } elseif (!empty($m['recommended_zip'])) {
                    $u = $pdo->prepare("UPDATE modules SET recommended_zip = COALESCE(NULLIF(recommended_zip, ''), ?), sort_order = ?, updated_at = ? WHERE id = ?");
                    $u->execute([$m['recommended_zip'], $m['sort_order'], $now, $existing['id']]);
                }
                continue;
            }
            $ins->execute([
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
                $m['recommended_zip'] ?? null,
                $m['sort_order'],
                $m['is_active'],
                $m['is_featured'],
                $now,
                $now,
            ]);
            $added++;
        }

        // Nonaktifkan item katalog lawas (upgrade_pro, core, raport_rdm, tugas) agar tidak tampil di etalase
        if (!empty(self::OBSOLETE_KEYS)) {
            $ph = implode(',', array_fill(0, count(self::OBSOLETE_KEYS), '?'));
            $stmtDeact = $pdo->prepare("UPDATE modules SET is_active = 0, updated_at = ? WHERE module_key IN ({$ph}) AND is_active = 1");
            $stmtDeact->execute(array_merge([$now], self::OBSOLETE_KEYS));
            $deactivated = $stmtDeact->rowCount();
        }

        // Pastikan pengaturan demo_url & demo_admin_note ikut terisi pada instalasi lama
        $curDemoUrl = trim(SettingsService::get('demo_url', ''));
        $curDemoNote = trim(SettingsService::get('demo_admin_note', ''));
        $demoUpdates = [];
        if ($curDemoUrl === '') {
            $demoUpdates['demo_url'] = (string) ($cfg['store']['demo_url'] ?? 'https://demo.opkit.web.id');
        }
        if ($curDemoNote === '' || str_contains($curDemoNote, 'klik chat WA untuk akses cepat')) {
            $demoUpdates['demo_admin_note'] = (string) ($cfg['store']['demo_admin_note'] ?? '');
        }
        if (!empty($demoUpdates)) {
            SettingsService::setMany($demoUpdates);
        }

        // Salin paket rilis resmi bawaan dari storage/bundled-packages/ ke storage/packages/ bila ada/lebih baru
        $pkgDir = self::packagesDir();
        $bundledDir = self::bundledPackagesDir();
        if (is_dir($bundledDir)) {
            foreach (glob($bundledDir . '/*.zip') ?: [] as $srcZip) {
                $bn = basename($srcZip);
                $dstZip = $pkgDir . '/' . $bn;
                $needsCopy = !is_file($dstZip)
                    || filesize($srcZip) !== filesize($dstZip)
                    || md5_file($srcZip) !== md5_file($dstZip);
                if ($needsCopy) {
                    @copy($srcZip, $dstZip);
                }
            }
        }

        // Otomatis tautkan & perbarui ukuran file ZIP yang tersedia di storage/packages/ sesuai recommended_zip
        $rows = $pdo->query('SELECT id, recommended_zip, zip_filename, zip_size FROM modules WHERE is_active = 1')->fetchAll();
        $updZip = $pdo->prepare('UPDATE modules SET zip_filename = ?, zip_original_name = ?, zip_size = ?, zip_uploaded_at = ?, updated_at = ? WHERE id = ?');
        foreach ($rows as $row) {
            $recZip = basename(trim((string) ($row['recommended_zip'] ?? '')));
            if ($recZip === '') {
                continue;
            }
            $existingFile = trim((string) ($row['zip_filename'] ?? ''));
            $existingExists = $existingFile !== '' && is_file($pkgDir . '/' . basename($existingFile));
            $candidatePath = $pkgDir . '/' . $recZip;
            if (!is_file($candidatePath)) {
                continue;
            }
            $candidateSize = (int) filesize($candidatePath);
            $sameBundledName = $existingFile !== '' && basename($existingFile) === $recZip;
            if (!$existingExists || ($sameBundledName && (int) ($row['zip_size'] ?? 0) !== $candidateSize)) {
                $updZip->execute([$recZip, $recZip, $candidateSize, $now, $now, (int) $row['id']]);
                $updated++;
            }
        }

        return [
            'added' => $added,
            'updated' => $updated,
            'deactivated' => $deactivated,
        ];
    }

    public static function findByKey(string $moduleKey): ?array
    {
        $pdo = Database::pdo();
        $stmt = $pdo->prepare('SELECT * FROM modules WHERE module_key = ? LIMIT 1');
        $stmt->execute([$moduleKey]);
        $row = $stmt->fetch();
        return $row ? self::hydrate($row) : null;
    }

    public static function findByIds(array $ids, bool $onlyActive = true): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids), fn($v) => $v > 0)));
        if (empty($ids)) {
            return [];
        }
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $sql = "SELECT * FROM modules WHERE id IN ({$placeholders})";
        if ($onlyActive) {
            $sql .= ' AND is_active = 1';
        }
        $sql .= " ORDER BY CASE category WHEN 'free' THEN 0 WHEN 'core' THEN 1 WHEN 'theme' THEN 2 ELSE 3 END, sort_order ASC, id ASC";
        $pdo = Database::pdo();
        $stmt = $pdo->prepare($sql);
        $stmt->execute($ids);
        return array_map([self::class, 'hydrate'], $stmt->fetchAll());
    }

    public static function releases(int $moduleId): array
    {
        $pdo = Database::pdo();
        $stmt = $pdo->prepare('SELECT * FROM module_releases WHERE module_id = ? ORDER BY id DESC');
        $stmt->execute([$moduleId]);
        return $stmt->fetchAll();
    }

    public static function create(array $data, ?array $zipFile = null): array
    {
        $pdo = Database::pdo();
        $now = date('Y-m-d H:i:s');

        $name = trim((string) ($data['name'] ?? ''));
        if ($name === '') {
            throw new RuntimeException('Nama produk/modul wajib diisi.');
        }

        $catRaw = (string) ($data['category'] ?? 'addon');
        $category = array_key_exists($catRaw, self::CATEGORIES) ? $catRaw : 'addon';
        $moduleKey = Helpers::moduleKeyify((string) ($data['module_key'] ?? $name));
        $slug = Helpers::slugify((string) ($data['slug'] ?? $name));
        $shortName = trim((string) ($data['short_name'] ?? '')) ?: $name;
        $price = $category === 'free' ? 0 : max(0, (int) preg_replace('/[^0-9]/', '', (string) ($data['price'] ?? '0')));
        $origRaw = preg_replace('/[^0-9]/', '', (string) ($data['original_price'] ?? ''));
        $originalPrice = $origRaw !== '' && (int) $origRaw > $price ? (int) $origRaw : null;
        $version = trim((string) ($data['version'] ?? '1.0.0')) ?: '1.0.0';
        $externalUrl = trim((string) ($data['external_download_url'] ?? ''));
        $recommendedZip = trim((string) ($data['recommended_zip'] ?? ''));
        $features = self::parseFeatures((string) ($data['features_text'] ?? ''));

        $uploadMeta = null;
        if ($zipFile && ($zipFile['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $uploadMeta = self::handleZipUpload($zipFile, $moduleKey, $version);
            if (!empty($uploadMeta['manifest_version']) && empty($data['version_override'])) {
                $version = $uploadMeta['manifest_version'];
            }
        }

        $stmt = $pdo->prepare("
            INSERT INTO modules (
                module_key, slug, name, short_name, category, badge, icon,
                price, original_price, version, summary, description, features_json,
                changelog, zip_filename, zip_original_name, zip_size, zip_uploaded_at,
                external_download_url, recommended_zip,
                sort_order, is_active, is_featured, created_at, updated_at
            ) VALUES (
                ?, ?, ?, ?, ?, ?, ?,
                ?, ?, ?, ?, ?, ?,
                ?, ?, ?, ?, ?,
                ?, ?,
                ?, ?, ?, ?, ?
            )
        ");

        $stmt->execute([
            $moduleKey,
            $slug,
            $name,
            $shortName,
            $category,
            trim((string) ($data['badge'] ?? '')) ?: null,
            trim((string) ($data['icon'] ?? 'puzzle')) ?: 'puzzle',
            $price,
            $originalPrice,
            $version,
            trim((string) ($data['summary'] ?? '')),
            trim((string) ($data['description'] ?? '')),
            json_encode($features, JSON_UNESCAPED_UNICODE),
            trim((string) ($data['changelog'] ?? '')),
            $uploadMeta['filename'] ?? null,
            $uploadMeta['original_name'] ?? null,
            $uploadMeta['size'] ?? null,
            $uploadMeta ? $now : null,
            $externalUrl ?: null,
            $recommendedZip ?: null,
            (int) ($data['sort_order'] ?? 10),
            !empty($data['is_active']) ? 1 : 0,
            !empty($data['is_featured']) ? 1 : 0,
            $now,
            $now,
        ]);

        $id = (int) $pdo->lastInsertId();

        if ($uploadMeta) {
            $rel = $pdo->prepare('INSERT INTO module_releases (module_id, version, zip_filename, zip_original_name, zip_size, changelog, created_at) VALUES (?, ?, ?, ?, ?, ?, ?)');
            $rel->execute([
                $id,
                $version,
                $uploadMeta['filename'],
                $uploadMeta['original_name'],
                $uploadMeta['size'],
                trim((string) ($data['changelog'] ?? '')),
                $now,
            ]);
        }

        if ($category === 'free' || $category === 'core') {
            SettingsService::setMany(['app_latest_version' => $version]);
        }

        return self::find($id) ?? [];
    }

    public static function update(int $id, array $data, ?array $zipFile = null): array
    {
        $existing = self::find($id);
        if (!$existing) {
            throw new RuntimeException('Modul tidak ditemukan.');
        }

        $pdo = Database::pdo();
        $now = date('Y-m-d H:i:s');

        $name = trim((string) ($data['name'] ?? $existing['name']));
        if ($name === '') {
            throw new RuntimeException('Nama produk/modul wajib diisi.');
        }

        $catRaw = (string) ($data['category'] ?? $existing['category']);
        $category = array_key_exists($catRaw, self::CATEGORIES) ? $catRaw : $existing['category'];
        $moduleKey = Helpers::moduleKeyify((string) ($data['module_key'] ?? $existing['module_key']));
        $slug = Helpers::slugify((string) ($data['slug'] ?? $existing['slug']));
        $shortName = trim((string) ($data['short_name'] ?? '')) ?: $name;
        $price = $category === 'free' ? 0 : max(0, (int) preg_replace('/[^0-9]/', '', (string) ($data['price'] ?? $existing['price'])));
        $origRaw = preg_replace('/[^0-9]/', '', (string) ($data['original_price'] ?? ''));
        $originalPrice = $origRaw !== '' && (int) $origRaw > $price ? (int) $origRaw : null;
        $version = trim((string) ($data['version'] ?? $existing['version'])) ?: '1.0.0';
        $externalUrl = trim((string) ($data['external_download_url'] ?? ''));
        $recommendedZip = trim((string) ($data['recommended_zip'] ?? ($existing['recommended_zip'] ?? '')));
        $features = self::parseFeatures((string) ($data['features_text'] ?? ''));

        $zipFilename = $existing['zip_filename'];
        $zipOriginal = $existing['zip_original_name'];
        $zipSize = $existing['zip_size'];
        $zipUploadedAt = $existing['zip_uploaded_at'];

        if ($zipFile && ($zipFile['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $uploadMeta = self::handleZipUpload($zipFile, $moduleKey, $version);
            $zipFilename = $uploadMeta['filename'];
            $zipOriginal = $uploadMeta['original_name'];
            $zipSize = $uploadMeta['size'];
            $zipUploadedAt = $now;

            $rel = $pdo->prepare('INSERT INTO module_releases (module_id, version, zip_filename, zip_original_name, zip_size, changelog, created_at) VALUES (?, ?, ?, ?, ?, ?, ?)');
            $rel->execute([
                $id,
                $version,
                $zipFilename,
                $zipOriginal,
                $zipSize,
                trim((string) ($data['changelog'] ?? '')),
                $now,
            ]);
        }

        $stmt = $pdo->prepare("
            UPDATE modules SET
                module_key = ?, slug = ?, name = ?, short_name = ?, category = ?, badge = ?, icon = ?,
                price = ?, original_price = ?, version = ?, summary = ?, description = ?, features_json = ?,
                changelog = ?, zip_filename = ?, zip_original_name = ?, zip_size = ?, zip_uploaded_at = ?,
                external_download_url = ?, recommended_zip = ?,
                sort_order = ?, is_active = ?, is_featured = ?, updated_at = ?
            WHERE id = ?
        ");

        $stmt->execute([
            $moduleKey,
            $slug,
            $name,
            $shortName,
            $category,
            trim((string) ($data['badge'] ?? '')) ?: null,
            trim((string) ($data['icon'] ?? $existing['icon'])) ?: 'puzzle',
            $price,
            $originalPrice,
            $version,
            trim((string) ($data['summary'] ?? '')),
            trim((string) ($data['description'] ?? '')),
            json_encode($features, JSON_UNESCAPED_UNICODE),
            trim((string) ($data['changelog'] ?? '')),
            $zipFilename,
            $zipOriginal,
            $zipSize,
            $zipUploadedAt,
            $externalUrl ?: null,
            $recommendedZip ?: null,
            (int) ($data['sort_order'] ?? $existing['sort_order']),
            !empty($data['is_active']) ? 1 : 0,
            !empty($data['is_featured']) ? 1 : 0,
            $now,
            $id,
        ]);

        if ($category === 'free' || $category === 'core') {
            SettingsService::setMany(['app_latest_version' => $version]);
        }

        return self::find($id) ?? [];
    }

    public static function toggleActive(int $id): void
    {
        $pdo = Database::pdo();
        $stmt = $pdo->prepare('UPDATE modules SET is_active = CASE WHEN is_active = 1 THEN 0 ELSE 1 END, updated_at = ? WHERE id = ?');
        $stmt->execute([date('Y-m-d H:i:s'), $id]);
    }

    public static function delete(int $id): void
    {
        $existing = self::find($id);
        if (!$existing) {
            return;
        }
        if ($existing['category'] === 'free') {
            throw new RuntimeException('Paket Gratis utama tidak dapat dihapus. Anda dapat mengedit detail atau memperbarui file ZIP-nya.');
        }

        $pdo = Database::pdo();
        $stmt = $pdo->prepare('DELETE FROM modules WHERE id = ?');
        $stmt->execute([$id]);
    }

    public static function zipPath(array $module): ?string
    {
        if (empty($module['zip_filename'])) {
            return null;
        }
        $path = self::packagesDir() . '/' . basename((string) $module['zip_filename']);
        return is_file($path) ? $path : null;
    }

    private static function handleZipUpload(array $file, string $moduleKey, string $version): array
    {
        $error = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);
        if ($error !== UPLOAD_ERR_OK) {
            throw new RuntimeException('Upload file ZIP gagal (kode error: ' . $error . ').');
        }

        $originalName = basename((string) ($file['name'] ?? 'module.zip'));
        $ext = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
        if (!in_array($ext, ['zip', 'exe'], true)) {
            throw new RuntimeException('File paket harus berformat .zip (atau .exe untuk installer Windows).');
        }

        $tmpPath = (string) ($file['tmp_name'] ?? '');
        if ($tmpPath === '' || !is_file($tmpPath)) {
            throw new RuntimeException('File sementara tidak ditemukan.');
        }

        $manifestVersion = null;
        $manifestModule = null;
        if ($ext === 'zip' && class_exists(ZipArchive::class)) {
            $zip = new ZipArchive();
            if ($zip->open($tmpPath) !== true) {
                throw new RuntimeException('File ZIP tidak valid atau rusak.');
            }
            foreach (['module.json', 'update.json'] as $manifestName) {
                $idx = $zip->locateName($manifestName);
                if ($idx !== false) {
                    $json = json_decode((string) $zip->getFromIndex($idx), true);
                    if (is_array($json)) {
                        if (!empty($json['version'])) {
                            $manifestVersion = (string) $json['version'];
                        }
                        if (!empty($json['module']) || !empty($json['key'])) {
                            $manifestModule = (string) ($json['module'] ?? $json['key']);
                        }
                    }
                }
            }
            $zip->close();
        }

        $safeKey = preg_replace('/[^a-z0-9_\-]/i', '_', $moduleKey);
        $safeVer = preg_replace('/[^a-z0-9_\-\.]/i', '_', $version);
        $storedName = sprintf('%s_v%s_%s.%s', $safeKey, $safeVer, bin2hex(random_bytes(4)), $ext);
        $destPath = self::packagesDir() . '/' . $storedName;

        if (!move_uploaded_file($tmpPath, $destPath)) {
            if (!@copy($tmpPath, $destPath)) {
                throw new RuntimeException('Gagal menyimpan file ZIP ke direktori storage/packages.');
            }
        }

        return [
            'filename' => $storedName,
            'original_name' => $originalName,
            'size' => (int) filesize($destPath),
            'manifest_version' => $manifestVersion,
            'manifest_module' => $manifestModule,
        ];
    }

    private static function parseFeatures(string $text): array
    {
        $lines = preg_split('/\r\n|\r|\n/', $text) ?: [];
        $clean = [];
        foreach ($lines as $line) {
            $line = trim(ltrim($line, "-•* \t"));
            if ($line !== '') {
                $clean[] = $line;
            }
        }
        return $clean;
    }

    private static function hydrate(array $row): array
    {
        $features = json_decode((string) ($row['features_json'] ?? '[]'), true);
        $row['features'] = is_array($features) ? $features : [];
        $row['id'] = (int) $row['id'];
        $row['price'] = (int) $row['price'];
        $row['original_price'] = $row['original_price'] !== null ? (int) $row['original_price'] : null;
        $row['zip_size'] = $row['zip_size'] !== null ? (int) $row['zip_size'] : null;
        $row['sort_order'] = (int) $row['sort_order'];
        $row['is_active'] = (int) $row['is_active'];
        $row['is_featured'] = (int) $row['is_featured'];
        $row['download_count'] = (int) ($row['download_count'] ?? 0);
        $row['external_download_url'] = trim((string) ($row['external_download_url'] ?? ''));
        $row['recommended_zip'] = trim((string) ($row['recommended_zip'] ?? ''));
        $row['has_zip'] = self::zipPath($row) !== null;
        $row['is_downloadable'] = $row['has_zip'] || ($row['external_download_url'] !== '');
        return $row;
    }
}
