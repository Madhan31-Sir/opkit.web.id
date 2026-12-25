<?php

use OpKit\Helpers;
use OpKit\Services\QrSvgGenerator;

$waPhone = $settings['whatsapp_number'] ?? '6281234567890';
$isPaid = $order['status'] === 'PAID';
$isPending = $order['status'] === 'PENDING';
$payData = $order['payment_data'] ?? [];
$instructions = is_array($payData['instructions'] ?? null) ? $payData['instructions'] : [];
$waOrderHelp = Helpers::whatsappUrl(
    $waPhone,
    "Halo Admin Operator Kit, saya ingin konfirmasi / bertanya tentang pesanan {$order['order_code']} atas nama {$order['school_name']} (Total: " . Helpers::rupiah($order['total_amount']) . ")."
);
?>

<section class="page-hero">
    <div class="container order-hero-flex">
        <div>
            <div class="breadcrumb"><a href="/">Beranda</a> &rsaquo; <a href="/cek-pesanan">Cek Pesanan</a> &rsaquo; <?= Helpers::e($order['order_code']) ?></div>
            <h1>Pesanan <?= Helpers::e($order['order_code']) ?></h1>
            <p><?= Helpers::e($order['school_name']) ?> &bull; Pemesan: <?= Helpers::e($order['customer_name']) ?></p>
        </div>
        <div>
            <span class="status-pill status-<?= strtolower($order['status']) ?>">
                <?= match ($order['status']) {
                    'PAID' => 'LUNAS • SIAP UNDUH',
                    'PENDING' => 'MENUNGGU PEMBAYARAN',
                    'EXPIRED' => 'KADALUARSA',
                    default => 'DIBATALKAN',
                } ?>
            </span>
        </div>
    </div>
</section>

<section class="section-sm" data-order-page data-order-code="<?= Helpers::e($order['order_code']) ?>" data-order-status="<?= Helpers::e($order['status']) ?>">
    <div class="container order-grid">
        <div class="order-main">
            <?php if ($isPaid): ?>
                <!-- PAID: LICENSE KEY & DIRECT .ZIP DOWNLOADS -->
                <div class="card-panel panel-success">
                    <div class="paid-banner">
                        <div class="paid-icon"><?= Helpers::iconSvg('check', 'icon-lg') ?></div>
                        <div>
                            <h2>Pembayaran Otomatis Terkonfirmasi!</h2>
                            <p>Terima kasih, pesanan Anda sudah <strong>LUNAS</strong> pada <?= Helpers::e((string) $order['paid_at']) ?>. License Key dan seluruh paket <code>.zip</code> sudah siap digunakan.</p>
                        </div>
                    </div>

                    <div class="license-box">
                        <div class="license-label">License Key Resmi Sekolah Anda (Terproteksi 1 Domain)</div>
                        <div class="license-code-row">
                            <code id="license-key-code"><?= Helpers::e((string) $order['license_key']) ?></code>
                            <button type="button" class="btn btn-outline btn-sm" data-copy-target="#license-key-code">Salin License Key</button>
                        </div>
                        <small>
                            Tempel License Key di atas pada menu <strong>Pengaturan &rarr; Lisensi &amp; Update</strong> di panel admin SekolahSite Anda lalu klik <strong>Simpan &amp; Aktivasi Lisensi</strong>.
                            Semua add-on &amp; tema di bawah bisa langsung dipasang <strong>1-klik</strong> tanpa perlu upload manual!
                        </small>
                    </div>

                    <h3 class="sub-heading">Unduh Paket &amp; Modul (.zip)</h3>
                    <div class="download-list">
                        <?php foreach ($order['items'] as $item): ?>
                            <div class="download-row">
                                <div>
                                    <strong><?= Helpers::e($item['module_name']) ?></strong>
                                    <div class="download-meta">
                                        <span class="badge <?= $item['category'] === 'core' ? 'badge-primary' : 'badge-soft' ?>">
                                            <?= match ($item['category']) {
                                                'core' => 'Pro Dasar',
                                                'theme' => 'Tema Premium',
                                                default => 'Modul Add-on',
                                            } ?>
                                        </span>
                                        <span>Key: <code><?= Helpers::e($item['module_key']) ?></code></span>
                                        <span>Versi: v<?= Helpers::e($item['live_module']['version'] ?? $item['version']) ?></span>
                                        <?php if (!empty($item['live_module']['zip_size'])): ?>
                                            <span>Ukuran: <?= Helpers::formatBytes((int) $item['live_module']['zip_size']) ?></span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <div>
                                    <?php if (!empty($item['has_zip']) && !empty($item['module_id'])): ?>
                                        <a href="/order/<?= Helpers::e($order['order_code']) ?>/download/<?= (int) $item['module_id'] ?>" class="btn btn-primary btn-sm">
                                            <?= Helpers::iconSvg('download', 'icon-sm') ?>
                                            Unduh .zip
                                        </a>
                                    <?php else: ?>
                                        <span class="badge badge-warn">Menunggu Upload Admin</span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <div class="install-guide-box">
                        <h4>Panduan Aktivasi &amp; Pemasangan Terproteksi (1-Klik)</h4>
                        <ol>
                            <li><strong>Belum pasang aplikasi dasar?</strong> Unduh terlebih dahulu <a href="/download-gratis">Paket Gratis (Rp 0)</a>, ekstrak di cPanel hosting, dan selesaikan Web Installer (<code>/install</code>).</li>
                            <li><strong>Aktivasi Lisensi:</strong> Login ke Panel Admin SekolahSite &rarr; buka menu <strong>Lisensi &amp; Update</strong> &rarr; tempel <strong>License Key</strong> <code><?= Helpers::e((string) $order['license_key']) ?></code> &rarr; klik <strong>Simpan &amp; Aktivasi Lisensi</strong>. Domain website Anda akan otomatis terikat ke lisensi ini.</li>
                            <li><strong>Pasang Add-on / Tema:</strong> Klik tombol <strong>Pasang</strong> langsung di daftar paket berlisensi (1-klik), atau unggah file <code>.zip</code> yang Anda unduh di atas. File <code>.zip</code> hanya dapat dipasang apabila License Key Anda aktif &amp; valid.</li>
                            <li><strong>Butuh bantuan pasang atau pindah domain?</strong> Klik tombol Chat WhatsApp di samping dengan kode pesanan <code><?= Helpers::e($order['order_code']) ?></code>.</li>
                        </ol>
                    </div>
                </div>

            <?php elseif ($isPending): ?>
                <!-- PENDING: QRIS / GOPAY / DANA PAYMENT CARD -->
                <div class="card-panel">
                    <div class="pay-card-header">
                        <div>
                            <span class="pay-logo pay-logo-<?= Helpers::e($order['payment_method']) ?>"><?= Helpers::e($paymentMethodMeta['short']) ?></span>
                            <h2>Selesaikan Pembayaran <?= Helpers::e($paymentMethodMeta['short']) ?></h2>
                            <p>Ref: <code><?= Helpers::e((string) $order['payment_reference']) ?></code> &bull; Batas waktu: <strong><?= Helpers::e((string) $order['expires_at']) ?></strong></p>
                        </div>
                        <div class="pay-amount-box">
                            <small>Total Bayar</small>
                            <strong><?= Helpers::rupiah($order['total_amount']) ?></strong>
                        </div>
                    </div>

                    <div class="qr-payment-box">
                        <div class="qr-visual-col">
                            <?php if (!empty($payData['qr_url']) || $order['payment_provider'] === 'simulation'): ?>
                                <div class="qr-card">
                                    <div class="qr-card-top">
                                        <strong><?= strtoupper(Helpers::e($paymentMethodMeta['short'])) ?></strong>
                                        <span><?= Helpers::e((string) ($payData['merchant_name'] ?? 'Operator Kit')) ?></span>
                                    </div>
                                    <div class="qr-image-wrap">
                                        <?php if (!empty($payData['qr_url'])): ?>
                                            <img src="<?= Helpers::e((string) $payData['qr_url']) ?>" alt="QR Code Pembayaran" referrerpolicy="no-referrer">
                                        <?php else: ?>
                                            <?= QrSvgGenerator::render((string) ($payData['qr_string'] ?? $order['order_code']), 220) ?>
                                        <?php endif; ?>
                                    </div>
                                    <div class="qr-card-foot">
                                        <?php if (!empty($payData['nmid'])): ?>
                                            <small>NMID: <?= Helpers::e((string) $payData['nmid']) ?></small>
                                        <?php endif; ?>
                                        <strong><?= Helpers::rupiah($order['total_amount']) ?></strong>
                                    </div>
                                </div>
                                <?php if (!empty($payData['qr_url']) && ($payData['mode'] ?? '') === 'sandbox'): ?>
                                    <div style="font-size:0.76rem; color:var(--muted); margin-bottom:10px; word-break:break-all; background:#f8fafc; border:1px solid var(--border); border-radius:8px; padding:8px;">
                                        <strong>Sandbox Midtrans:</strong> Salin URL QR ini ke <a href="https://simulator.sandbox.midtrans.com/" target="_blank" rel="noopener">Midtrans Simulator</a>:<br>
                                        <code id="sandbox-qr-url" style="font-size:0.72rem;"><?= Helpers::e((string) $payData['qr_url']) ?></code>
                                    </div>
                                <?php endif; ?>
                            <?php else: ?>
                                <div class="qr-card" style="padding:20px;">
                                    <span class="pay-logo pay-logo-<?= Helpers::e($order['payment_method']) ?>" style="margin-bottom:10px;"><?= strtoupper(Helpers::e($paymentMethodMeta['short'])) ?></span>
                                    <h3 style="font-size:1.02rem; margin-bottom:6px;">Pembayaran Langsung <?= Helpers::e($paymentMethodMeta['short']) ?></h3>
                                    <p style="font-size:0.84rem; color:var(--muted); margin-bottom:14px;">Klik tombol di bawah untuk menyelesaikan pembayaran resmi melalui halaman <?= Helpers::e($paymentMethodMeta['short']) ?>.</p>
                                    <strong style="display:block; font-size:1.25rem; color:var(--primary); margin-bottom:14px;"><?= Helpers::rupiah($order['total_amount']) ?></strong>
                                </div>
                            <?php endif; ?>

                            <?php if (!empty($payData['checkout_url'])): ?>
                                <a href="<?= Helpers::e((string) $payData['checkout_url']) ?>" target="_blank" rel="noopener" class="btn btn-primary btn-block" style="margin-bottom:8px;">
                                    Buka Halaman Bayar <?= Helpers::e($paymentMethodMeta['short']) ?> &rarr;
                                </a>
                            <?php elseif (!empty($payData['deeplink_url']) && str_starts_with((string) $payData['deeplink_url'], 'http')): ?>
                                <a href="<?= Helpers::e((string) $payData['deeplink_url']) ?>" target="_blank" rel="noopener" class="btn btn-primary btn-block" style="margin-bottom:8px;">
                                    Buka Aplikasi <?= Helpers::e($paymentMethodMeta['short']) ?> &rarr;
                                </a>
                            <?php endif; ?>

                            <a href="/order/<?= Helpers::e($order['order_code']) ?>" class="btn btn-outline btn-block btn-sm">
                                Cek Status Pembayaran
                            </a>
                        </div>

                        <div class="qr-steps-col">
                            <div class="polling-indicator">
                                <span class="pulse-dot"></span>
                                Menunggu pembayaran otomatis&hellip; Halaman ini akan otomatis diperbarui saat pembayaran masuk.
                            </div>

                            <h3>Cara Pembayaran <?= Helpers::e($paymentMethodMeta['short']) ?></h3>
                            <ol class="pay-instructions">
                                <?php foreach ($instructions as $step): ?>
                                    <li><?= Helpers::e((string) $step) ?></li>
                                <?php endforeach; ?>
                            </ol>

                            <?php if ($order['payment_provider'] === 'simulation'): ?>
                                <div class="sim-box">
                                    <div class="sim-box-head">
                                        <span class="badge badge-warn">Mode Simulasi / Sandbox</span>
                                        <strong>Uji Verifikasi Pembayaran Otomatis</strong>
                                    </div>
                                    <p>Karena toko sedang berjalan pada mode simulasi lokal, klik tombol di bawah untuk mensimulasikan notifikasi webhook pembayaran <strong><?= Helpers::e($paymentMethodMeta['short']) ?></strong> berhasil:</p>
                                    <form method="POST" action="/order/<?= Helpers::e($order['order_code']) ?>/simulate-pay">
                                        <input type="hidden" name="_csrf" value="<?= Helpers::e(Helpers::csrfToken()) ?>">
                                        <button type="submit" class="btn btn-emerald btn-block">
                                            Simulasikan Pembayaran <?= Helpers::e($paymentMethodMeta['short']) ?> Berhasil &rarr;
                                        </button>
                                    </form>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php else: ?>
                <div class="card-panel">
                    <h2>Pesanan <?= Helpers::e($order['status']) ?></h2>
                    <p>Pesanan ini sudah tidak aktif. Silakan buat pesanan baru di halaman checkout atau hubungi admin via WhatsApp.</p>
                    <a href="/checkout" class="btn btn-primary">Buat Pesanan Baru</a>
                </div>
            <?php endif; ?>
        </div>

        <!-- Order Details Sidebar -->
        <aside class="order-sidebar">
            <div class="summary-card">
                <h3>Rincian Pesanan</h3>
                <div class="detail-kv">
                    <div><span>Kode Pesanan</span><strong><?= Helpers::e($order['order_code']) ?></strong></div>
                    <div><span>Sekolah/Madrasah</span><strong><?= Helpers::e($order['school_name']) ?></strong></div>
                    <div><span>Pemesan</span><strong><?= Helpers::e($order['customer_name']) ?></strong></div>
                    <div><span>Email</span><strong><?= Helpers::e($order['customer_email']) ?></strong></div>
                    <div><span>WhatsApp</span><strong><?= Helpers::e($order['customer_whatsapp']) ?></strong></div>
                    <?php if (!empty($order['target_domain'])): ?>
                        <div><span>Target Domain</span><strong><?= Helpers::e($order['target_domain']) ?></strong></div>
                    <?php endif; ?>
                    <div><span>Metode Bayar</span><strong><?= Helpers::e($paymentMethodMeta['short']) ?></strong></div>
                </div>

                <hr class="sep">

                <div class="summary-items">
                    <?php foreach ($order['items'] as $item): ?>
                        <div class="summary-item-row">
                            <span><?= Helpers::e($item['module_name']) ?></span>
                            <strong><?= Helpers::rupiah($item['price']) ?></strong>
                        </div>
                    <?php endforeach; ?>
                </div>

                <div class="summary-total">
                    <span>Total</span>
                    <strong><?= Helpers::rupiah($order['total_amount']) ?></strong>
                </div>

                <a href="<?= Helpers::e($waOrderHelp) ?>" target="_blank" rel="noopener" class="btn btn-wa btn-block">
                    <?= Helpers::iconSvg('whatsapp', 'icon-sm') ?>
                    Chat Admin via WhatsApp
                </a>
            </div>
        </aside>
    </div>
</section>
