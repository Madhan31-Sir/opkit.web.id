<?php

use OpKit\Helpers;

$isEdit = !empty($module);
$actionUrl = $isEdit ? '/admin/modules/' . (int) $module['id'] . '/update' : '/admin/modules';
$featuresText = $isEdit ? implode("\n", $module['features'] ?? []) : '';
$icons = [
    'puzzle' => 'Puzzle (Default Add-on)',
    'users' => 'Siswa / Guru & Tendik',
    'mail' => 'Surat / Persuratan',
    'id-card' => 'Kartu Identitas / ID Card',
    'camera' => 'Studio Pas Foto AI',
    'book' => 'Buku Induk Siswa',
    'calendar' => 'Kalender / Roster',
    'user-cog' => 'Akun Multi-Role WKM',
    'user-plus' => 'PPDB / Pendaftaran Siswa',
    'laptop' => 'Ujian Online (CBT)',
    'book-open' => 'Perpustakaan Digital',
    'package' => 'Sarana & Prasarana',
    'clipboard-check' => 'Supervisi Akademik Guru',
    'sliders' => 'Customize Navbar Publik',
    'palette' => 'Tema Pastel / Ceria',
    'layers' => 'Bundel Tema Premium',
    'award' => 'Tema Klasik / Prestasi',
    'globe' => 'Tema Bento / Web',
    'sparkles' => 'Tema Futuristik / Gratis',
    'building' => 'Gedung Sekolah',
    'file-text' => 'Dokumen',
    'shield' => 'Keamanan / Lisensi',
];
?>

<div class="admin-panel-card">
    <div class="admin-card-head">
        <div>
            <h2><?= $isEdit ? 'Edit Modul & Upload Paket .zip' : 'Tambah Modul Baru ke Katalog' ?></h2>
            <p>Unggah file <code>.zip</code> modul yang kompatibel dengan menu <em>Lisensi &amp; Update</em> di SekolahSite. Jika di dalam ZIP terdapat <code>module.json</code> atau <code>update.json</code>, sistem akan mendeteksinya otomatis.</p>
        </div>
        <a href="/admin/modules" class="btn btn-outline btn-sm">&larr; Kembali</a>
    </div>

    <form method="POST" action="<?= Helpers::e($actionUrl) ?>" enctype="multipart/form-data">
        <input type="hidden" name="_csrf" value="<?= Helpers::e(Helpers::csrfToken()) ?>">

        <div class="form-grid-2">
            <div class="form-group">
                <label for="name">Nama Lengkap Produk / Modul <span class="req">*</span></label>
                <input type="text" id="name" name="name" required placeholder="Contoh: Modul Perpustakaan & Peminjaman Buku" value="<?= Helpers::e((string) ($module['name'] ?? '')) ?>">
            </div>

            <div class="form-group">
                <label for="short_name">Nama Singkat (Kalkulator &amp; Invoice) <span class="req">*</span></label>
                <input type="text" id="short_name" name="short_name" required placeholder="Contoh: Perpustakaan Digital" value="<?= Helpers::e((string) ($module['short_name'] ?? '')) ?>">
            </div>

            <div class="form-group">
                <label for="module_key">Module Key (Sesuai config/modules.php SekolahSite) <span class="req">*</span></label>
                <input type="text" id="module_key" name="module_key" required placeholder="Contoh: perpustakaan, ppdb, persuratan" value="<?= Helpers::e((string) ($module['module_key'] ?? '')) ?>">
                <small class="field-help">Huruf kecil &amp; underscore. Contoh resmi SekolahSite: <code>siswa_guru</code>, <code>persuratan</code>, <code>kartu_identitas</code>, <code>studio_foto</code>, <code>buku_induk</code>, <code>roster</code>, <code>akun</code>, <code>ppdb</code>, <code>cbt</code>, <code>perpustakaan</code>, <code>sarpras</code>, <code>supervisi_guru</code>, <code>custom_navbar</code>, <code>tema_madani</code>, <code>tema_ceria</code>, <code>tema_premium</code>.</small>
            </div>

            <div class="form-group">
                <label for="category">Kategori Produk</label>
                <select id="category" name="category">
                    <option value="free" <?= (($module['category'] ?? '') === 'free') ? 'selected' : '' ?>>Paket Gratis (Rp 0 — Unduh Langsung)</option>
                    <option value="theme" <?= (($module['category'] ?? '') === 'theme') ? 'selected' : '' ?>>Tema Premium (Bundel / Satuan)</option>
                    <option value="addon" <?= (($module['category'] ?? 'addon') === 'addon') ? 'selected' : '' ?>>Modul Add-on (Modular)</option>
                    <option value="core" <?= (($module['category'] ?? '') === 'core') ? 'selected' : '' ?>>Paket Bundel / Legacy</option>
                </select>
            </div>

            <div class="form-group">
                <label for="price">Harga Jual (Rp) <span class="req">*</span></label>
                <input type="number" id="price" name="price" required min="0" step="1000" value="<?= (int) ($module['price'] ?? 200000) ?>">
            </div>

            <div class="form-group">
                <label for="original_price">Harga Coret / Sebelum Diskon (Opsional)</label>
                <input type="number" id="original_price" name="original_price" min="0" step="1000" value="<?= $module && $module['original_price'] ? (int) $module['original_price'] : '' ?>">
            </div>

            <div class="form-group">
                <label for="version">Versi Rilis</label>
                <input type="text" id="version" name="version" required placeholder="1.0.0" value="<?= Helpers::e((string) ($module['version'] ?? '1.0.0')) ?>">
            </div>

            <div class="form-group">
                <label for="badge">Label Badge (Opsional)</label>
                <input type="text" id="badge" name="badge" placeholder="Contoh: Baru, Paling Populer, Khusus Madrasah" value="<?= Helpers::e((string) ($module['badge'] ?? '')) ?>">
            </div>

            <div class="form-group">
                <label for="icon">Ikon Kartu</label>
                <select id="icon" name="icon">
                    <?php foreach ($icons as $k => $lbl): ?>
                        <option value="<?= Helpers::e($k) ?>" <?= (($module['icon'] ?? 'puzzle') === $k) ? 'selected' : '' ?>><?= Helpers::e($lbl) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label for="sort_order">Urutan Tampil</label>
                <input type="number" id="sort_order" name="sort_order" value="<?= (int) ($module['sort_order'] ?? 10) ?>">
            </div>
        </div>

        <div class="form-group">
            <label for="summary">Ringkasan Singkat (Tampil di Kartu Katalog &amp; Kalkulator) <span class="req">*</span></label>
            <textarea id="summary" name="summary" rows="2" required placeholder="Jelaskan manfaat utama modul dalam 1-2 kalimat singkat..."><?= Helpers::e((string) ($module['summary'] ?? '')) ?></textarea>
        </div>

        <div class="form-group">
            <label for="description">Deskripsi Lengkap</label>
            <textarea id="description" name="description" rows="3" placeholder="Penjelasan detail modul..."><?= Helpers::e((string) ($module['description'] ?? '')) ?></textarea>
        </div>

        <div class="form-group">
            <label for="features_text">Daftar Fitur (1 baris = 1 poin centang)</label>
            <textarea id="features_text" name="features_text" rows="5" placeholder="Import/Export Excel&#10;Cetak PDF otomatis&#10;Kompatibel cPanel PHP 8.2+"><?= Helpers::e($featuresText) ?></textarea>
        </div>

        <div class="upload-zone-card">
            <h3>Upload File Paket Modul (.zip) atau Link Unduh Eksternal</h3>
            <p>
                File yang cocok dari <code>C:\SekolahSite\dist</code>:
                <strong><code><?= Helpers::e((string) ($module['recommended_zip'] ?? 'nama-modul.zip')) ?></code></strong>.
                Unggah langsung ke server di bawah ini, atau isi <strong>Link Unduh Eksternal</strong> (opsional, cocok untuk file 53 MB seperti <code>paket-gratis-v1.0.0.zip</code> / <code>paket-dasar-v1.0.0.zip</code>).
            </p>
            <?php if ($isEdit && $module['has_zip']): ?>
                <div class="current-zip-info">
                    File aktif saat ini: <strong><?= Helpers::e((string) $module['zip_original_name']) ?></strong>
                    (<?= Helpers::formatBytes($module['zip_size']) ?> &bull; Diunggah: <?= Helpers::e((string) $module['zip_uploaded_at']) ?>)
                    &mdash; <a href="/admin/modules/<?= (int) $module['id'] ?>/download">Unduh File Saat Ini</a>
                </div>
            <?php endif; ?>
            <div class="form-grid-2" style="margin-top:12px;">
                <div class="form-group">
                    <label for="zip_file">Upload File .zip / .exe ke Server (Kosongkan jika tidak mengganti)</label>
                    <input type="file" id="zip_file" name="zip_file" accept=".zip,.exe,application/zip,application/octet-stream">
                </div>
                <div class="form-group">
                    <label for="recommended_zip">Nama File Rilis Acuan (Opsional)</label>
                    <input type="text" id="recommended_zip" name="recommended_zip" placeholder="Misal: upgrade-pro-dasar.zip" value="<?= Helpers::e((string) ($module['recommended_zip'] ?? '')) ?>">
                </div>
            </div>
            <div class="form-group">
                <label for="external_download_url">Link Unduh Eksternal (Opsional — Google Drive / Cloudflare R2 / GitHub Release)</label>
                <input type="url" id="external_download_url" name="external_download_url" placeholder="https://..." value="<?= Helpers::e((string) ($module['external_download_url'] ?? '')) ?>">
                <small class="field-help">Dipakai otomatis jika file .zip tidak diunggah langsung ke server hosting.</small>
            </div>
            <div class="form-group" style="margin-bottom:0;">
                <label for="changelog">Catatan Versi / Changelog</label>
                <textarea id="changelog" name="changelog" rows="2" placeholder="v1.0.0 - Rilis perdana."><?= Helpers::e((string) ($module['changelog'] ?? '')) ?></textarea>
            </div>
        </div>

        <div class="checkbox-row">
            <label><input type="checkbox" name="is_active" value="1" <?= (!$isEdit || $module['is_active']) ? 'checked' : '' ?>> Tampilkan modul ini di halaman publik &amp; checkout</label>
            <label><input type="checkbox" name="is_featured" value="1" <?= ($isEdit && $module['is_featured']) ? 'checked' : '' ?>> Tandai sebagai unggulan</label>
        </div>

        <div style="margin-top:20px; display:flex; gap:10px;">
            <button type="submit" class="btn btn-primary"><?= $isEdit ? 'Simpan Perubahan Modul' : 'Simpan & Publikasikan Modul' ?></button>
            <a href="/admin/modules" class="btn btn-outline">Batal</a>
        </div>
    </form>
</div>

<?php if ($isEdit && !empty($releases)): ?>
    <div class="admin-panel-card" style="margin-top:20px;">
        <h3>Riwayat Upload Versi .zip</h3>
        <div class="table-wrap" style="margin-top:12px;">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Versi</th>
                        <th>Nama File</th>
                        <th>Ukuran</th>
                        <th>Tanggal Upload</th>
                        <th>Changelog</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($releases as $rel): ?>
                        <tr>
                            <td><span class="badge badge-ver">v<?= Helpers::e($rel['version']) ?></span></td>
                            <td><code><?= Helpers::e($rel['zip_original_name']) ?></code></td>
                            <td><?= Helpers::formatBytes((int) $rel['zip_size']) ?></td>
                            <td><?= Helpers::e($rel['created_at']) ?></td>
                            <td><?= Helpers::e((string) $rel['changelog']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endif; ?>
