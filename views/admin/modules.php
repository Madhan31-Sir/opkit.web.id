<?php

use OpKit\Helpers;
use OpKit\Services\ModuleService;

$pendingSync = ModuleService::pendingCatalogCount();
?>

<?php if ($pendingSync > 0): ?>
    <div class="alert alert-success" style="display:flex; justify-content:space-between; align-items:center; gap:12px; flex-wrap:wrap;">
        <span>Ada <strong><?= $pendingSync ?> produk add-on / tema baru</strong> di katalog default yang siap ditambahkan &amp; ditautkan file ZIP-nya secara otomatis!</span>
        <form method="POST" action="/admin/modules/sync-catalog">
            <input type="hidden" name="_csrf" value="<?= Helpers::e(Helpers::csrfToken()) ?>">
            <button type="submit" class="btn btn-primary btn-sm">Sinkronkan Sekarang</button>
        </form>
    </div>
<?php endif; ?>

<div class="admin-panel-card">
    <div class="admin-card-head">
        <div>
            <h2>Daftar Produk, Tema Premium &amp; Modul Add-on (<?= count($modules) ?>)</h2>
            <p>Cocokkan &amp; unggah file <code>.zip</code> dari folder <code>C:\SekolahSite\dist</code> pada masing-masing baris di bawah ini. Untuk file besar (53 MB) Anda juga bisa mengisi <strong>Link Unduh Eksternal</strong> (Google Drive / Cloudflare R2).</p>
        </div>
        <div class="admin-head-actions">
            <form method="POST" action="/admin/modules/sync-catalog">
                <input type="hidden" name="_csrf" value="<?= Helpers::e(Helpers::csrfToken()) ?>">
                <button type="submit" class="btn btn-outline btn-sm">Sinkronkan Katalog Default</button>
            </form>
            <a href="/admin/modules/create" class="btn btn-primary btn-sm">+ Tambah Modul Baru</a>
        </div>
    </div>

    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Produk / Modul &amp; Key</th>
                    <th>Kategori</th>
                    <th>Harga</th>
                    <th>File Rilis .zip / Link</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($modules as $m): ?>
                    <?php
                    $catLabel = match ($m['category']) {
                        'free' => 'Paket Gratis',
                        'core' => 'Legacy / Bundel',
                        'theme' => 'Tema Premium',
                        default => 'Add-on',
                    };
                    $catClass = match ($m['category']) {
                        'free' => 'badge-soft',
                        'core' => 'badge-primary',
                        'theme' => 'badge-warn',
                        default => 'badge-ver',
                    };
                    ?>
                    <tr>
                        <td>
                            <strong><?= Helpers::e($m['name']) ?></strong>
                            <div class="table-sub">
                                Key: <code><?= Helpers::e($m['module_key']) ?></code>
                                <?php if (!empty($m['recommended_zip'])): ?>
                                    &bull; Target file: <code><?= Helpers::e($m['recommended_zip']) ?></code>
                                <?php endif; ?>
                            </div>
                        </td>
                        <td>
                            <span class="badge <?= $catClass ?>"><?= Helpers::e($catLabel) ?></span>
                        </td>
                        <td>
                            <?php if ((int) $m['price'] === 0): ?>
                                <strong class="text-emerald">GRATIS (Rp 0)</strong>
                            <?php else: ?>
                                <strong><?= Helpers::rupiah($m['price']) ?></strong>
                                <?php if (!empty($m['original_price'])): ?>
                                    <br><small class="price-old"><?= Helpers::rupiah($m['original_price']) ?></small>
                                <?php endif; ?>
                            <?php endif; ?>
                        </td>
                        <td>
                            <span class="badge badge-ver">v<?= Helpers::e($m['version']) ?></span>
                            <?php if ($m['download_count'] > 0): ?>
                                <small>(<?= (int) $m['download_count'] ?>x unduh)</small>
                            <?php endif; ?>

                            <?php if ($m['has_zip']): ?>
                                <div class="table-sub text-emerald">
                                    ZIP Server Siap (<?= Helpers::formatBytes($m['zip_size']) ?>)
                                    &bull; <a href="/admin/modules/<?= (int) $m['id'] ?>/download">Uji Unduh</a>
                                </div>
                            <?php elseif (!empty($m['external_download_url'])): ?>
                                <div class="table-sub text-emerald">
                                    Link Eksternal Aktif &bull; <a href="<?= Helpers::e($m['external_download_url']) ?>" target="_blank" rel="noopener">Cek Link</a>
                                </div>
                            <?php else: ?>
                                <div class="table-sub text-danger">Belum diunggah &mdash; upload <code><?= Helpers::e($m['recommended_zip'] ?: '.zip') ?></code></div>
                            <?php endif; ?>
                        </td>
                        <td>
                            <form method="POST" action="/admin/modules/<?= (int) $m['id'] ?>/toggle">
                                <input type="hidden" name="_csrf" value="<?= Helpers::e(Helpers::csrfToken()) ?>">
                                <button type="submit" class="status-pill <?= $m['is_active'] ? 'status-paid' : 'status-cancelled' ?>" style="border:0;cursor:pointer;">
                                    <?= $m['is_active'] ? 'AKTIF' : 'NONAKTIF' ?>
                                </button>
                            </form>
                        </td>
                        <td>
                            <div class="action-row">
                                <a href="/admin/modules/<?= (int) $m['id'] ?>/edit" class="btn btn-outline btn-xs">Edit / Upload .zip</a>
                                <?php if ($m['category'] !== 'free'): ?>
                                    <form method="POST" action="/admin/modules/<?= (int) $m['id'] ?>/delete" onsubmit="return confirm('Hapus modul ini dari katalog?');">
                                        <input type="hidden" name="_csrf" value="<?= Helpers::e(Helpers::csrfToken()) ?>">
                                        <button type="submit" class="btn btn-danger-soft btn-xs">Hapus</button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
