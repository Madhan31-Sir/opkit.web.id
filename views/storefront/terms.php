<?php

use OpKit\Helpers;

$brandName = $settings['brand_name'] ?? 'Operator Kit';
$brandDomain = $settings['brand_domain'] ?? 'opkit.web.id';
$supportEmail = $settings['support_email'] ?? 'halo@opkit.web.id';
$waDisplay = $settings['whatsapp_display'] ?? '+62 812-3456-7890';
$waUrl = Helpers::whatsappUrl($settings['whatsapp_number'] ?? '6281234567890', 'Halo Admin ' . $brandName . ', saya ingin bertanya mengenai Syarat & Ketentuan.');
?>

<section class="page-hero">
    <div class="container">
        <div class="breadcrumb"><a href="/">Beranda</a> &rsaquo; Syarat &amp; Ketentuan</div>
        <h1>Syarat &amp; Ketentuan Layanan</h1>
        <p>Terakhir diperbarui: <?= date('d F Y') ?> &bull; Berlaku untuk pembelian &amp; penggunaan produk di <strong><?= Helpers::e($brandDomain) ?></strong></p>
    </div>
</section>

<section class="section-sm">
    <div class="container container-narrow">
        <div class="card-panel legal-doc">
            <p>
                Dengan mengakses website <strong><?= Helpers::e($brandName) ?></strong> (<strong><?= Helpers::e($brandDomain) ?></strong>), membuat akun, atau melakukan pembelian produk digital (Paket Dasar Website Sekolah / Madrasah beserta Modul Add-on), Anda menyatakan telah membaca, memahami, dan menyetujui seluruh Syarat &amp; Ketentuan berikut ini.
            </p>

            <h2>1. Deskripsi Produk Digital</h2>
            <p>
                <?= Helpers::e($brandName) ?> menyediakan aplikasi web Sistem Informasi Sekolah / Madrasah berbasis Laravel (<em>Paket Dasar Beli Putus</em>) serta modul ekstensi berbayar (<em>Add-on Modular</em>) yang dikirimkan dalam bentuk file arsip digital (<code>.zip</code>) dan <em>License Key</em>.
            </p>

            <h2>2. Lisensi &amp; Hak Penggunaan</h2>
            <ul class="legal-list">
                <li><strong>Sistem Beli Putus:</strong> Setiap pembelian Paket Dasar maupun Modul Add-on berlaku sekali bayar tanpa biaya langganan bulanan dari <?= Helpers::e($brandName) ?>.</li>
                <li><strong>Cakupan Lisensi:</strong> 1 (satu) <em>License Key</em> berlaku untuk 1 (satu) domain website sekolah/madrasah resmi. Jika sekolah berganti domain, pemindahan domain dapat dibantu melalui layanan support WhatsApp resmi kami.</li>
                <li><strong>Larangan Redistribusi:</strong> Pembeli dilarang menjual kembali, membagikan ulang secara gratis/publik, atau mendistribusikan source code dan file modul <code>.zip</code> kepada pihak lain di luar sekolah/instansi pemegang lisensi.</li>
            </ul>

            <h2>3. Pembelian, Pembayaran &amp; Pengiriman</h2>
            <ul class="legal-list">
                <li>Pembayaran dilakukan secara otomatis melalui metode yang tersedia di halaman checkout (QRIS, GoPay, DANA) melalui mitra payment gateway resmi.</li>
                <li>Segera setelah status pembayaran terverifikasi <strong>LUNAS (PAID)</strong>, <em>License Key</em> dan tombol unduhan paket <code>.zip</code> aktif secara otomatis di halaman pesanan dan dashboard <a href="/akun">Akun Pembeli</a>.</li>
                <li>Pembeli bertanggung jawab menyiapkan domain serta layanan hosting (minimal PHP 8.2+ &amp; MySQL/MariaDB seperti cPanel DomaiNesia) secara mandiri.</li>
            </ul>

            <h2>4. Kebijakan Pengembalian Dana (Refund)</h2>
            <p>
                Karena produk yang dijual berupa perangkat lunak digital yang dapat langsung diunduh beserta kode lisensi setelah pembayaran lunas, transaksi yang sudah berstatus <strong>LUNAS</strong> dan file/lisensinya telah diterbitkan pada prinsipnya <strong>tidak dapat dibatalkan atau diuangkan kembali</strong>. Namun, apabila terjadi kendala teknis pemasangan pada server yang memenuhi spesifikasi (PHP 8.2+ &amp; MySQL/MariaDB), tim kami berkomitmen memberikan bantuan teknis hingga aplikasi berjalan baik.
            </p>

            <h2>5. Pembaruan &amp; Dukungan Teknis</h2>
            <p>
                Pemegang lisensi aktif berhak mengunduh pembaruan perbaikan bug pada versi mayor yang sama melalui halaman <a href="/akun">Akun Saya</a> atau fitur <em>Lisensi &amp; Update</em>. Dukungan teknis dasar (panduan Web Installer, aktivasi lisensi, dan pemasangan modul add-on) tersedia melalui WhatsApp dan email support kami.
            </p>

            <h2>6. Perubahan Syarat &amp; Ketentuan</h2>
            <p>
                <?= Helpers::e($brandName) ?> dapat memperbarui Syarat &amp; Ketentuan ini sewaktu-waktu sesuai perkembangan layanan. Versi terbaru akan selalu ditampilkan di halaman ini.
            </p>

            <h2>7. Kontak Resmi</h2>
            <ul class="legal-list">
                <li><strong>Email:</strong> <a href="mailto:<?= Helpers::e($supportEmail) ?>"><?= Helpers::e($supportEmail) ?></a></li>
                <li><strong>WhatsApp:</strong> <a href="<?= Helpers::e($waUrl) ?>" target="_blank" rel="noopener"><?= Helpers::e($waDisplay) ?></a></li>
                <li><strong>Website:</strong> <a href="https://<?= Helpers::e($brandDomain) ?>">https://<?= Helpers::e($brandDomain) ?></a></li>
            </ul>
        </div>
    </div>
</section>
