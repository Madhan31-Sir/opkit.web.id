<?php

use OpKit\Helpers;
?>

<section class="page-hero">
    <div class="container order-hero-flex">
        <div class="account-hero-user">
            <?php if (!empty($customer['avatar_url'])): ?>
                <img src="<?= Helpers::e($customer['avatar_url']) ?>" alt="Avatar" class="avatar-img">
            <?php else: ?>
                <span class="avatar-circle avatar-lg"><?= Helpers::e(strtoupper(substr($customer['name'], 0, 1))) ?></span>
            <?php endif; ?>
            <div>
                <div class="breadcrumb"><a href="/">Beranda</a> &rsaquo; Akun Pembeli</div>
                <h1><?= Helpers::e($customer['name']) ?></h1>
                <p><?= Helpers::e($customer['email']) ?><?= !empty($customer['school_name']) ? ' &bull; ' . Helpers::e($customer['school_name']) : '' ?></p>
            </div>
        </div>
        <div style="display:flex; gap:8px; flex-wrap:wrap;">
            <a href="/checkout" class="btn btn-primary btn-sm">Beli Paket / Add-on</a>
            <form method="POST" action="/keluar">
                <input type="hidden" name="_csrf" value="<?= Helpers::e(Helpers::csrfToken()) ?>">
                <button type="submit" class="btn btn-outline btn-sm">Keluar</button>
            </form>
        </div>
    </div>
</section>

<section class="section-sm">
    <div class="container account-grid">
        <div class="account-main">
            <!-- Lisensi Aktif -->
            <div class="card-panel">
                <div class="card-panel-head" style="margin-bottom:14px;">
                    <div>
                        <h2>License Key &amp; Modul Aktif Saya</h2>
                        <p>Gunakan License Key di bawah pada menu <em>Lisensi &amp; Update</em> di aplikasi SekolahSite Anda.</p>
                    </div>
                </div>

                <?php if (empty($licenses)): ?>
                    <div class="empty-inline">
                        Belum ada lisensi aktif. Setelah transaksi QRIS/GoPay/DANA lunas, License Key otomatis muncul di sini.
                    </div>
                <?php else: ?>
                    <div style="display:flex; flex-direction:column; gap:12px;">
                        <?php foreach ($licenses as $lic): ?>
                            <div class="license-mini-card">
                                <div class="license-mini-top">
                                    <div>
                                        <code><?= Helpers::e($lic['license_key']) ?></code>
                                        <span class="status-pill <?= $lic['status'] === 'ACTIVE' ? 'status-paid' : 'status-cancelled' ?>"><?= Helpers::e($lic['status']) ?></span>
                                    </div>
                                    <a href="/checkout?license=<?= rawurlencode($lic['license_key']) ?>" class="btn btn-outline btn-xs">+ Upgrade Add-on</a>
                                </div>
                                <div class="license-mini-meta">
                                    <strong><?= Helpers::e($lic['school_name']) ?></strong>
                                    <?= !empty($lic['domain']) ? ' &bull; ' . Helpers::e($lic['domain']) : ' &bull; Domain otomatis terikat saat cek lisensi' ?>
                                </div>
                                <div style="display:flex; gap:6px; flex-wrap:wrap; margin-top:8px;">
                                    <?php $ent = \OpKit\Services\OrderService::resolveLicenseEntitlements($lic['modules'] ?? []); ?>
                                    <?php foreach ($ent['modules'] as $mk): ?>
                                        <span class="badge badge-primary"><?= Helpers::e($mk) ?></span>
                                    <?php endforeach; ?>
                                    <?php foreach ($ent['themes'] as $tk): ?>
                                        <span class="badge badge-soft">tema: <?= Helpers::e($tk) ?></span>
                                    <?php endforeach; ?>
                                    <?php if (empty($ent['modules']) && empty($ent['themes'])): ?>
                                        <span class="badge badge-soft">Aktif</span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Riwayat Pesanan & Download -->
            <div class="card-panel">
                <div class="card-panel-head" style="margin-bottom:14px;">
                    <div>
                        <h2>Riwayat Pesanan &amp; Unduh .zip</h2>
                        <p>Semua transaksi dan file modul yang pernah Anda beli tersimpan otomatis di sini.</p>
                    </div>
                </div>

                <?php if (empty($orders)): ?>
                    <div class="empty-inline">
                        Belum ada pesanan. <a href="/checkout">Pilih paket &amp; modul sekarang &rarr;</a>
                    </div>
                <?php else: ?>
                    <div style="display:flex; flex-direction:column; gap:12px;">
                        <?php foreach ($orders as $ord): ?>
                            <div class="track-result-card" style="border:1px solid var(--border); border-radius:12px; padding:16px;">
                                <div class="track-result-top">
                                    <div>
                                        <strong><?= Helpers::e($ord['order_code']) ?></strong>
                                        <p><?= Helpers::e($ord['school_name']) ?> &bull; <?= Helpers::e($ord['created_at']) ?></p>
                                    </div>
                                    <span class="status-pill status-<?= strtolower($ord['status']) ?>"><?= Helpers::e($ord['status']) ?></span>
                                </div>
                                <div class="track-result-items">
                                    <?php foreach ($ord['items'] as $it): ?>
                                        <span class="badge badge-soft"><?= Helpers::e($it['module_name']) ?></span>
                                    <?php endforeach; ?>
                                </div>
                                <div class="track-result-foot">
                                    <strong><?= Helpers::rupiah($ord['total_amount']) ?></strong>
                                    <a href="/order/<?= Helpers::e($ord['order_code']) ?>" class="btn btn-primary btn-sm">
                                        <?= $ord['status'] === 'PAID' ? 'Unduh .zip & Lisensi →' : 'Lanjutkan Bayar →' ?>
                                    </a>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Profil Ringkas Auto-Fill -->
        <aside class="account-sidebar">
            <div class="card-panel">
                <h3 style="margin-bottom:4px;">Profil Auto-Fill Checkout</h3>
                <p style="font-size:0.84rem; color:var(--muted); margin-bottom:16px;">Isi sekali agar checkout berikutnya tinggal 1 klik tanpa mengetik ulang.</p>
                <form method="POST" action="/akun/profil">
                    <input type="hidden" name="_csrf" value="<?= Helpers::e(Helpers::csrfToken()) ?>">
                    <div class="form-group">
                        <label for="p_name">Nama Lengkap</label>
                        <input type="text" id="p_name" name="name" value="<?= Helpers::e($customer['name']) ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="p_school">Nama Sekolah / Madrasah</label>
                        <input type="text" id="p_school" name="school_name" placeholder="Contoh: MTsN 1 Nusantara" value="<?= Helpers::e((string) ($customer['school_name'] ?? '')) ?>">
                    </div>
                    <div class="form-group">
                        <label for="p_wa">Nomor WhatsApp</label>
                        <input type="tel" id="p_wa" name="whatsapp" placeholder="0812xxxxxxxx" value="<?= Helpers::e((string) ($customer['whatsapp'] ?? '')) ?>">
                    </div>
                    <div class="form-group">
                        <label for="p_domain">Domain Sekolah (Opsional)</label>
                        <input type="text" id="p_domain" name="target_domain" placeholder="sekolah.sch.id" value="<?= Helpers::e((string) ($customer['target_domain'] ?? '')) ?>">
                    </div>
                    <button type="submit" class="btn btn-primary btn-block">Simpan Profil</button>
                </form>
            </div>
        </aside>
    </div>
</section>
