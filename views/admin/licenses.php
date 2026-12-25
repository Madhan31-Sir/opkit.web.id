<?php

use OpKit\Helpers;
?>

<div class="admin-panel-card">
    <div class="admin-card-head">
        <div>
            <h2>Manajemen Lisensi Sekolah</h2>
            <p>Endpoint cek lisensi kompatibel langsung dengan SekolahSite: <code><?= Helpers::e(Helpers::baseUrl('/api/v1/check')) ?></code></p>
        </div>
    </div>

    <?php if (empty($licenses)): ?>
        <div class="empty-inline">Belum ada lisensi diterbitkan. Lisensi otomatis dibuat setiap kali pesanan berstatus LUNAS.</div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>License Key</th>
                        <th>Sekolah &amp; Domain</th>
                        <th>Modul Add-on Aktif</th>
                        <th>Terakhir Dicek</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($licenses as $lic): ?>
                        <tr>
                            <td><code><?= Helpers::e($lic['license_key']) ?></code></td>
                            <td>
                                <strong><?= Helpers::e($lic['school_name']) ?></strong>
                                <div class="table-sub"><?= Helpers::e($lic['customer_name']) ?> &bull; <?= Helpers::e($lic['domain'] ?: 'Domain belum terikat') ?></div>
                            </td>
                            <td>
                                <span class="badge badge-primary">core</span>
                                <?php foreach ($lic['modules'] as $mk): ?>
                                    <span class="badge badge-soft"><?= Helpers::e($mk) ?></span>
                                <?php endforeach; ?>
                            </td>
                            <td><?= Helpers::e($lic['last_checked_at'] ?: 'Belum pernah') ?></td>
                            <td>
                                <span class="status-pill <?= $lic['status'] === 'ACTIVE' ? 'status-paid' : 'status-cancelled' ?>">
                                    <?= Helpers::e($lic['status']) ?>
                                </span>
                            </td>
                            <td>
                                <form method="POST" action="/admin/licenses/<?= (int) $lic['id'] ?>/toggle">
                                    <input type="hidden" name="_csrf" value="<?= Helpers::e(Helpers::csrfToken()) ?>">
                                    <button type="submit" class="btn btn-outline btn-xs">
                                        <?= $lic['status'] === 'ACTIVE' ? 'Nonaktifkan' : 'Aktifkan' ?>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
