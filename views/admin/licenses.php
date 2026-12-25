<?php

use OpKit\Helpers;
use OpKit\Services\OrderService;

$paidModules = $paidModules ?? [];
?>

<div class="admin-panel-card">
    <div class="admin-card-head">
        <div>
            <h2>Manajemen Lisensi Sekolah (Model Terproteksi 1 Domain)</h2>
            <p>Endpoint verifikasi resmi SekolahSite: <code><?= Helpers::e(Helpers::baseUrl('/api/v1/check')) ?></code> &bull; Unduh 1-Klik: <code>/api/v1/download</code></p>
        </div>
    </div>

    <details style="margin-bottom:20px; border:1px solid var(--border); border-radius:12px; padding:14px 16px; background:#f8fafc;">
        <summary style="cursor:pointer; font-weight:700; color:var(--primary);">+ Terbitkan Lisensi Manual (Order via WhatsApp / Transfer Manual)</summary>
        <form method="POST" action="/admin/licenses/create" style="margin-top:14px;">
            <input type="hidden" name="_csrf" value="<?= Helpers::e(Helpers::csrfToken()) ?>">
            <div class="form-grid-2">
                <div class="form-group">
                    <label for="m_school">Nama Sekolah / Madrasah <span class="req">*</span></label>
                    <input type="text" id="m_school" name="school_name" required placeholder="Contoh: MIN 1 Contoh">
                </div>
                <div class="form-group">
                    <label for="m_domain">Domain Sekolah (Opsional — otomatis terikat saat aktivasi pertama)</label>
                    <input type="text" id="m_domain" name="domain" placeholder="min1contoh.sch.id">
                </div>
                <div class="form-group">
                    <label for="m_name">Nama Pemesan / Operator</label>
                    <input type="text" id="m_name" name="customer_name" placeholder="Nama operator">
                </div>
                <div class="form-group">
                    <label for="m_wa">WhatsApp / Email</label>
                    <input type="text" id="m_wa" name="customer_whatsapp" placeholder="0812xxxxxxxx">
                </div>
            </div>
            <div class="form-group">
                <label>Modul Add-on &amp; Tema Premium yang Dibuka <span class="req">*</span></label>
                <div style="display:flex; flex-wrap:wrap; gap:8px; margin-top:6px;">
                    <?php foreach ($paidModules as $pm): ?>
                        <label style="display:inline-flex; align-items:center; gap:6px; padding:6px 10px; border:1px solid var(--border); border-radius:8px; background:#fff; font-size:0.84rem; cursor:pointer;">
                            <input type="checkbox" name="modules[]" value="<?= Helpers::e($pm['module_key']) ?>">
                            <span><?= Helpers::e($pm['short_name']) ?></span>
                            <code style="font-size:0.75rem; color:var(--muted);"><?= Helpers::e($pm['module_key']) ?></code>
                        </label>
                    <?php endforeach; ?>
                </div>
            </div>
            <button type="submit" class="btn btn-primary btn-sm">Terbitkan License Key</button>
        </form>
    </details>

    <?php if (empty($licenses)): ?>
        <div class="empty-inline">Belum ada lisensi diterbitkan. Lisensi otomatis dibuat setiap kali pesanan berstatus LUNAS atau diterbitkan secara manual di atas.</div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>License Key</th>
                        <th>Sekolah &amp; Domain Terikat</th>
                        <th>Hak Modul &amp; Tema Aktif</th>
                        <th>Terakhir Dicek</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($licenses as $lic): ?>
                        <?php $ent = OrderService::resolveLicenseEntitlements($lic['modules'] ?? []); ?>
                        <tr>
                            <td><code><?= Helpers::e($lic['license_key']) ?></code></td>
                            <td>
                                <strong><?= Helpers::e($lic['school_name']) ?></strong>
                                <div class="table-sub">
                                    <?= Helpers::e($lic['customer_name']) ?> &bull;
                                    <?php if (!empty($lic['domain'])): ?>
                                        <code style="color:var(--primary); font-weight:600;"><?= Helpers::e($lic['domain']) ?></code>
                                    <?php else: ?>
                                        <span>Belum terikat domain</span>
                                    <?php endif; ?>
                                </div>
                            </td>
                            <td>
                                <div style="display:flex; flex-wrap:wrap; gap:4px;">
                                    <?php foreach ($ent['modules'] as $mk): ?>
                                        <span class="badge badge-primary"><?= Helpers::e($mk) ?></span>
                                    <?php endforeach; ?>
                                    <?php foreach ($ent['themes'] as $tk): ?>
                                        <span class="badge badge-warn">tema:<?= Helpers::e($tk) ?></span>
                                    <?php endforeach; ?>
                                    <?php if (empty($ent['modules']) && empty($ent['themes'])): ?>
                                        <span class="badge badge-soft">Belum ada modul</span>
                                    <?php endif; ?>
                                </div>
                                <details style="margin-top:6px;">
                                    <summary style="cursor:pointer; font-size:0.76rem; color:var(--muted);">Ubah modul / domain</summary>
                                    <form method="POST" action="/admin/licenses/<?= (int) $lic['id'] ?>/modules" style="margin-top:8px; padding:10px; border:1px solid var(--border); border-radius:8px; background:#f8fafc;">
                                        <input type="hidden" name="_csrf" value="<?= Helpers::e(Helpers::csrfToken()) ?>">
                                        <div style="margin-bottom:8px;">
                                            <input type="text" name="domain" value="<?= Helpers::e((string) ($lic['domain'] ?? '')) ?>" placeholder="Domain (kosongkan untuk auto-bind)" style="width:100%; padding:5px 8px; font-size:0.8rem;">
                                        </div>
                                        <div style="display:flex; flex-wrap:wrap; gap:6px; margin-bottom:8px;">
                                            <?php foreach ($paidModules as $pm): ?>
                                                <?php $ownedNow = in_array($pm['module_key'], $lic['modules'] ?? [], true); ?>
                                                <label style="display:inline-flex; align-items:center; gap:4px; font-size:0.76rem;">
                                                    <input type="checkbox" name="modules[]" value="<?= Helpers::e($pm['module_key']) ?>" <?= $ownedNow ? 'checked' : '' ?>>
                                                    <span><?= Helpers::e($pm['module_key']) ?></span>
                                                </label>
                                            <?php endforeach; ?>
                                        </div>
                                        <button type="submit" class="btn btn-primary btn-xs">Simpan</button>
                                    </form>
                                </details>
                            </td>
                            <td><?= Helpers::e($lic['last_checked_at'] ?: 'Belum pernah') ?></td>
                            <td>
                                <span class="status-pill <?= $lic['status'] === 'ACTIVE' ? 'status-paid' : 'status-cancelled' ?>">
                                    <?= Helpers::e($lic['status']) ?>
                                </span>
                            </td>
                            <td>
                                <div class="action-row" style="flex-wrap:wrap; gap:6px;">
                                    <?php if (!empty($lic['domain'])): ?>
                                        <form method="POST" action="/admin/licenses/<?= (int) $lic['id'] ?>/reset-domain" onsubmit="return confirm('Reset ikatan domain lisensi ini agar bisa pindah ke domain baru?');">
                                            <input type="hidden" name="_csrf" value="<?= Helpers::e(Helpers::csrfToken()) ?>">
                                            <button type="submit" class="btn btn-outline btn-xs">Reset Domain</button>
                                        </form>
                                    <?php endif; ?>
                                    <form method="POST" action="/admin/licenses/<?= (int) $lic['id'] ?>/toggle">
                                        <input type="hidden" name="_csrf" value="<?= Helpers::e(Helpers::csrfToken()) ?>">
                                        <button type="submit" class="btn <?= $lic['status'] === 'ACTIVE' ? 'btn-danger-soft' : 'btn-outline' ?> btn-xs">
                                            <?= $lic['status'] === 'ACTIVE' ? 'Suspend' : 'Aktifkan' ?>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
