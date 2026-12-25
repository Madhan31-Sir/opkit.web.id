<?php

use OpKit\Helpers;

$waPhone = $settings['whatsapp_number'] ?? '6281234567890';
$demoUrl = $settings['demo_url'] ?? 'https://demo.opkit.web.id';
$waDemoUrl = Helpers::whatsappUrl($waPhone, 'Halo Admin Operator Kit (opkit.web.id), saya ingin bertanya tentang Edisi Gratis, Upgrade Pro, Tema Premium, & Add-on SekolahSite.');

$upgradeProMod = null;
$fullProMod = null;
foreach ($coreModules as $cm) {
    if ($cm['module_key'] === 'upgrade_pro') {
        $upgradeProMod = $cm;
    } elseif ($cm['module_key'] === 'core') {
        $fullProMod = $cm;
    }
}
if (!$upgradeProMod && !empty($coreModules)) {
    $upgradeProMod = $coreModules[0];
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
?>

<!-- HERO SECTION -->
<section class="hero">
    <div class="container hero-grid">
        <div class="hero-copy">
            <div class="hero-pill">
                <span class="dot-live"></span>
                Edisi Gratis Rp 0 &bull; Upgrade Pro 1-Klik &bull; 4 Tema &bull; Laravel 12
            </div>
            <h1>Website &amp; Sistem Informasi Sekolah / Madrasah <span class="text-gradient">Mulai Gratis, Upgrade 1-Klik</span></h1>
            <p class="hero-lead">
                Coba langsung <strong>Edisi Gratis</strong> di laptop (<code>JALANKAN-LOKAL.bat</code>) atau hosting cPanel DomaiNesia tanpa setting ribet. Kapan saja sekolah siap, cukup unggah file <code>.zip</code> di menu <strong>Lisensi &amp; Update</strong> untuk membuka fitur <strong>Pro Dasar</strong>, <strong>Tema Premium</strong>, hingga <strong>Persuratan, Roster, Raport RDM &amp; Kiosk TV</strong> — tanpa install ulang!
            </p>

            <div class="hero-cta">
                <a href="<?= $freeModule ? '/download-gratis/' . Helpers::e($freeModule['slug']) : '/download-gratis' ?>" class="btn btn-primary btn-lg">
                    <?= Helpers::iconSvg('download', 'icon-sm') ?>
                    Unduh Edisi Gratis (Rp 0)
                </a>
                <a href="#harga" class="btn btn-outline btn-lg">
                    Upgrade Pro &amp; Add-on &rarr;
                </a>
                <a href="<?= Helpers::e($waDemoUrl) ?>" target="_blank" rel="noopener" class="btn btn-wa btn-lg">
                    <?= Helpers::iconSvg('whatsapp', 'icon-sm') ?>
                    Chat WA
                </a>
            </div>

            <div class="hero-trust">
                <div class="trust-item">
                    <strong>Coba Gratis Tanpa Risiko</strong>
                    <span>Tema Nusantara Modern + Web Installer</span>
                </div>
                <div class="trust-sep"></div>
                <div class="trust-item">
                    <strong>Upgrade 1-Klik (.zip)</strong>
                    <span>Pro Dasar, Tema &amp; Add-on tanpa install ulang</span>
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
                    <div class="browser-url">sekolah-madrasah-anda.sch.id</div>
                    <div class="preview-tabs" role="tablist">
                        <button type="button" class="preview-tab active" data-preview-tab="profil">Profil Publik</button>
                        <button type="button" class="preview-tab" data-preview-tab="admin">Panel Admin</button>
                        <button type="button" class="preview-tab" data-preview-tab="kiosk">Kiosk TV</button>
                    </div>
                </div>

                <!-- Tab 1: Website Profil Publik -->
                <div class="preview-pane active" data-preview-pane="profil">
                    <div class="mock-hero-banner">
                        <span class="mock-chip">Tema Nusantara Modern (Gratis) &bull; +3 Tema Premium</span>
                        <h3>Madrasah / Sekolah Unggul Berkarakter Digital</h3>
                        <p>Akreditasi, Program Unggulan, Fasilitas, Visi-Misi, Pimpinan, PPDB, Ticker Pengumuman, Testimoni &amp; WA.</p>
                        <div class="mock-search">
                            <span>🔍</span> Live Search berita kegiatan &amp; prestasi siswa...
                        </div>
                    </div>
                    <div class="mock-stats-row">
                        <div class="mock-stat"><strong>A</strong><small>Akreditasi</small></div>
                        <div class="mock-stat"><strong>648</strong><small>Siswa (Pro)</small></div>
                        <div class="mock-stat"><strong>48</strong><small>Guru (Pro)</small></div>
                        <div class="mock-stat"><strong>4</strong><small>Pilihan Tema</small></div>
                    </div>
                    <div class="mock-cards-2">
                        <div class="mock-mini-card">
                            <span class="tag-emerald">Edisi Gratis</span>
                            <strong>Langsung Online di cPanel / Laptop</strong>
                            <small>Tanpa setting /public &bull; JALANKAN-LOKAL.bat</small>
                        </div>
                        <div class="mock-mini-card">
                            <span class="tag-indigo">Upgrade 1-Klik</span>
                            <strong>Upload .zip &rarr; Fitur &amp; Tema Aktif</strong>
                            <small>Otomatis migrasi database di panel admin</small>
                        </div>
                    </div>
                </div>

                <!-- Tab 2: Panel Admin Terpadu -->
                <div class="preview-pane" data-preview-pane="admin">
                    <div class="mock-admin-layout">
                        <div class="mock-sidebar">
                            <div class="mock-nav-item active">Pengaturan Web</div>
                            <div class="mock-nav-item">Lisensi &amp; Update</div>
                            <div class="mock-nav-sep">FITUR PRO (1-KLIK)</div>
                            <div class="mock-nav-item">Data Siswa &amp; RDM</div>
                            <div class="mock-nav-item">Guru &amp; Tendik</div>
                            <div class="mock-nav-item">Berita &amp; Prestasi</div>
                            <div class="mock-nav-sep">ADD-ON MODULAR</div>
                            <div class="mock-nav-item">Persuratan .docx</div>
                            <div class="mock-nav-item">Roster &bull; RDM &bull; TV</div>
                        </div>
                        <div class="mock-admin-body">
                            <div class="mock-admin-head">
                                <strong>Panel Multi-Role &amp; Upgrade 1-Klik</strong>
                                <span class="badge-mini">Tanpa Install Ulang</span>
                            </div>
                            <div class="mock-action-list">
                                <div class="mock-action-row">
                                    <span>Upload <code>upgrade-pro-dasar.zip</code> (91 KB)</span>
                                    <span class="pill-ok">Buka 5 Fitur Pro</span>
                                </div>
                                <div class="mock-action-row">
                                    <span>Upload <code>addon-tema-premium.zip</code></span>
                                    <span class="pill-blue">Buka 3 Tema</span>
                                </div>
                                <div class="mock-action-row">
                                    <span>Upload Add-on Persuratan / Roster / RDM / TV</span>
                                    <span class="pill-ok">Modular</span>
                                </div>
                                <div class="mock-action-row">
                                    <span>Hak Akses: Admin + 4 WKM</span>
                                    <span class="pill-ok">5 Role</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Tab 3: Dashboard Kiosk TV -->
                <div class="preview-pane" data-preview-pane="kiosk">
                    <div class="mock-kiosk">
                        <div class="mock-kiosk-top">
                            <div>
                                <span class="kiosk-live">● LIVE KIOSK TV RUANG GURU / TU</span>
                                <h4>Monitoring Tugas &amp; Statistik Sekolah</h4>
                            </div>
                            <div class="kiosk-weather">☀️ 29°C Cerah</div>
                        </div>
                        <div class="mock-kiosk-grid">
                            <div class="kiosk-box">
                                <small>Verifikasi Data EMIS / Dapodik</small>
                                <div class="kiosk-bar"><span style="width:85%"></span></div>
                                <em>85% &bull; Prioritas Tinggi</em>
                            </div>
                            <div class="kiosk-box">
                                <small>Cetak Surat Undangan Wali Murid</small>
                                <div class="kiosk-bar"><span style="width:100%"></span></div>
                                <em>Selesai &bull; Tepat Waktu</em>
                            </div>
                            <div class="kiosk-box">
                                <small>Finalisasi Roster Semester Genap</small>
                                <div class="kiosk-bar"><span style="width:62%"></span></div>
                                <em>62% &bull; Tenggat 2 Hari Lagi</em>
                            </div>
                            <div class="kiosk-box">
                                <small>Sinkronisasi Nilai RDM Kelas IX</small>
                                <div class="kiosk-bar"><span style="width:92%"></span></div>
                                <em>92% &bull; Hampir Selesai</em>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- EDISI GRATIS VS UPGRADE PRO 1-KLIK -->
<section class="section section-muted" id="edisi-gratis">
    <div class="container">
        <div class="section-head center">
            <span class="eyebrow">Alur Freemium &rarr; Upgrade Pro Tanpa Install Ulang</span>
            <h2>Mulai dari Edisi Gratis, Naik ke Pro Cukup Upload 1 File ZIP</h2>
            <p>Sekolah Anda bisa langsung memasang website profil modern gratis hari ini, lalu membuka seluruh fitur manajemen sekolah kapan saja tanpa kehilangan data atau pengaturan.</p>
        </div>

        <div class="compare-grid">
            <!-- Kartu Edisi Gratis -->
            <article class="compare-card compare-free">
                <div class="compare-head">
                    <span class="badge badge-soft">EDISI GRATIS &bull; RP 0</span>
                    <h3>Edisi Gratis SekolahSite</h3>
                    <p>Cocok untuk langsung uji coba di laptop atau langsung online sebagai website profil resmi sekolah.</p>
                    <div class="compare-price">
                        <strong>Rp 0</strong>
                        <small>Unduh langsung &bull; <code><?= Helpers::e($freeModule['recommended_zip'] ?? 'paket-gratis-v1.0.0.zip') ?></code></small>
                    </div>
                </div>

                <ul class="check-list">
                    <li>Halaman Publik profesional dengan <strong>Tema Nusantara Modern</strong></li>
                    <li>Pengaturan Website lengkap: Akreditasi, Tahun Berdiri, Program Unggulan, Fasilitas, Visi-Misi, Pimpinan, PPDB, Ticker Pengumuman, Testimoni, &amp; Tombol WA</li>
                    <li><strong>Web Installer (`/install`)</strong> cek server &amp; uji koneksi DB di browser tanpa edit <code>.env</code></li>
                    <li><strong><code>JALANKAN-LOKAL.bat</code></strong> untuk mencoba langsung di komputer Windows Anda</li>
                    <li>Langsung jalan di root cPanel / DomaiNesia tanpa repot setting folder <code>/public</code></li>
                    <li>Menu <strong>Lisensi &amp; Update</strong> siap menerima file <code>.zip</code> Upgrade Pro, Tema Premium, &amp; Add-on</li>
                </ul>

                <div class="compare-foot">
                    <a href="<?= $freeModule ? '/download-gratis/' . Helpers::e($freeModule['slug']) : '/download-gratis' ?>" class="btn btn-primary btn-block btn-lg">
                        <?= Helpers::iconSvg('download', 'icon-sm') ?>
                        Unduh Edisi Gratis Sekarang
                    </a>
                    <?php if ($freeModule && $freeModule['download_count'] > 0): ?>
                        <small class="dl-counter">Telah diunduh <?= number_format((int) $freeModule['download_count']) ?> kali</small>
                    <?php endif; ?>
                </div>
            </article>

            <!-- Kartu Upgrade Pro 1-Klik -->
            <article class="compare-card compare-pro">
                <div class="compare-head">
                    <span class="badge badge-primary">UPGRADE 1-KLIK &bull; TANPA INSTALL ULANG</span>
                    <h3><?= Helpers::e($upgradeProMod['name'] ?? 'Upgrade Pro Dasar (1-Klik)') ?></h3>
                    <p>Cukup unggah <code><?= Helpers::e($upgradeProMod['recommended_zip'] ?? 'upgrade-pro-dasar.zip') ?></code> (91 KB) di menu <em>Lisensi &amp; Update</em> — seluruh fitur Pro &amp; migrasi DB langsung aktif!</p>
                    <div class="compare-price">
                        <?php if (!empty($upgradeProMod['original_price'])): ?>
                            <span class="price-old"><?= Helpers::rupiah($upgradeProMod['original_price']) ?></span>
                        <?php endif; ?>
                        <strong><?= Helpers::rupiah((int) ($upgradeProMod['price'] ?? 650000)) ?></strong>
                        <small>Beli putus sekali bayar &bull; Bisa juga beli Full Installer Pro</small>
                    </div>
                </div>

                <ul class="check-list">
                    <li>Semua fitur di Edisi Gratis + <strong>Live Search</strong> berita &amp; prestasi</li>
                    <li><strong>Manajemen Siswa:</strong> tambah manual, import/export Excel, cetak dokumen massal, template dokumen, &amp; Mode Mandiri / Sinkron RDM</li>
                    <li><strong>Manajemen Guru &amp; Tendik:</strong> biodata, Jabatan, Pangkat/Golongan, Status Kepegawaian, import/export Excel</li>
                    <li><strong>Manajemen Berita SEO-Friendly</strong> &amp; <strong>Etalase Prestasi Siswa</strong> otomatis di beranda</li>
                    <li><strong>Akun Multi-Role:</strong> Administrator + WKM Kurikulum, Kesiswaan, Sarpras, &amp; HUMAS</li>
                    <li><strong>Pengaturan Database RDM</strong> langsung dari panel admin (otomatis tersembunyi jika tidak pakai RDM)</li>
                </ul>

                <div class="compare-foot">
                    <?php if ($upgradeProMod): ?>
                        <a href="/checkout?modules=<?= (int) $upgradeProMod['id'] ?>" class="btn btn-emerald btn-block btn-lg">
                            Beli Upgrade Pro 1-Klik &rarr;
                        </a>
                    <?php endif; ?>
                    <?php if ($fullProMod): ?>
                        <a href="/checkout?modules=<?= (int) $fullProMod['id'] ?>" class="btn btn-outline btn-block btn-sm" style="margin-top:8px;">
                            Atau Beli Paket Pro Full Install (<?= Helpers::rupiah($fullProMod['price']) ?>)
                        </a>
                    <?php endif; ?>
                </div>
            </article>
        </div>
    </div>
</section>

<!-- ETALASE 4 TEMA WEBSITE (1 GRATIS + 3 TEMA PREMIUM) -->
<section class="section" id="tema-premium">
    <div class="container">
        <div class="section-head">
            <span class="eyebrow">Tema Premium &bull; Bisa Dipakai di Edisi Gratis maupun Pro</span>
            <h2>Pilih Tampilan Website yang Paling Cocok untuk Karakter Sekolah Anda</h2>
            <p>Edisi Gratis sudah dibekali Tema <strong>Nusantara Modern</strong>. Ingin tampilan lebih berwibawa, modern Bento Grid, atau futuristik? Beli satuan atau ambil <strong>Bundel 3 Tema Premium</strong> lebih hemat — pasang 1 klik via upload <code>.zip</code>!</p>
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
                    <p>Tampilan bersih, ramah, dan serbaguna — sudah termasuk gratis di dalam Edisi Gratis &amp; Pro.</p>
                    <div class="theme-foot">
                        <strong class="text-emerald">Gratis (Included)</strong>
                        <a href="/download-gratis" class="btn btn-outline btn-xs">Unduh Gratis</a>
                    </div>
                </div>
            </article>

            <?php
            $themeVisualClass = [
                'tema_klasik' => 'theme-prev-klasik',
                'tema_minimalis' => 'theme-prev-bento',
                'tema_futuristik' => 'theme-prev-aurora',
            ];
            foreach ($singleThemeMods as $tm):
                $pClass = $themeVisualClass[$tm['module_key']] ?? 'theme-prev-bento';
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
                            <div style="display:flex; gap:6px;">
                                <a href="/checkout?modules=<?= (int) $tm['id'] ?>" class="btn btn-primary btn-xs">Beli</a>
                                <button type="button" class="btn btn-outline btn-xs" data-select-module="<?= (int) $tm['id'] ?>">+ Kalkulator</button>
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

<!-- KATALOG MODUL ADD-ON LANJUTAN -->
<section class="section section-muted" id="modul-addon">
    <div class="container">
        <div class="section-head">
            <span class="eyebrow">Add-on Fungsional &bull; Tinggal Upload .zip</span>
            <h2>Tambahkan Modul Administrasi Lanjutan Kapan Saja</h2>
            <p>Sekolah tidak perlu membayar fitur yang belum dibutuhkan. Setiap add-on di bawah dapat dibeli kapan saja lalu langsung dipasang di menu <strong>Lisensi &amp; Update</strong> (<code>/pengaturan/update-sistem</code>).</p>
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
                            <small>Beli putus &bull; <code><?= Helpers::e($addon['recommended_zip'] ?: ($addon['module_key'] . '.zip')) ?></code></small>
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
            <h2>Rakit Paket Upgrade, Tema Premium &amp; Add-on Anda</h2>
            <p>Centang kombinasi yang dibutuhkan sekolah. Bayar otomatis lewat <strong>QRIS, GoPay, atau DANA</strong> — file <code>.zip</code> &amp; License Key langsung aktif di halaman pesanan Anda.</p>
        </div>

        <div class="configurator" data-configurator>
            <div class="config-list">
                <!-- Grup 1: Upgrade Pro / Paket Dasar Pro -->
                <div class="config-divider" style="padding-top:0;">
                    <span>1. Upgrade Pro Dasar / Paket Pro Full (Pilih salah satu atau kosongkan jika sudah Pro)</span>
                </div>
                <?php foreach ($coreModules as $idx => $cm): ?>
                    <label class="config-item <?= $idx === 0 ? 'config-item-core' : '' ?>">
                        <input
                            type="checkbox"
                            class="config-check"
                            value="<?= (int) $cm['id'] ?>"
                            data-name="<?= Helpers::e($cm['short_name']) ?>"
                            data-price="<?= (int) $cm['price'] ?>"
                            data-category="core"
                            <?= $idx === 0 ? 'checked' : '' ?>
                        >
                        <div class="config-item-body">
                            <div class="config-item-head">
                                <div>
                                    <span class="badge badge-primary"><?= Helpers::e($cm['badge'] ?: 'Pro Dasar') ?></span>
                                    <h4><?= Helpers::e($cm['name']) ?></h4>
                                </div>
                                <div class="config-price">
                                    <?php if (!empty($cm['original_price'])): ?>
                                        <span class="price-old"><?= Helpers::rupiah($cm['original_price']) ?></span>
                                    <?php endif; ?>
                                    <strong><?= Helpers::rupiah($cm['price']) ?></strong>
                                </div>
                            </div>
                            <p><?= Helpers::e($cm['summary']) ?></p>
                        </div>
                    </label>
                <?php endforeach; ?>

                <!-- Grup 2: Tema Premium -->
                <?php if (!empty($themeModules)): ?>
                    <div class="config-divider">
                        <span>2. Tema Premium (Bundel 3 Tema lebih hemat, atau pilih satuan)</span>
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

                <!-- Grup 3: Modul Add-on Lanjutan -->
                <div class="config-divider">
                    <span>3. Modul Add-on Lanjutan (<?= count($addonModules) ?> modul tersedia)</span>
                    <button type="button" class="link-btn" data-select-all-addons>Pilih Semua Add-on</button>
                </div>

                <?php foreach ($addonModules as $addon): ?>
                    <label class="config-item">
                        <input
                            type="checkbox"
                            class="config-check"
                            value="<?= (int) $addon['id'] ?>"
                            data-name="<?= Helpers::e($addon['short_name']) ?>"
                            data-price="<?= (int) $addon['price'] ?>"
                            data-category="addon"
                        >
                        <div class="config-item-body">
                            <div class="config-item-head">
                                <div>
                                    <span class="badge badge-soft">Add-on v<?= Helpers::e($addon['version']) ?></span>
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
                        <small>Verifikasi otomatis &bull; File <code>.zip</code> &amp; License Key langsung aktif setelah bayar.</small>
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
                            Ingin coba dulu? Unduh Edisi Gratis (Rp 0)
                        </a>
                    </div>

                    <ul class="summary-guarantees">
                        <li>Sekali bayar (beli putus), bukan langganan bulanan</li>
                        <li>Upgrade 1-klik lewat menu Lisensi &amp; Update tanpa install ulang</li>
                        <li>Ringan &amp; siap cPanel PHP 8.2+ (DomaiNesia, dll.)</li>
                    </ul>
                </div>
            </aside>
        </div>
    </div>
</section>

<!-- ALUR FREEMIUM -> UPGRADE 4 LANGKAH -->
<section class="section section-dark" id="alur">
    <div class="container">
        <div class="section-head center light">
            <span class="eyebrow eyebrow-light">Semudah 1-2-3-4</span>
            <h2>Alur Freemium hingga Upgrade Fitur &amp; Tema dalam 1 Klik</h2>
        </div>

        <div class="steps-grid">
            <div class="step-card">
                <span class="step-num">01</span>
                <h3>Unduh &amp; Pasang Gratis</h3>
                <p>Unduh <code>paket-gratis-v1.0.0.zip</code>, jalankan di laptop lewat <code>JALANKAN-LOKAL.bat</code> atau langsung pasang di cPanel via <code>/install</code>.</p>
            </div>
            <div class="step-card">
                <span class="step-num">02</span>
                <h3>Pilih Upgrade / Tema / Add-on</h3>
                <p>Siap naik level? Pilih Upgrade Pro 1-Klik, Tema Premium, atau Add-on (Persuratan, Roster, Raport RDM, Kiosk TV) di <strong>opkit.web.id</strong>.</p>
            </div>
            <div class="step-card">
                <span class="step-num">03</span>
                <h3>Bayar Otomatis QRIS / DANA</h3>
                <p>Bayar instan via QRIS, GoPay, atau DANA. Begitu lunas, file <code>.zip</code> &amp; License Key otomatis tersedia di halaman pesanan &amp; Akun Anda.</p>
            </div>
            <div class="step-card">
                <span class="step-num">04</span>
                <h3>Upload .zip &rarr; Langsung Aktif!</h3>
                <p>Masuk ke menu <strong>Lisensi &amp; Update</strong> (<code>/pengaturan/update-sistem</code>), upload file <code>.zip</code> — fitur, tema, &amp; migrasi DB otomatis aktif!</p>
            </div>
        </div>
    </div>
</section>

<!-- FAQ -->
<section class="section" id="faq">
    <div class="container container-narrow">
        <div class="section-head center">
            <span class="eyebrow">Pertanyaan Umum</span>
            <h2>FAQ Seputar Edisi Gratis, Upgrade Pro &amp; Tema</h2>
        </div>

        <div class="faq-list">
            <details class="faq-item" open>
                <summary>Apa bedanya Edisi Gratis dengan Upgrade Pro Dasar?</summary>
                <p><strong>Edisi Gratis (Rp 0)</strong> sudah lengkap sebagai website profil sekolah modern memakai Tema <em>Nusantara Modern</em>, Pengaturan Website lengkap (Akreditasi, Program Unggulan, Fasilitas, Visi-Misi, Pimpinan, PPDB, Ticker, Testimoni, WA), Web Installer, dan <code>JALANKAN-LOKAL.bat</code>. <strong>Upgrade Pro Dasar</strong> (<code>upgrade-pro-dasar.zip</code>) membuka 5 modul manajemen sekolah (Siswa + RDM, Guru &amp; Tendik, Berita SEO, Prestasi, Multi-Role Admin + 4 WKM, dan Template Dokumen) secara 1-klik tanpa install ulang.</p>
            </details>
            <details class="faq-item">
                <summary>Apakah data pengaturan di Edisi Gratis aman saat upgrade ke Pro atau pasang Tema Premium?</summary>
                <p>100% aman! Anda tidak perlu menghapus atau menginstall ulang website. Cukup unggah file <code>upgrade-pro-dasar.zip</code> atau file <code>tema-*.zip</code> melalui menu <em>Lisensi &amp; Update</em> (<code>/pengaturan/update-sistem</code>) — sistem otomatis mengekstrak fitur baru &amp; menjalankan migrasi database tanpa menimpa pengaturan Anda.</p>
            </details>
            <details class="faq-item">
                <summary>Bisakah Tema Premium dipasang pada Edisi Gratis tanpa harus upgrade ke Pro dulu?</summary>
                <p>Bisa! Anda bebas membeli Tema Satuan (<em>Akademik Heritage</em>, <em>Editorial Bento</em>, <em>EduTech Aurora</em>) maupun <strong>Bundel 3 Tema Premium</strong> untuk langsung dipakai mempercantik Edisi Gratis maupun Edisi Pro.</p>
            </details>
            <details class="faq-item">
                <summary>Bagaimana jika sekolah saya tidak memakai RDM (Raport Digital Madrasah)?</summary>
                <p>Tetap bisa digunakan sepenuhnya! Manajemen Siswa mendukung Mode Mandiri (import/export Excel &amp; cetak dokumen). Jika koneksi database RDM tidak diisi di panel admin, seluruh fitur RDM otomatis tersembunyi rapi.</p>
            </details>
            <details class="faq-item">
                <summary>Apa syarat hosting cPanel (misal DomaiNesia) yang dibutuhkan?</summary>
                <p>Cukup shared hosting cPanel biasa dengan <strong>PHP 8.2+</strong> dan <strong>MySQL/MariaDB</strong>. Tidak perlu setting folder <code>/public</code> ataupun edit file <code>.env</code> secara manual — semuanya berjalan otomatis lewat Web Installer di browser.</p>
            </details>
        </div>
    </div>
</section>

<!-- CLOSING CTA -->
<section class="section cta-banner-section">
    <div class="container">
        <div class="cta-banner">
            <div>
                <h2>Coba Gratis Hari Ini, Upgrade Kapan Saja!</h2>
                <p>Unduh Edisi Gratis sekarang untuk mencoba di laptop atau langsung online di cPanel, atau pilih paket Upgrade Pro &amp; Add-on sesuai kebutuhan sekolah Anda.</p>
            </div>
            <div class="cta-banner-actions">
                <a href="/download-gratis" class="btn btn-white btn-lg">Unduh Edisi Gratis</a>
                <a href="/checkout" class="btn btn-primary btn-lg">Upgrade Pro / Add-on</a>
                <a href="<?= Helpers::e($waDemoUrl) ?>" target="_blank" rel="noopener" class="btn btn-wa btn-lg">
                    <?= Helpers::iconSvg('whatsapp', 'icon-sm') ?>
                    Chat WhatsApp
                </a>
            </div>
        </div>
    </div>
</section>
