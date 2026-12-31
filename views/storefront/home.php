<?php

use OpKit\Helpers;

$waPhone = $settings['whatsapp_number'] ?? '6281234567890';
$waDemoUrl = Helpers::whatsappUrl($waPhone, 'Halo Admin Operator Kit (opkit.web.id), saya ingin bertanya tentang Paket Gratis, Tema Premium, & Add-on SekolahSite.');
$demoUrl = rtrim((string) ($settings['demo_url'] ?? 'https://demo.opkit.web.id'), '/');
if ($demoUrl === '') {
    $demoUrl = 'https://demo.opkit.web.id';
}

$siswaGuruMod = null;
foreach ($addonModules as $am) {
    if ($am['module_key'] === 'siswa_guru') {
        $siswaGuruMod = $am;
        break;
    }
}

$bundleThemeMod = null;
$singleThemeMods = [];
foreach ($themeModules as $tm) {
    if ($tm['module_key'] === 'tema_premium') {
        $bundleThemeMod = $tm;
    } else {
        $singleThemeMods[] = $tm;
    }
}

$addonCount = count($addonModules);
$totalThemeCount = 1 + count($singleThemeMods);
$demoThemeSlugMap = [
    'tema_klasik' => 'klasik',
    'tema_minimalis' => 'minimalis',
    'tema_futuristik' => 'futuristik',
    'tema_madani' => 'madani',
    'tema_ceria' => 'ceria',
];
?>

<!-- HERO SECTION -->
<section class="hero">
    <div class="container hero-grid">
        <div class="hero-copy">
            <div class="hero-pill">
                <span class="dot-live"></span>
                Paket Gratis Rp 0 &bull; <?= $addonCount ?> Add-on Modular &bull; <?= $totalThemeCount ?> Tema &bull; Live Demo 24 Jam
            </div>
            <h1>Website &amp; Sistem Informasi Sekolah / Madrasah <span class="text-gradient">Mulai Gratis, Tambah Fitur 1-Klik</span></h1>
            <p class="hero-lead">
                Pasang langsung <strong>Paket Gratis</strong> (Profil Sekolah, <strong>Berita</strong>, <strong>Prestasi</strong>, &amp; Tema Nusantara Modern) di cPanel DomaiNesia atau laptop Windows. Ingin <strong>Siswa/Guru+RDM, PPDB Online, Ujian CBT Fullscreen, Perpustakaan Digital, Sarpras, Supervisi Guru, Kartu Identitas, Studio Pas Foto AI, Buku Induk, Persuratan, Roster, Customize Navbar,</strong> atau <strong>Tema Madani Pastel &amp; Ceria Taktil</strong>? Coba langsung di Live Demo lalu pasang 1-klik dengan <strong>License Key Resmi</strong>!
            </p>

            <div class="hero-cta">
                <a href="<?= Helpers::e($demoUrl) ?>" target="_blank" rel="noopener" class="btn btn-demo btn-lg">
                    <?= Helpers::iconSvg('play', 'icon-sm') ?>
                    Coba Live Demo
                </a>
                <a href="<?= !empty($freeWinModule) ? '/download-gratis/' . Helpers::e($freeWinModule['slug']) : ($freeModule ? '/download-gratis/' . Helpers::e($freeModule['slug']) : '/download-gratis') ?>" class="btn btn-primary btn-lg">
                    <?= Helpers::iconSvg('download', 'icon-sm') ?>
                    Unduh Gratis (.exe)
                </a>
                <a href="<?= $freeModule ? '/download-gratis/' . Helpers::e($freeModule['slug']) : '/download-gratis' ?>" class="btn btn-outline btn-lg">
                    Paket Hosting (.zip)
                </a>
                <a href="<?= Helpers::e($waDemoUrl) ?>" target="_blank" rel="noopener" class="btn btn-wa btn-lg">
                    <?= Helpers::iconSvg('whatsapp', 'icon-sm') ?>
                    Chat WA
                </a>
            </div>

            <div class="hero-trust">
                <div class="trust-item">
                    <strong>Live Demo Interaktif</strong>
                    <span>Coba semua <?= $totalThemeCount ?> Tema &amp; <?= $addonCount ?> Add-on tanpa daftar</span>
                </div>
                <div class="trust-sep"></div>
                <div class="trust-item">
                    <strong>Pasang Add-on 1-Klik</strong>
                    <span>Terverifikasi License Key (1 Lisensi = 1 Domain)</span>
                </div>
                <div class="trust-sep"></div>
                <div class="trust-item">
                    <strong>Bayar Otomatis 24/7</strong>
                    <span>QRIS &bull; GoPay &bull; DANA (Beli Putus)</span>
                </div>
            </div>
        </div>

        <!-- INTERACTIVE PRODUCT PREVIEW MOCKUP -->
        <div class="hero-visual">
            <div class="browser-frame">
                <div class="browser-bar">
                    <div class="browser-dots"><span></span><span></span><span></span></div>
                    <a href="<?= Helpers::e($demoUrl) ?>" target="_blank" rel="noopener" class="browser-url browser-url-live" title="Buka Live Demo SekolahSite">
                        <span class="dot-live-sm"></span>demo.opkit.web.id &nearr;
                    </a>
                    <div class="preview-tabs" role="tablist">
                        <button type="button" class="preview-tab active" data-preview-tab="profil">Profil Publik</button>
                        <button type="button" class="preview-tab" data-preview-tab="admin">Panel Admin</button>
                        <button type="button" class="preview-tab" data-preview-tab="studio">Add-on Baru</button>
                    </div>
                </div>

                <!-- Tab 1: Website Profil Publik -->
                <div class="preview-pane active" data-preview-pane="profil">
                    <div class="mock-hero-banner">
                        <span class="mock-chip">Paket Gratis (Nusantara Modern) &bull; +<?= max(0, $totalThemeCount - 1) ?> Tema Premium</span>
                        <h3>Madrasah / Sekolah Unggul Berkarakter Digital</h3>
                        <p>Berita SEO, Prestasi Siswa, PPDB Online, Perpustakaan Digital, Portal CBT, &amp; Customize Navbar Publik.</p>
                        <div class="mock-search">
                            <span>Live Search</span> berita kegiatan, katalog buku &amp; prestasi siswa secara instan...
                        </div>
                    </div>
                    <div class="mock-stats-row">
                        <div class="mock-stat"><strong>A</strong><small>Akreditasi</small></div>
                        <div class="mock-stat"><strong>Gratis</strong><small>Paket Dasar</small></div>
                        <div class="mock-stat"><strong><?= $addonCount ?></strong><small>Modul Add-on</small></div>
                        <div class="mock-stat"><strong><?= $totalThemeCount ?></strong><small>Pilihan Tema</small></div>
                    </div>
                    <div class="mock-cards-2">
                        <div class="mock-mini-card">
                            <span class="tag-emerald">Live Demo Aktif</span>
                            <strong>Ganti <?= $totalThemeCount ?> Tema Langsung di Browser</strong>
                            <small>Termasuk Madani Pastel &amp; Ceria Taktil</small>
                        </div>
                        <div class="mock-mini-card">
                            <span class="tag-indigo">Lisensi 1-Klik</span>
                            <strong>Aktivasi Key &rarr; Pasang Add-on Instan</strong>
                            <small>Otomatis terikat 1 domain &amp; migrasi DB</small>
                        </div>
                    </div>
                </div>

                <!-- Tab 2: Panel Admin Terpadu -->
                <div class="preview-pane" data-preview-pane="admin">
                    <div class="mock-admin-layout">
                        <div class="mock-sidebar">
                            <div class="mock-nav-item active">Berita &amp; Prestasi</div>
                            <div class="mock-nav-item">Pengaturan Tema</div>
                            <div class="mock-nav-item">Lisensi &amp; Update</div>
                            <div class="mock-nav-sep">13 ADD-ON MODULAR</div>
                            <div class="mock-nav-item">Siswa, Guru &amp; RDM</div>
                            <div class="mock-nav-item">PPDB &amp; Ujian CBT</div>
                            <div class="mock-nav-item">Perpus &amp; Sarpras</div>
                            <div class="mock-nav-item">Supervisi &amp; Kartu AI</div>
                        </div>
                        <div class="mock-admin-body">
                            <div class="mock-admin-head">
                                <strong>Panel Admin + Hak Akses Add-on per Akun</strong>
                                <span class="badge-mini">1-Klik Demo</span>
                            </div>
                            <div class="mock-action-list">
                                <div class="mock-action-row">
                                    <span>Aktivasi <code>OPKIT-XXXX-XXXX</code></span>
                                    <span class="pill-ok">1 Domain</span>
                                </div>
                                <div class="mock-action-row">
                                    <span>Pasang: <code>PPDB + Ujian CBT Fullscreen</code></span>
                                    <span class="pill-blue">Baru</span>
                                </div>
                                <div class="mock-action-row">
                                    <span>Pasang: <code>Supervisi Guru + Perpustakaan</code></span>
                                    <span class="pill-ok">PDF/Excel</span>
                                </div>
                                <div class="mock-action-row">
                                    <span>Atur Add-on aktif per akun WKM</span>
                                    <span class="pill-ok">Multi-Role</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Tab 3: Sorotan Add-on Baru & Studio -->
                <div class="preview-pane" data-preview-pane="studio">
                    <div class="mock-kiosk">
                        <div class="mock-kiosk-top">
                            <div>
                                <span class="kiosk-live">● EKOSISTEM LENGKAP SEKOLAH DIGITAL</span>
                                <h4>CBT, PPDB, Supervisi, Perpustakaan &amp; Studio Foto AI</h4>
                            </div>
                            <div class="kiosk-weather"><?= $addonCount ?> Add-on</div>
                        </div>
                        <div class="mock-kiosk-grid">
                            <div class="kiosk-box">
                                <small>Ujian Online (CBT) + Fullscreen</small>
                                <div class="kiosk-bar"><span style="width:100%"></span></div>
                                <em>Login NISN, Filter Kelas Target &amp; Token</em>
                            </div>
                            <div class="kiosk-box">
                                <small>PPDB Online &amp; Perpustakaan Digital</small>
                                <div class="kiosk-bar"><span style="width:100%"></span></div>
                                <em>Portal Publik, E-Book PDF &amp; Cek Status</em>
                            </div>
                            <div class="kiosk-box">
                                <small>Supervisi Guru &amp; Sarana Prasarana</small>
                                <div class="kiosk-bar"><span style="width:96%"></span></div>
                                <em>Rubrik 20 Indikator, PDF Resmi &amp; KIB Excel</em>
                            </div>
                            <div class="kiosk-box">
                                <small>Kartu Identitas &amp; Pas Foto AI Batch</small>
                                <div class="kiosk-bar"><span style="width:100%"></span></div>
                                <em>Drag &amp; Drop CR-80, BRIA/BEN2 &amp; Kuas Manual</em>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- LIVE DEMO INTERAKTIF SECTION -->
<section class="section demo-section" id="live-demo">
    <div class="container">
        <div class="demo-showcase-card">
            <div class="demo-showcase-top">
                <div class="demo-showcase-copy">
                    <span class="demo-eyebrow">
                        <span class="dot-live"></span>
                        LIVE DEMO INTERAKTIF &bull; BUKA LANGSUNG TANPA DAFTAR
                    </span>
                    <h2>Uji Sendiri Seluruh <?= $totalThemeCount ?> Tema &amp; <?= $addonCount ?> Add-on di <code>demo.opkit.web.id</code></h2>
                    <p>
                        Buktikan langsung kecepatan dan kemudahan <strong>SekolahSite</strong> sebelum membeli! Dilengkapi data sekolah contoh (<em>MIN 1 Nusantara Unggul</em>), tombol <strong>Login 1-Klik</strong> untuk peran Administrator &amp; WKM, serta switcher 6 tema langsung di beranda publik.
                    </p>
                    <div class="demo-cta-row">
                        <a href="<?= Helpers::e($demoUrl) ?>" target="_blank" rel="noopener" class="btn btn-white btn-lg">
                            <?= Helpers::iconSvg('external-link', 'icon-sm') ?>
                            Buka Website Demo
                        </a>
                        <a href="<?= Helpers::e($demoUrl) ?>/login" target="_blank" rel="noopener" class="btn btn-primary btn-lg">
                            <?= Helpers::iconSvg('key', 'icon-sm') ?>
                            Login Admin 1-Klik
                        </a>
                    </div>
                    <div class="demo-limits-note">
                        <strong>Catatan Mode Demo:</strong> Data direset berkala &amp; dibatasi wajar agar server tetap cepat (maks. 10 siswa contoh, 5 guru, Studio Pas Foto AI maks. 2 foto/proses, cetak maks. 4 kartu/PDF, maks. 5 soal CBT). Versi penuh <strong>tanpa batasan</strong>!
                    </div>
                </div>

                <div class="demo-portal-grid">
                    <a href="<?= Helpers::e($demoUrl) ?>/login" target="_blank" rel="noopener" class="demo-portal-card">
                        <div class="demo-portal-head">
                            <span class="demo-portal-icon"><?= Helpers::iconSvg('user-cog', 'icon-sm') ?></span>
                            <span class="demo-portal-badge">1-Klik Login</span>
                        </div>
                        <h3>Panel Admin &amp; Multi-Role WKM</h3>
                        <p>Coba peran <strong>Administrator (Semua Add-on)</strong>, <strong>WKM Kurikulum</strong>, &amp; <strong>WKM HUMAS</strong> langsung dari halaman <code>/login</code> (sandi: <code>demo1234</code>).</p>
                        <span class="demo-portal-link">Buka /login &rarr;</span>
                    </a>

                    <a href="<?= Helpers::e($demoUrl) ?>/ujian" target="_blank" rel="noopener" class="demo-portal-card">
                        <div class="demo-portal-head">
                            <span class="demo-portal-icon"><?= Helpers::iconSvg('laptop', 'icon-sm') ?></span>
                            <span class="demo-portal-badge">CBT Fullscreen</span>
                        </div>
                        <h3>Portal Ujian Online Siswa</h3>
                        <p>Uji masuk CBT menggunakan Token <code>DEMO26</code> &amp; NISN <code>0140000001</code> — nama, kelas, timer, &amp; proteksi layar penuh aktif otomatis.</p>
                        <span class="demo-portal-link">Buka /ujian &rarr;</span>
                    </a>

                    <a href="<?= Helpers::e($demoUrl) ?>/ppdb" target="_blank" rel="noopener" class="demo-portal-card">
                        <div class="demo-portal-head">
                            <span class="demo-portal-icon"><?= Helpers::iconSvg('user-plus', 'icon-sm') ?></span>
                            <span class="demo-portal-badge">Layanan Publik</span>
                        </div>
                        <h3>Portal PPDB Online</h3>
                        <p>Coba formulir pendaftaran siswa baru online, cek kuota jalur pendaftaran, serta fitur cek status kelulusan mandiri.</p>
                        <span class="demo-portal-link">Buka /ppdb &rarr;</span>
                    </a>

                    <a href="<?= Helpers::e($demoUrl) ?>/perpustakaan" target="_blank" rel="noopener" class="demo-portal-card">
                        <div class="demo-portal-head">
                            <span class="demo-portal-icon"><?= Helpers::iconSvg('book-open', 'icon-sm') ?></span>
                            <span class="demo-portal-badge">E-Book &amp; Katalog</span>
                        </div>
                        <h3>Perpustakaan Digital Publik</h3>
                        <p>Jelajahi katalog buku cetak &amp; E-Book PDF sekolah dengan filter kategori dan pencarian judul secara real-time.</p>
                        <span class="demo-portal-link">Buka /perpustakaan &rarr;</span>
                    </a>
                </div>
            </div>

            <div class="demo-theme-bar">
                <span class="demo-theme-label">Pratinjau Instan <?= $totalThemeCount ?> Tema Publik:</span>
                <div class="demo-theme-pills">
                    <a href="<?= Helpers::e($demoUrl) ?>/?theme=modern" target="_blank" rel="noopener" class="demo-theme-pill">Nusantara Modern (Gratis)</a>
                    <a href="<?= Helpers::e($demoUrl) ?>/?theme=madani" target="_blank" rel="noopener" class="demo-theme-pill pill-new">Madani Pastel &bull; Baru</a>
                    <a href="<?= Helpers::e($demoUrl) ?>/?theme=ceria" target="_blank" rel="noopener" class="demo-theme-pill pill-new">Ceria Taktil &bull; Baru</a>
                    <a href="<?= Helpers::e($demoUrl) ?>/?theme=klasik" target="_blank" rel="noopener" class="demo-theme-pill">Akademik Heritage</a>
                    <a href="<?= Helpers::e($demoUrl) ?>/?theme=minimalis" target="_blank" rel="noopener" class="demo-theme-pill">Editorial Bento</a>
                    <a href="<?= Helpers::e($demoUrl) ?>/?theme=futuristik" target="_blank" rel="noopener" class="demo-theme-pill">EduTech Aurora</a>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- PAKET GRATIS VS EKOSISTEM ADD-ON -->
<section class="section section-muted" id="edisi-gratis">
    <div class="container">
        <div class="section-head center">
            <span class="eyebrow">Mulai Gratis &bull; Bayar Hanya Fitur yang Dibutuhkan</span>
            <h2>Paket Gratis Sudah Siap Online, Tambah Fitur Kapan Saja</h2>
            <p>Sekolah langsung bisa memiliki website resmi lengkap dengan Berita &amp; Prestasi secara gratis, lalu menambahkan modul administrasi satu per satu tanpa install ulang.</p>
        </div>

        <div class="compare-grid">
            <!-- Kartu Paket Gratis -->
            <article class="compare-card compare-free">
                <div class="compare-head">
                    <span class="badge badge-soft">PAKET GRATIS &bull; RP 0 SELAMANYA</span>
                    <h3>Paket Gratis SekolahSite</h3>
                    <p>Website resmi sekolah yang langsung siap online di cPanel DomaiNesia maupun diuji di laptop Windows.</p>
                    <div class="compare-price">
                        <strong>Rp 0</strong>
                        <small>Unduh langsung &bull; <code><?= Helpers::e($freeModule['recommended_zip'] ?? 'paket-gratis-v1.0.0.zip') ?></code></small>
                    </div>
                </div>

                <ul class="check-list">
                    <li>Halaman Publik profesional dengan <strong>Tema Nusantara Modern</strong> + Live Search</li>
                    <li><strong>Manajemen Berita SEO-Friendly</strong> (editor rapi, gambar sampul, slug otomatis)</li>
                    <li><strong>Manajemen Prestasi Siswa &amp; Sekolah</strong> tampil otomatis di beranda</li>
                    <li><strong>Pengaturan Website lengkap:</strong> Akreditasi, Program Unggulan, Fasilitas, Visi-Misi, Pimpinan, PPDB, Ticker, Testimoni, &amp; WA</li>
                    <li><strong>Web Installer (`/install`)</strong> tanpa setting <code>/public</code> + <strong><code>JALANKAN-LOKAL.bat</code></strong></li>
                    <li>Menu <strong>Lisensi &amp; Update</strong> untuk memasang Add-on &amp; Tema Premium 1-klik</li>
                </ul>

                <div class="compare-foot">
                    <?php if (!empty($freeWinModule)): ?>
                        <a href="/download-gratis/<?= Helpers::e($freeWinModule['slug']) ?>" class="btn btn-primary btn-block btn-lg">
                            <?= Helpers::iconSvg('download', 'icon-sm') ?>
                            Unduh Installer Windows (.exe — Tanpa XAMPP)
                        </a>
                        <a href="<?= $freeModule ? '/download-gratis/' . Helpers::e($freeModule['slug']) : '/download-gratis' ?>" class="btn btn-outline btn-block btn-sm" style="margin-top:8px;">
                            Atau Unduh Paket Hosting cPanel (.zip)
                        </a>
                    <?php else: ?>
                        <a href="<?= $freeModule ? '/download-gratis/' . Helpers::e($freeModule['slug']) : '/download-gratis' ?>" class="btn btn-primary btn-block btn-lg">
                            <?= Helpers::iconSvg('download', 'icon-sm') ?>
                            Unduh Paket Gratis Sekarang
                        </a>
                    <?php endif; ?>
                    <?php
                    $totalFreeDl = (int) ($freeModule['download_count'] ?? 0) + (int) ($freeWinModule['download_count'] ?? 0);
                    if ($totalFreeDl > 0):
                    ?>
                        <small class="dl-counter">Telah diunduh <?= number_format($totalFreeDl) ?> kali</small>
                    <?php endif; ?>
                </div>
            </article>

            <!-- Kartu Add-on Utama / Modular Terproteksi -->
            <article class="compare-card compare-pro">
                <div class="compare-head">
                    <span class="badge badge-primary">ADD-ON MODULAR &bull; LISENSI 1 DOMAIN</span>
                    <h3>Rakit Fitur Sesuai Kebutuhan Sekolah</h3>
                    <p>Beli putus modul yang benar-benar dipakai. Setiap pembelian otomatis menerbitkan <strong>License Key resmi</strong> yang bisa dipasang 1-klik langsung dari panel admin!</p>
                    <div class="compare-price">
                        <strong>Mulai <?= Helpers::rupiah(125000) ?></strong>
                        <small>Beli putus sekali bayar &bull; Bisa tambah modul kapan saja ke License Key yang sama</small>
                    </div>
                </div>

                <ul class="check-list">
                    <li><strong>Manajemen Siswa, Guru &amp; Tendik (+ RDM):</strong> Data lengkap, Siswa Sementara, Excel, &amp; Sinkron RDM URL Proktor / MySQL</li>
                    <li><strong>PPDB Online, Ujian Online (CBT Fullscreen), &amp; Perpustakaan Digital:</strong> Portal layanan publik &amp; siswa lengkap</li>
                    <li><strong>Supervisi Akademik Guru, Sarana &amp; Prasarana, serta Customize Navbar Publik:</strong> Administrasi &amp; navigasi makin tertib</li>
                    <li><strong>Studio Kartu Identitas &amp; Studio Pas Foto AI:</strong> Desain drag &amp; drop CR-80 + hapus background massal di browser</li>
                    <li><strong>Buku Induk Siswa, Persuratan .docx, Roster Pelajaran, &amp; Akun Multi-Role WKM</strong> (bebas pilih add-on per akun)</li>
                    <li><strong><?= max(0, $totalThemeCount - 1) ?> Tema Premium + Terproteksi 1 Lisensi = 1 Domain:</strong> Aman, resmi, dan bebas ganti domain lewat admin</li>
                </ul>

                <div class="compare-foot">
                    <?php if ($siswaGuruMod): ?>
                        <a href="/checkout?modules=<?= (int) $siswaGuruMod['id'] ?>" class="btn btn-emerald btn-block btn-lg">
                            Beli Modul Siswa, Guru &amp; Tendik (<?= Helpers::rupiah($siswaGuruMod['price']) ?>) &rarr;
                        </a>
                    <?php endif; ?>
                    <a href="#harga" class="btn btn-outline btn-block btn-sm" style="margin-top:8px;">
                        Atau Rakit Beberapa Add-on di Kalkulator &darr;
                    </a>
                </div>
            </article>
        </div>
    </div>
</section>

<!-- ETALASE 6 TEMA WEBSITE (1 GRATIS + 5 TEMA PREMIUM) -->
<section class="section" id="tema-premium">
    <div class="container">
        <div class="section-head">
            <span class="eyebrow"><?= $totalThemeCount ?> Pilihan Tema Publik &bull; Pasang 1-Klik di Paket Gratis</span>
            <h2>Pilih Tampilan Website yang Paling Cocok untuk Karakter Sekolah Anda</h2>
            <p>Paket Gratis sudah dibekali Tema <strong>Nusantara Modern</strong>. Kini tersedia juga <strong>Tema Madani Pastel</strong> &amp; <strong>Tema Ceria Taktil</strong> lengkap menu kustomisasi gambar &amp; halaman berita serasi, serta <strong>Bundel 3 Tema Premium</strong>. Klik <em>Demo</em> untuk pratinjau langsung!</p>
        </div>

        <div class="theme-showcase-grid">
            <!-- Tema Gratis Bawaan -->
            <article class="theme-card">
                <div class="theme-preview theme-prev-modern">
                    <span class="theme-tag">Bawaan Gratis</span>
                    <div class="tp-bar"></div>
                    <div class="tp-blocks"><span></span><span></span></div>
                </div>
                <div class="theme-body">
                    <h3>Nusantara Modern</h3>
                    <p>Tampilan bersih, ramah, dan serbaguna — sudah termasuk gratis di dalam Paket Gratis.</p>
                    <div class="theme-foot">
                        <strong class="text-emerald">Gratis (Included)</strong>
                        <div style="display:flex; gap:6px;">
                            <a href="<?= Helpers::e($demoUrl) ?>/?theme=modern" target="_blank" rel="noopener" class="btn btn-outline btn-xs">Demo &nearr;</a>
                            <a href="/download-gratis" class="btn btn-primary btn-xs">Unduh</a>
                        </div>
                    </div>
                </div>
            </article>

            <?php
            $themeVisualClass = [
                'tema_klasik' => 'theme-prev-klasik',
                'tema_minimalis' => 'theme-prev-bento',
                'tema_futuristik' => 'theme-prev-aurora',
                'tema_madani' => 'theme-prev-madani',
                'tema_ceria' => 'theme-prev-ceria',
            ];
            foreach ($singleThemeMods as $tm):
                $pClass = $themeVisualClass[$tm['module_key']] ?? 'theme-prev-bento';
                $demoSlug = $demoThemeSlugMap[$tm['module_key']] ?? 'modern';
            ?>
                <article class="theme-card">
                    <div class="theme-preview <?= $pClass ?>">
                        <span class="theme-tag"><?= Helpers::e($tm['badge'] ?: 'Tema Premium') ?></span>
                        <div class="tp-bar"></div>
                        <div class="tp-blocks"><span></span><span></span></div>
                    </div>
                    <div class="theme-body">
                        <h3><?= Helpers::e($tm['short_name']) ?></h3>
                        <p><?= Helpers::e($tm['summary']) ?></p>
                        <div class="theme-foot">
                            <div>
                                <?php if (!empty($tm['original_price'])): ?>
                                    <small class="price-old"><?= Helpers::rupiah($tm['original_price']) ?></small>
                                <?php endif; ?>
                                <strong><?= Helpers::rupiah($tm['price']) ?></strong>
                            </div>
                            <div style="display:flex; gap:5px; flex-wrap:wrap; justify-content:flex-end;">
                                <a href="<?= Helpers::e($demoUrl) ?>/?theme=<?= Helpers::e($demoSlug) ?>" target="_blank" rel="noopener" class="btn btn-outline btn-xs" title="Lihat pratinjau langsung tema ini">Demo &nearr;</a>
                                <a href="/checkout?modules=<?= (int) $tm['id'] ?>" class="btn btn-primary btn-xs">Beli</a>
                                <button type="button" class="btn btn-ghost btn-xs" data-select-module="<?= (int) $tm['id'] ?>" title="Tambahkan ke Kalkulator">+</button>
                            </div>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>

        <?php if ($bundleThemeMod): ?>
            <div class="bundle-banner">
                <div>
                    <span class="badge badge-primary"><?= Helpers::e($bundleThemeMod['badge'] ?: 'Bundel Hemat') ?></span>
                    <h3><?= Helpers::e($bundleThemeMod['name']) ?></h3>
                    <p><?= Helpers::e($bundleThemeMod['summary']) ?> File: <code><?= Helpers::e($bundleThemeMod['recommended_zip'] ?: 'addon-tema-premium.zip') ?></code></p>
                </div>
                <div class="bundle-banner-right">
                    <div class="bundle-price">
                        <?php if (!empty($bundleThemeMod['original_price'])): ?>
                            <span class="price-old"><?= Helpers::rupiah($bundleThemeMod['original_price']) ?></span>
                        <?php endif; ?>
                        <strong><?= Helpers::rupiah($bundleThemeMod['price']) ?></strong>
                    </div>
                    <div style="display:flex; gap:8px; flex-wrap:wrap;">
                        <a href="/checkout?modules=<?= (int) $bundleThemeMod['id'] ?>" class="btn btn-primary">Beli Bundel 3 Tema &rarr;</a>
                        <button type="button" class="btn btn-outline" data-select-module="<?= (int) $bundleThemeMod['id'] ?>">+ Kalkulator</button>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>
</section>

<!-- KATALOG <?= $addonCount ?> MODUL ADD-ON MODULAR -->
<section class="section section-muted" id="modul-addon">
    <div class="container">
        <div class="section-head">
            <span class="eyebrow"><?= $addonCount ?> Add-on Fungsional &bull; Pasang 1-Klik dengan License Key</span>
            <h2>Tambahkan Modul Administrasi &amp; Layanan Sekolah Kapan Saja</h2>
            <p>Sekolah tidak perlu membayar fitur yang belum dibutuhkan. Setiap add-on terikat ke <strong>License Key resmi</strong> Anda, sudah dapat diuji langsung di <a href="<?= Helpers::e($demoUrl) ?>" target="_blank" rel="noopener"><strong>demo.opkit.web.id</strong></a>, dan langsung terpasang 1-klik di menu <strong>Lisensi &amp; Update</strong>.</p>
        </div>

        <div class="addon-grid">
            <?php foreach ($addonModules as $addon): ?>
                <article class="addon-card">
                    <div class="addon-top">
                        <div class="icon-box icon-emerald"><?= Helpers::iconSvg($addon['icon'] ?: 'puzzle') ?></div>
                        <div class="addon-badges">
                            <?php if (!empty($addon['badge'])): ?>
                                <span class="badge badge-soft"><?= Helpers::e($addon['badge']) ?></span>
                            <?php endif; ?>
                            <span class="badge badge-ver">v<?= Helpers::e($addon['version']) ?></span>
                        </div>
                    </div>

                    <h3><?= Helpers::e($addon['name']) ?></h3>
                    <p class="addon-summary"><?= Helpers::e($addon['summary']) ?></p>

                    <?php if (!empty($addon['features'])): ?>
                        <ul class="check-list compact">
                            <?php foreach ($addon['features'] as $feat): ?>
                                <li><?= Helpers::e($feat) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>

                    <div class="addon-footer">
                        <div class="price-block">
                            <?php if (!empty($addon['original_price'])): ?>
                                <span class="price-old"><?= Helpers::rupiah($addon['original_price']) ?></span>
                            <?php endif; ?>
                            <strong class="price-now"><?= Helpers::rupiah($addon['price']) ?></strong>
                            <small>Beli putus &bull; 1 Lisensi = 1 Domain</small>
                        </div>
                        <div class="addon-actions">
                            <a href="/checkout?modules=<?= (int) $addon['id'] ?>" class="btn btn-primary btn-sm">Beli Modul</a>
                            <button type="button" class="btn btn-outline btn-sm" data-select-module="<?= (int) $addon['id'] ?>">+ Kalkulator</button>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- KALKULATOR PAKET MODULAR & HARGA -->
<section class="section" id="harga">
    <div class="container">
        <div class="section-head center">
            <span class="eyebrow">Kalkulator Paket &amp; Pembayaran Otomatis</span>
            <h2>Rakit Add-on &amp; Tema Premium Sesuai Kebutuhan Sekolah</h2>
            <p>Centang kombinasi yang dibutuhkan. Bayar otomatis lewat <strong>QRIS, GoPay, atau DANA</strong> — <strong>License Key</strong> &amp; paket pemasangan 1-klik langsung aktif otomatis.</p>
        </div>

        <div class="configurator" data-configurator>
            <div class="config-list">
                <!-- Grup 1: Modul Add-on -->
                <div class="config-divider" style="padding-top:0;">
                    <span>1. Modul Add-on Fungsional (<?= count($addonModules) ?> modul tersedia)</span>
                    <button type="button" class="link-btn" data-select-all-addons>Pilih Semua Add-on</button>
                </div>

                <?php foreach ($addonModules as $idx => $addon): ?>
                    <label class="config-item <?= $idx === 0 ? 'config-item-core' : '' ?>">
                        <input
                            type="checkbox"
                            class="config-check"
                            value="<?= (int) $addon['id'] ?>"
                            data-name="<?= Helpers::e($addon['short_name']) ?>"
                            data-price="<?= (int) $addon['price'] ?>"
                            data-category="addon"
                            <?= $addon['module_key'] === 'siswa_guru' ? 'checked' : '' ?>
                        >
                        <div class="config-item-body">
                            <div class="config-item-head">
                                <div>
                                    <span class="badge <?= $addon['module_key'] === 'siswa_guru' ? 'badge-primary' : 'badge-soft' ?>"><?= Helpers::e($addon['badge'] ?: ('Add-on v' . $addon['version'])) ?></span>
                                    <h4><?= Helpers::e($addon['name']) ?></h4>
                                </div>
                                <div class="config-price">
                                    <?php if (!empty($addon['original_price'])): ?>
                                        <span class="price-old"><?= Helpers::rupiah($addon['original_price']) ?></span>
                                    <?php endif; ?>
                                    <strong><?= Helpers::rupiah($addon['price']) ?></strong>
                                </div>
                            </div>
                            <p><?= Helpers::e($addon['summary']) ?></p>
                        </div>
                    </label>
                <?php endforeach; ?>

                <!-- Grup 2: Tema Premium -->
                <?php if (!empty($themeModules)): ?>
                    <div class="config-divider">
                        <span>2. Tema Premium (<?= count($themeModules) ?> pilihan: Madani Pastel, Ceria Taktil, Satuan, &amp; Bundel 3 Tema)</span>
                    </div>
                    <?php foreach ($themeModules as $tm): ?>
                        <label class="config-item">
                            <input
                                type="checkbox"
                                class="config-check"
                                value="<?= (int) $tm['id'] ?>"
                                data-name="<?= Helpers::e($tm['short_name']) ?>"
                                data-price="<?= (int) $tm['price'] ?>"
                                data-category="theme"
                            >
                            <div class="config-item-body">
                                <div class="config-item-head">
                                    <div>
                                        <span class="badge badge-soft"><?= Helpers::e($tm['badge'] ?: 'Tema Premium') ?></span>
                                        <h4><?= Helpers::e($tm['name']) ?></h4>
                                    </div>
                                    <div class="config-price">
                                        <?php if (!empty($tm['original_price'])): ?>
                                            <span class="price-old"><?= Helpers::rupiah($tm['original_price']) ?></span>
                                        <?php endif; ?>
                                        <strong><?= Helpers::rupiah($tm['price']) ?></strong>
                                    </div>
                                </div>
                                <p><?= Helpers::e($tm['summary']) ?></p>
                            </div>
                        </label>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

            <aside class="config-summary">
                <div class="summary-card">
                    <h3>Ringkasan Pesanan Anda</h3>
                    <div class="summary-items" data-summary-items></div>
                    <div class="summary-total">
                        <span>Total Beli Putus</span>
                        <strong data-summary-total>Rp 0</strong>
                    </div>

                    <div class="summary-pay-note">
                        <div class="pay-methods-mini">
                            <span class="pay-chip">QRIS</span>
                            <span class="pay-chip">GoPay</span>
                            <span class="pay-chip">DANA</span>
                        </div>
                        <small>Verifikasi otomatis &bull; License Key &amp; katalog pasang 1-klik langsung aktif setelah bayar.</small>
                    </div>

                    <div class="summary-actions">
                        <a href="/checkout" class="btn btn-primary btn-block btn-lg" data-checkout-btn>
                            Lanjut Pembayaran Otomatis &rarr;
                        </a>
                        <a href="<?= Helpers::e($waDemoUrl) ?>" target="_blank" rel="noopener" class="btn btn-wa-outline btn-block" data-wa-order-btn>
                            <?= Helpers::iconSvg('whatsapp', 'icon-sm') ?>
                            Konsultasi / Order via WhatsApp
                        </a>
                        <a href="/download-gratis" class="btn btn-ghost btn-block btn-sm">
                            Ingin coba dulu? Unduh Paket Gratis (Rp 0)
                        </a>
                    </div>

                    <ul class="summary-guarantees">
                        <li>Sekali bayar (beli putus), bukan langganan bulanan</li>
                        <li>Lisensi resmi 1 domain &mdash; pasang add-on 1-klik tanpa install ulang</li>
                        <li>Ringan &amp; siap cPanel PHP 8.2+ (DomaiNesia, dll.)</li>
                    </ul>
                </div>
            </aside>
        </div>
    </div>
</section>

<!-- ALUR 4 LANGKAH -->
<section class="section section-dark" id="alur">
    <div class="container">
        <div class="section-head center light">
            <span class="eyebrow eyebrow-light">Semudah 1-2-3-4</span>
            <h2>Mulai Gratis hingga Aktivasi Add-on Terproteksi dalam 1 Klik</h2>
        </div>

        <div class="steps-grid">
            <div class="step-card">
                <span class="step-num">01</span>
                <h3>Unduh &amp; Pasang Gratis</h3>
                <p>Unduh <code>paket-gratis-v1.0.0.zip</code>, coba di laptop lewat <code>JALANKAN-LOKAL.bat</code> atau pasang di cPanel via <code>/install</code>.</p>
            </div>
            <div class="step-card">
                <span class="step-num">02</span>
                <h3>Coba Demo &amp; Pilih Add-on</h3>
                <p>Uji semua fitur di <a href="<?= Helpers::e($demoUrl) ?>" target="_blank" rel="noopener" style="color:#6ee7b7;font-weight:700;">demo.opkit.web.id</a>, lalu pilih add-on (Siswa/Guru, PPDB, CBT, Perpustakaan, Sarpras, Supervisi, Kartu, Pas Foto AI, dll.) atau Tema Premium.</p>
            </div>
            <div class="step-card">
                <span class="step-num">03</span>
                <h3>Bayar &amp; Terima License Key</h3>
                <p>Bayar otomatis via QRIS, GoPay, atau DANA. Begitu lunas, <strong>License Key</strong> (<code>OPKIT-...</code>) langsung diterbitkan otomatis.</p>
            </div>
            <div class="step-card">
                <span class="step-num">04</span>
                <h3>Aktivasi &amp; Pasang 1-Klik!</h3>
                <p>Tempel License Key di menu <strong>Lisensi &amp; Update</strong> SekolahSite &rarr; klik <strong>Aktivasi</strong> &rarr; klik <strong>Pasang</strong> — langsung aktif!</p>
            </div>
        </div>
    </div>
</section>

<!-- FAQ -->
<section class="section" id="faq">
    <div class="container container-narrow">
        <div class="section-head center">
            <span class="eyebrow">Pertanyaan Umum</span>
            <h2>FAQ Seputar Paket Gratis, Lisensi &amp; Add-on</h2>
        </div>

        <div class="faq-list">
            <details class="faq-item" open>
                <summary>Apa saja fitur yang sudah didapat di Paket Gratis (Rp 0)?</summary>
                <p><strong>Paket Gratis</strong> sudah siap pakai untuk website resmi sekolah: <strong>Tema Nusantara Modern</strong>, <strong>Manajemen Berita</strong> lengkap dengan live search, <strong>Manajemen Prestasi</strong>, <strong>Pengaturan Website lengkap</strong> (Akreditasi, Program Unggulan, Fasilitas, Visi-Misi, Pimpinan, PPDB, Ticker, Testimoni, WA), <strong>Web Installer (`/install`)</strong>, dan <code>JALANKAN-LOKAL.bat</code>.</p>
            </details>
            <details class="faq-item">
                <summary>Bagaimana cara kerja sistem Lisensi Terproteksi (1 Lisensi = 1 Domain)?</summary>
                <p>Setiap pembelian add-on atau tema menerbitkan <strong>License Key resmi</strong> (<code>OPKIT-XXXX-XXXX-XXXX-XXXX</code>). Saat Anda mengaktifkannya di menu <em>Lisensi &amp; Update</em> SekolahSite, lisensi otomatis terikat ke domain website sekolah Anda dan membuka tombol <strong>Pasang 1-Klik</strong>. Pengujian di laptop lokal (<code>localhost</code> / <code>127.0.0.1</code>) tetap diizinkan tanpa memakan kuota domain produksi.</p>
            </details>
            <details class="faq-item">
                <summary>Bagaimana jika di kemudian hari sekolah ingin menambah add-on baru atau pindah domain?</summary>
                <p>Untuk menambah add-on baru, cukup masukkan <strong>License Key lama Anda</strong> di halaman checkout — modul baru otomatis digabungkan ke lisensi yang sama dan langsung muncul di tombol Pasang 1-Klik! Jika suatu saat sekolah berganti nama domain, cukup hubungi Admin via WhatsApp untuk reset ikatan domain gratis.</p>
            </details>
            <details class="faq-item">
                <summary>Bagaimana jika sekolah saya tidak memakai RDM (Raport Digital Madrasah)?</summary>
                <p>Tetap bisa digunakan 100%! Modul Manajemen Siswa, Guru &amp; Tendik dan Buku Induk mendukung Mode Mandiri (input manual &amp; import/export Excel). Jika koneksi RDM tidak diaktifkan, semua tombol RDM otomatis tersembunyi rapi.</p>
            </details>
            <details class="faq-item">
                <summary>Apa syarat hosting cPanel (misal DomaiNesia) yang dibutuhkan?</summary>
                <p>Cukup shared hosting cPanel biasa dengan <strong>PHP 8.2+</strong> dan <strong>MySQL/MariaDB</strong> (atau SQLite). Tidak perlu setting folder <code>/public</code> ataupun edit file <code>.env</code> secara manual — semuanya berjalan otomatis lewat Web Installer di browser.</p>
            </details>
        </div>
    </div>
</section>

<!-- CLOSING CTA -->
<section class="section cta-banner-section">
    <div class="container">
        <div class="cta-banner">
            <div>
                <h2>Pasang Gratis Hari Ini, Tambah Fitur Kapan Saja!</h2>
                <p>Unduh Paket Gratis sekarang untuk langsung online di cPanel atau dicoba di laptop, lalu lengkapi fitur sekolah Anda satu per satu dengan License Key resmi.</p>
            </div>
            <div class="cta-banner-actions">
                <a href="<?= Helpers::e($demoUrl) ?>" target="_blank" rel="noopener" class="btn btn-demo btn-lg">
                    <?= Helpers::iconSvg('play', 'icon-sm') ?>
                    Coba Live Demo
                </a>
                <a href="/download-gratis" class="btn btn-white btn-lg">Unduh Paket Gratis</a>
                <a href="/checkout" class="btn btn-primary btn-lg">Pilih Add-on &amp; Tema</a>
                <a href="<?= Helpers::e($waDemoUrl) ?>" target="_blank" rel="noopener" class="btn btn-wa btn-lg">
                    <?= Helpers::iconSvg('whatsapp', 'icon-sm') ?>
                    Chat WhatsApp
                </a>
            </div>
        </div>
    </div>
</section>
