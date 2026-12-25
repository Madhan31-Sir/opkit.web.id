<?php

use OpKit\Helpers;

$waPhone = $settings['whatsapp_number'] ?? '6281234567890';
?>

<section class="page-hero">
    <div class="container">
        <div class="breadcrumb"><a href="/">Beranda</a> &rsaquo; Cek Pesanan &amp; Unduh Modul</div>
        <h1>Cek Status Pesanan &amp; Unduh Ulang .zip</h1>
        <p>Masukkan <strong>Kode Pesanan</strong> (atau License Key) beserta <strong>Email / No. WhatsApp</strong> yang Anda gunakan saat checkout.</p>
    </div>
</section>

<section class="section-sm">
    <div class="container container-narrow">
        <?php if (!empty($notFoundMessage)): ?>
            <div class="alert alert-error"><?= Helpers::e($notFoundMessage) ?></div>
        <?php endif; ?>

        <div class="card-panel">
            <form method="GET" action="/cek-pesanan" class="track-form">
                <div class="form-grid-2">
                    <div class="form-group">
                        <label for="q">Kode Pesanan / License Key</label>
                        <input type="text" id="q" name="q" required placeholder="Contoh: OPK-261224-XXXXXX atau OPKIT-..." value="<?= Helpers::e($query) ?>">
                    </div>
                    <div class="form-group">
                        <label for="contact">Email atau Nomor WhatsApp</label>
                        <input type="text" id="contact" name="contact" required placeholder="operator@sekolah.sch.id atau 0812..." value="<?= Helpers::e($contact) ?>">
                    </div>
                </div>
                <button type="submit" class="btn btn-primary">Cari Pesanan Saya &rarr;</button>
            </form>
        </div>

        <?php if ($searched): ?>
            <div class="track-results">
                <?php if (empty($results)): ?>
                    <div class="card-panel empty-state">
                        <h3>Pesanan Tidak Ditemukan</h3>
                        <p>Pastikan kode pesanan/license key dan email atau nomor WhatsApp sesuai dengan data saat pembelian.</p>
                        <a href="<?= Helpers::e(Helpers::whatsappUrl($waPhone, 'Halo Admin Operator Kit, saya ingin dibantu melacak pesanan saya dengan kode: ' . $query)) ?>" target="_blank" rel="noopener" class="btn btn-wa-outline">
                            <?= Helpers::iconSvg('whatsapp', 'icon-sm') ?>
                            Bantuan via WhatsApp
                        </a>
                    </div>
                <?php else: ?>
                    <?php foreach ($results as $ord): ?>
                        <div class="card-panel track-result-card">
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
                                <strong>Total: <?= Helpers::rupiah($ord['total_amount']) ?></strong>
                                <a href="/order/<?= Helpers::e($ord['order_code']) ?>" class="btn btn-primary btn-sm">
                                    <?= $ord['status'] === 'PAID' ? 'Buka & Unduh .zip →' : 'Lanjutkan Pembayaran →' ?>
                                </a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>
</section>
