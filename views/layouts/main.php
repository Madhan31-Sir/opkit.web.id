<?php

use OpKit\Helpers;
use OpKit\Services\CustomerAuthService;

$brandName = $settings['brand_name'] ?? 'Operator Kit';
$loggedCustomer = CustomerAuthService::current();
$brandDomain = $settings['brand_domain'] ?? 'opkit.web.id';
$waPhone = $settings['whatsapp_number'] ?? '6281234567890';
$waDisplay = $settings['whatsapp_display'] ?? '+62 812-3456-7890';
$waDefaultMsg = $settings['whatsapp_default_message'] ?? 'Halo Admin Operator Kit, saya ingin bertanya tentang Website Sekolah/Madrasah.';
$waGeneralUrl = Helpers::whatsappUrl($waPhone, $waDefaultMsg);
$demoUrl = $settings['demo_url'] ?? 'https://demo.opkit.web.id';
$flashSuccess = Helpers::flash('success');
$flashError = Helpers::flash('error');
$currentPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= Helpers::e($pageTitle ?? ($brandName . ' — ' . $brandDomain)) ?></title>
    <meta name="description" content="Website & Sistem Informasi Sekolah / Madrasah Modular berbasis Laravel 12. Coba Live Demo di demo.opkit.web.id! Mulai dari Paket Gratis, tambah 13 Add-on (Siswa/Guru+RDM, PPDB Online, Ujian CBT, Perpustakaan Digital, Sarpras, Supervisi Guru, Kartu Identitas, Studio Pas Foto AI, Buku Induk, Persuratan, Roster, Customize Navbar, Akun Multi-Role) & 6 Tema Publik dengan License Key resmi.">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@500;600&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="icon" type="image/png" href="/assets/img/logo-opkit-120.png">
    <link rel="stylesheet" href="<?= Helpers::e(Helpers::asset('/assets/css/style.css')) ?>">
</head>
<body data-wa-phone="<?= Helpers::e(preg_replace('/[^0-9]/', '', $waPhone)) ?>" data-brand="<?= Helpers::e($brandName) ?>">

<header class="navbar" id="top">
    <div class="container navbar-inner">
        <a href="/" class="brand">
            <span class="brand-mark">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2 2 7l10 5 10-5-10-5Z"/><path d="m2 17 10 5 10-5"/><path d="m2 12 10 5 10-5"/></svg>
            </span>
            <span class="brand-text">
                <strong><?= Helpers::e($brandName) ?></strong>
                <small><?= Helpers::e($brandDomain) ?></small>
            </span>
        </a>

        <button class="nav-toggle" type="button" aria-label="Buka menu navigasi" data-nav-toggle>
            <span></span><span></span><span></span>
        </button>

        <nav class="nav-links" data-nav-menu>
            <a href="/#live-demo" class="nav-demo-link"><span class="dot-live-sm"></span>Live Demo</a>
            <a href="/#edisi-gratis">Paket Gratis</a>
            <a href="/#tema-premium">Tema</a>
            <a href="/#modul-addon">Add-on</a>
            <a href="/#harga">Harga</a>
            <a href="/cek-pesanan" class="<?= $currentPath === '/cek-pesanan' ? 'active' : '' ?>">Cek Pesanan</a>
            <div class="nav-actions">
                <?php if ($loggedCustomer): ?>
                    <a href="/akun" class="btn btn-outline btn-sm nav-account-btn">
                        <span class="avatar-dot"><?= Helpers::e(strtoupper(substr($loggedCustomer['name'], 0, 1))) ?></span>
                        <?= Helpers::e(explode(' ', $loggedCustomer['name'])[0]) ?>
                    </a>
                <?php else: ?>
                    <a href="/masuk" class="btn btn-outline btn-sm">Masuk</a>
                <?php endif; ?>
                <a href="<?= Helpers::e($waGeneralUrl) ?>" target="_blank" rel="noopener" class="btn btn-wa-outline btn-sm">
                    <?= Helpers::iconSvg('whatsapp', 'icon-sm') ?>
                    Chat WA
                </a>
                <a href="/checkout" class="btn btn-primary btn-sm">Beli Sekarang</a>
            </div>
        </nav>
    </div>
</header>

<?php if ($flashSuccess || $flashError): ?>
    <div class="container flash-wrap">
        <?php if ($flashSuccess): ?>
            <div class="alert alert-success"><?= Helpers::e((string) $flashSuccess) ?></div>
        <?php endif; ?>
        <?php if ($flashError): ?>
            <div class="alert alert-error"><?= Helpers::e((string) $flashError) ?></div>
        <?php endif; ?>
    </div>
<?php endif; ?>

<main>
    <?= $content ?>
</main>

<footer class="footer">
    <div class="container footer-grid">
        <div class="footer-brand">
            <div class="brand brand-light">
                <span class="brand-mark">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2 2 7l10 5 10-5-10-5Z"/><path d="m2 17 10 5 10-5"/><path d="m2 12 10 5 10-5"/></svg>
                </span>
                <span class="brand-text">
                    <strong><?= Helpers::e($brandName) ?></strong>
                    <small><?= Helpers::e($brandDomain) ?></small>
                </span>
            </div>
            <p class="footer-desc"><?= Helpers::e($settings['footer_note'] ?? 'Solusi digital praktis untuk operator sekolah & madrasah Indonesia.') ?></p>
            <div class="payment-badges-inline">
                <span class="pay-pill">QRIS</span>
                <span class="pay-pill">GoPay</span>
                <span class="pay-pill">DANA</span>
                <span class="pay-pill">Beli Putus</span>
            </div>
        </div>

        <div class="footer-col">
            <h4>Produk</h4>
            <ul>
                <li><a href="<?= Helpers::e($demoUrl) ?>" target="_blank" rel="noopener">Coba Live Demo (demo.opkit.web.id)</a></li>
                <li><a href="/download-gratis">Unduh Paket Gratis (Rp 0)</a></li>
                <li><a href="/#tema-premium">6 Tema Publik (Gratis &amp; Premium)</a></li>
                <li><a href="/#modul-addon">Katalog 13 Modul Add-on</a></li>
                <li><a href="/#harga">Kalkulator Paket Modular</a></li>
            </ul>
        </div>

        <div class="footer-col">
            <h4>Layanan Pembeli</h4>
            <ul>
                <li><a href="/checkout">Checkout Pembayaran Otomatis</a></li>
                <li><a href="/cek-pesanan">Cek Pesanan &amp; Unduh .zip</a></li>
                <li><a href="/kebijakan-privasi">Kebijakan Privasi</a></li>
                <li><a href="/syarat-ketentuan">Syarat &amp; Ketentuan</a></li>
            </ul>
        </div>

        <div class="footer-col">
            <h4>Hubungi Kami</h4>
            <ul>
                <li><a href="<?= Helpers::e($waGeneralUrl) ?>" target="_blank" rel="noopener">WhatsApp: <?= Helpers::e($waDisplay) ?></a></li>
                <li><a href="mailto:<?= Helpers::e($settings['support_email'] ?? 'halo@opkit.web.id') ?>"><?= Helpers::e($settings['support_email'] ?? 'halo@opkit.web.id') ?></a></li>
                <li>Domain Resmi: <strong><?= Helpers::e($brandDomain) ?></strong></li>
            </ul>
        </div>
    </div>
    <div class="container footer-bottom">
        <span>&copy; <?= date('Y') ?> <?= Helpers::e($brandName) ?> (<?= Helpers::e($brandDomain) ?>). Hak cipta dilindungi.</span>
        <span>Laravel 12 Ready &bull; Kompatibel cPanel PHP 8.2+ &amp; MySQL/MariaDB</span>
    </div>
</footer>

<!-- Floating WhatsApp Direct Chat Widget -->
<div class="wa-widget" data-wa-widget>
    <div class="wa-popup" data-wa-popup hidden>
        <div class="wa-popup-header">
            <div>
                <strong>Chat Langsung WhatsApp</strong>
                <small>Admin <?= Helpers::e($brandName) ?> &bull; Respon Cepat</small>
            </div>
            <button type="button" class="wa-close" data-wa-toggle aria-label="Tutup">&times;</button>
        </div>
        <div class="wa-popup-body">
            <p class="wa-greeting">Halo Bapak/Ibu Operator! Pilih topik atau langsung tulis pesan ke WhatsApp kami:</p>
            <div class="wa-quick-list">
                <a target="_blank" rel="noopener" href="<?= Helpers::e($demoUrl) ?>" class="wa-quick-demo">🚀 Coba Live Demo Langsung (demo.opkit.web.id)</a>
                <a target="_blank" rel="noopener" href="<?= Helpers::e(Helpers::whatsappUrl($waPhone, 'Halo Admin OpKit, saya ingin konsultasi Paket Gratis + Modul Add-on & Tema untuk sekolah kami.')) ?>">Konsultasi Paket, Tema &amp; Add-on</a>
                <a target="_blank" rel="noopener" href="<?= Helpers::e(Helpers::whatsappUrl($waPhone, 'Halo Admin OpKit, sekolah kami memakai RDM. Bagaimana cara integrasi Siswa & Buku Induk RDM?')) ?>">Tanya Integrasi RDM</a>
                <a target="_blank" rel="noopener" href="<?= Helpers::e(Helpers::whatsappUrl($waPhone, 'Halo Admin OpKit, saya butuh bantuan pemasangan di hosting cPanel / Domainesia.')) ?>">Bantuan Hosting cPanel</a>
            </div>
        </div>
        <div class="wa-popup-footer">
            <a class="btn btn-wa btn-block" target="_blank" rel="noopener" href="<?= Helpers::e($waGeneralUrl) ?>">
                <?= Helpers::iconSvg('whatsapp', 'icon-sm') ?>
                Mulai Chat di WhatsApp
            </a>
        </div>
    </div>
    <button type="button" class="wa-fab" data-wa-toggle aria-label="Chat WhatsApp Langsung">
        <?= Helpers::iconSvg('whatsapp', 'icon-md') ?>
        <span>Chat WA</span>
    </button>
</div>

<script src="<?= Helpers::e(Helpers::asset('/assets/js/app.js')) ?>"></script>
</body>
</html>
