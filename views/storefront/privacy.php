<?php

use OpKit\Helpers;

$brandName = $settings['brand_name'] ?? 'Operator Kit';
$brandDomain = $settings['brand_domain'] ?? 'opkit.web.id';
$supportEmail = $settings['support_email'] ?? 'halo@opkit.web.id';
$waDisplay = $settings['whatsapp_display'] ?? '+62 812-3456-7890';
$waUrl = Helpers::whatsappUrl($settings['whatsapp_number'] ?? '6281234567890', 'Halo Admin ' . $brandName . ', saya ingin bertanya mengenai Kebijakan Privasi.');
?>

<section class="page-hero">
    <div class="container">
        <div class="breadcrumb"><a href="/">Beranda</a> &rsaquo; Kebijakan Privasi</div>
        <h1>Kebijakan Privasi</h1>
        <p>Terakhir diperbarui: <?= date('d F Y') ?> &bull; Berlaku untuk seluruh layanan di <strong><?= Helpers::e($brandDomain) ?></strong></p>
    </div>
</section>

<section class="section-sm">
    <div class="container container-narrow">
        <div class="card-panel legal-doc">
            <p>
                <strong><?= Helpers::e($brandName) ?></strong> (<strong><?= Helpers::e($brandDomain) ?></strong>) menghormati privasi setiap pengunjung, operator sekolah/madrasah, dan pembeli aplikasi kami. Kebijakan Privasi ini menjelaskan bagaimana kami mengumpulkan, menggunakan, menyimpan, dan melindungi informasi pribadi Anda saat mengakses website, masuk dengan akun Email maupun <strong>Google Sign-In</strong>, serta melakukan pembelian produk digital kami.
            </p>

            <h2>1. Informasi yang Kami Kumpulkan</h2>
            <ul class="legal-list">
                <li><strong>Informasi Akun (Login Email / Google OAuth):</strong> Nama lengkap, alamat email, foto profil (jika masuk dengan Google), dan ID akun Google. Untuk login Google, kami hanya meminta izin akses dasar (<code>openid</code>, <code>email</code>, dan <code>profile</code>) dan tidak pernah mengakses Gmail, Drive, Kontak, atau data pribadi Google Anda lainnya.</li>
                <li><strong>Informasi Pemesanan &amp; Lisensi:</strong> Nama sekolah/madrasah, nomor WhatsApp, domain website sekolah (opsional), daftar paket/modul yang dibeli, serta kode lisensi (<em>License Key</em>).</li>
                <li><strong>Informasi Transaksi Pembayaran:</strong> Metode pembayaran (QRIS, GoPay, DANA), nomor referensi transaksi, nominal, dan status pembayaran dari mitra payment gateway (Tripay / Midtrans). Kami tidak pernah menyimpan PIN e-Wallet, nomor kartu, maupun kata sandi perbankan Anda.</li>
                <li><strong>Informasi Teknis Lisensi:</strong> Domain instalasi dan versi aplikasi saat website sekolah Anda menghubungi endpoint validasi lisensi (<code>/api/v1/check</code>) untuk pengecekan pembaruan modul.</li>
            </ul>

            <h2>2. Penggunaan Informasi</h2>
            <p>Data yang dikumpulkan digunakan semata-mata untuk:</p>
            <ul class="legal-list">
                <li>Mempermudah proses login dan pengisian otomatis saat checkout di <?= Helpers::e($brandDomain) ?>.</li>
                <li>Memproses pembayaran otomatis (QRIS, GoPay, DANA) dan mengonfirmasi status pesanan secara real-time.</li>
                <li>Menerbitkan <em>License Key</em> resmi dan menyediakan akses unduhan file paket/modul <code>.zip</code> di halaman pesanan maupun dashboard Akun Pembeli.</li>
                <li>Memberikan layanan bantuan instalasi, pembaruan modul, serta dukungan teknis melalui WhatsApp atau email.</li>
            </ul>

            <h2>3. Pembagian Data dengan Pihak Ketiga</h2>
            <p>
                Kami <strong>tidak menjual, menyewakan, atau memperdagangkan</strong> data pribadi Anda kepada pihak mana pun. Data transaksi minimum (nama, email, nomor HP, dan rincian tagihan) hanya dikirimkan secara terenkripsi kepada penyedia layanan pembayaran resmi (seperti <strong>Tripay</strong> atau <strong>Midtrans</strong>) guna memproses transaksi QRIS, GoPay, dan DANA Anda.
            </p>

            <h2>4. Penyimpanan &amp; Keamanan Data</h2>
            <p>
                Seluruh komunikasi website dilindungi enkripsi HTTPS (SSL/TLS). Kata sandi akun disimpan dalam bentuk hash terenkripsi satu arah (<code>password_hash</code>), sedangkan file paket produk disimpan pada direktori terlindungi yang tidak dapat diakses secara publik tanpa otorisasi pesanan yang sah.
            </p>

            <h2>5. Cookie &amp; Sesi</h2>
            <p>
                Kami menggunakan cookie sesi standar untuk menjaga status login akun pembeli, keamanan formulir (token CSRF), dan kelancaran proses checkout. Kami tidak menggunakan cookie pelacakan iklan pihak ketiga.
            </p>

            <h2>6. Hak Pengguna &amp; Penghapusan Data</h2>
            <p>
                Anda berhak mengakses, memperbarui profil sekolah/kontak melalui halaman <a href="/akun">Akun Saya</a>, atau meminta penghapusan data akun Anda kapan saja dengan menghubungi kami melalui email resmi di bawah ini.
            </p>

            <h2>7. Hubungi Kami</h2>
            <p>Jika Anda memiliki pertanyaan terkait Kebijakan Privasi atau pengelolaan data pribadi di <strong><?= Helpers::e($brandDomain) ?></strong>, silakan hubungi kami:</p>
            <ul class="legal-list">
                <li><strong>Email:</strong> <a href="mailto:<?= Helpers::e($supportEmail) ?>"><?= Helpers::e($supportEmail) ?></a></li>
                <li><strong>WhatsApp:</strong> <a href="<?= Helpers::e($waUrl) ?>" target="_blank" rel="noopener"><?= Helpers::e($waDisplay) ?></a></li>
                <li><strong>Website:</strong> <a href="https://<?= Helpers::e($brandDomain) ?>">https://<?= Helpers::e($brandDomain) ?></a></li>
            </ul>
        </div>
    </div>
</section>
