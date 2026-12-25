<?php

use OpKit\Helpers;

$waPhone = $settings['whatsapp_number'] ?? '6281234567890';
$old = $oldInput ?? [];
$selectedMethod = (string) ($old['payment_method'] ?? 'qris');
$currentCheckoutUrl = '/checkout' . (!empty($selectedIds) ? '?modules=' . implode(',', $selectedIds) : '');
$isLoggedIn = !empty($customer);

$schoolVal = (string) ($old['school_name'] ?? ($customer['school_name'] ?? ''));
$waVal = (string) ($old['customer_whatsapp'] ?? ($customer['whatsapp'] ?? ''));
$nameVal = (string) ($old['customer_name'] ?? ($customer['name'] ?? ''));
$emailVal = (string) ($old['customer_email'] ?? ($customer['email'] ?? ''));
$domainVal = (string) ($old['target_domain'] ?? ($customer['target_domain'] ?? ''));
$licenseVal = (string) ($old['existing_license_key'] ?? ($defaultLicenseKey ?? ''));
?>

<section class="page-hero">
    <div class="container">
        <div class="breadcrumb"><a href="/">Beranda</a> &rsaquo; Checkout Cepat</div>
        <h1>Checkout &amp; Pembayaran Otomatis</h1>
        <p>Masuk dengan akun Anda agar tidak perlu mengisi ulang form, lalu bayar otomatis via <strong>QRIS, GoPay, atau DANA</strong>.</p>
    </div>
</section>

<section class="section-sm">
    <div class="container">
        <form method="POST" action="/checkout" class="checkout-layout" data-checkout-form>
            <input type="hidden" name="_csrf" value="<?= Helpers::e(Helpers::csrfToken()) ?>">

            <div class="checkout-main">
                <!-- Step 1: Pilih Paket & Modul -->
                <div class="card-panel">
                    <div class="card-panel-head">
                        <span class="step-badge">1</span>
                        <div>
                            <h2>Paket &amp; Modul yang Dibeli</h2>
                            <p>Centang Modul Add-on dan/atau Tema Premium yang diinginkan (1 License Key berlaku untuk 1 domain sekolah).</p>
                        </div>
                    </div>

                    <div class="checkout-modules">
                        <?php foreach ($modules as $m): ?>
                            <?php $checked = in_array($m['id'], $selectedIds, true); ?>
                            <label class="checkout-mod-item <?= $checked ? 'selected' : '' ?>">
                                <input
                                    type="checkbox"
                                    name="module_ids[]"
                                    value="<?= (int) $m['id'] ?>"
                                    data-price="<?= (int) $m['price'] ?>"
                                    data-name="<?= Helpers::e($m['short_name']) ?>"
                                    <?= $checked ? 'checked' : '' ?>
                                >
                                <div class="checkout-mod-info">
                                    <div class="checkout-mod-title">
                                        <strong><?= Helpers::e($m['name']) ?></strong>
                                        <span class="badge <?= $m['category'] === 'theme' ? 'badge-warn' : 'badge-primary' ?>">
                                            <?= match ($m['category']) {
                                                'theme' => 'Tema Premium',
                                                'addon' => 'Add-on v' . Helpers::e($m['version']),
                                                default => 'Paket v' . Helpers::e($m['version']),
                                            } ?>
                                        </span>
                                    </div>
                                    <small><?= Helpers::e($m['summary']) ?></small>
                                </div>
                                <div class="checkout-mod-price">
                                    <?php if (!empty($m['original_price'])): ?>
                                        <span class="price-old"><?= Helpers::rupiah($m['original_price']) ?></span>
                                    <?php endif; ?>
                                    <strong><?= Helpers::rupiah($m['price']) ?></strong>
                                </div>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Step 2: Akun Pembeli (1-Klik Google/Email atau Form Super Ringkas) -->
                <div class="card-panel">
                    <div class="card-panel-head">
                        <span class="step-badge">2</span>
                        <div>
                            <h2>Data Pembeli</h2>
                            <p><?= $isLoggedIn ? 'Data akun Anda sudah terisi otomatis — tinggal lanjut bayar!' : 'Masuk dengan Google atau Email supaya tidak repot mengisi form.' ?></p>
                        </div>
                    </div>

                    <?php if ($isLoggedIn): ?>
                        <!-- Profil Login Ringkas -->
                        <div class="logged-buyer-card">
                            <div class="logged-buyer-left">
                                <?php if (!empty($customer['avatar_url'])): ?>
                                    <img src="<?= Helpers::e($customer['avatar_url']) ?>" alt="Avatar" class="avatar-img-sm">
                                <?php else: ?>
                                    <span class="avatar-circle"><?= Helpers::e(strtoupper(substr($customer['name'], 0, 1))) ?></span>
                                <?php endif; ?>
                                <div>
                                    <strong><?= Helpers::e($customer['name']) ?></strong>
                                    <small><?= Helpers::e($customer['email']) ?></small>
                                </div>
                            </div>
                            <a href="/akun" class="btn btn-outline btn-xs">Akun Saya</a>
                        </div>

                        <input type="hidden" name="customer_name" value="<?= Helpers::e($nameVal) ?>">
                        <input type="hidden" name="customer_email" value="<?= Helpers::e($emailVal) ?>">

                        <div class="form-grid-2" style="margin-top:14px;">
                            <div class="form-group" style="margin-bottom:0;">
                                <label for="school_name">Nama Sekolah / Madrasah <span class="req">*</span></label>
                                <input type="text" id="school_name" name="school_name" required placeholder="Contoh: MTsN 1 Nusantara" value="<?= Helpers::e($schoolVal) ?>">
                            </div>
                            <div class="form-group" style="margin-bottom:0;">
                                <label for="customer_whatsapp">No. WhatsApp (Opsional, untuk support)</label>
                                <input type="tel" id="customer_whatsapp" name="customer_whatsapp" placeholder="0812xxxxxxxx" value="<?= Helpers::e($waVal) ?>">
                            </div>
                        </div>

                    <?php else: ?>
                        <!-- Quick Login Banner untuk Guest -->
                        <div class="quick-login-box">
                            <div class="quick-login-actions" style="<?= empty($googleConfigured) ? 'grid-template-columns:1fr 1fr;' : '' ?>">
                                <?php if (!empty($googleConfigured)): ?>
                                    <a href="/auth/google?next=<?= rawurlencode($currentCheckoutUrl) ?>" class="btn-google">
                                        <svg width="19" height="19" viewBox="0 0 24 24" aria-hidden="true">
                                            <path fill="#4285F4" d="M23.49 12.27c0-.79-.07-1.54-.2-2.27H12v4.51h6.47c-.29 1.48-1.14 2.73-2.4 3.58v3h3.86c2.26-2.09 3.56-5.17 3.56-8.82z"/>
                                            <path fill="#34A853" d="M12 24c3.24 0 5.95-1.08 7.93-2.91l-3.86-3c-1.08.72-2.45 1.16-4.07 1.16-3.13 0-5.78-2.11-6.73-4.96H1.29v3.09C3.26 21.3 7.31 24 12 24z"/>
                                            <path fill="#FBBC05" d="M5.27 14.29c-.25-.72-.38-1.49-.38-2.29s.14-1.57.38-2.29V6.62H1.29C.47 8.24 0 10.06 0 12s.47 3.76 1.29 5.38l3.98-3.09z"/>
                                            <path fill="#EA4335" d="M12 4.75c1.77 0 3.35.61 4.6 1.8l3.42-3.42C17.95 1.19 15.24 0 12 0 7.31 0 3.26 2.7 1.29 6.62l3.98 3.09c.95-2.85 3.6-4.96 6.73-4.96z"/>
                                        </svg>
                                        <span>Lanjutkan dengan Google</span>
                                    </a>
                                    <a href="/masuk?next=<?= rawurlencode($currentCheckoutUrl) ?>" class="btn btn-outline">
                                        Masuk / Daftar Email
                                    </a>
                                <?php else: ?>
                                    <a href="/masuk?tab=login&next=<?= rawurlencode($currentCheckoutUrl) ?>" class="btn btn-outline">
                                        Masuk dengan Email
                                    </a>
                                    <a href="/masuk?tab=register&next=<?= rawurlencode($currentCheckoutUrl) ?>" class="btn btn-primary">
                                        Daftar Cepat (30 Detik)
                                    </a>
                                <?php endif; ?>
                            </div>
                            <small>Semua pesanan, License Key, &amp; unduhan <code>.zip</code> otomatis tersimpan di akun Anda.</small>
                        </div>

                        <div class="divider-or"><span>atau checkout cepat tanpa login (cukup 3 kolom)</span></div>

                        <div class="form-grid-3">
                            <div class="form-group" style="margin-bottom:0;">
                                <label for="school_name">Nama Sekolah / Pemesan <span class="req">*</span></label>
                                <input type="text" id="school_name" name="school_name" required placeholder="Contoh: MTsN 1 Nusantara" value="<?= Helpers::e($schoolVal ?: $nameVal) ?>">
                            </div>
                            <div class="form-group" style="margin-bottom:0;">
                                <label for="customer_email">Email <span class="req">*</span></label>
                                <input type="email" id="customer_email" name="customer_email" required placeholder="operator@sekolah.sch.id" value="<?= Helpers::e($emailVal) ?>">
                            </div>
                            <div class="form-group" style="margin-bottom:0;">
                                <label for="customer_whatsapp">WhatsApp <span class="req">*</span></label>
                                <input type="tel" id="customer_whatsapp" name="customer_whatsapp" required placeholder="0812xxxxxxxx" value="<?= Helpers::e($waVal) ?>">
                            </div>
                        </div>
                    <?php endif; ?>

                    <!-- Domain Lisensi & Upgrade Key -->
                    <div class="form-grid-2" style="margin-top:14px;">
                        <div class="form-group" style="margin-bottom:0;">
                            <label for="target_domain">Domain Website Sekolah <span style="font-weight:400; color:var(--muted);">(Opsional — auto-ikat saat aktivasi)</span></label>
                            <input type="text" id="target_domain" name="target_domain" placeholder="contoh: min1contoh.sch.id" value="<?= Helpers::e($domainVal) ?>">
                            <small class="field-help">1 License Key berlaku untuk 1 domain produksi. Jika domain belum siap, boleh dikosongkan dan otomatis terikat saat aktivasi pertama.</small>
                        </div>
                        <div class="form-group" style="margin-bottom:0;">
                            <label for="existing_license_key">License Key Lama <span style="font-weight:400; color:var(--muted);">(Isi jika menambah add-on ke lisensi lama)</span></label>
                            <input type="text" id="existing_license_key" name="existing_license_key" placeholder="OPKIT-XXXX-XXXX-XXXX-XXXX" value="<?= Helpers::e($licenseVal) ?>">
                            <small class="field-help">Kosongkan bila ini pembelian pertama — License Key baru akan diterbitkan otomatis.</small>
                        </div>
                    </div>

                    <details class="optional-details" <?= !empty($old['notes']) ? 'open' : '' ?>>
                        <summary>Catatan Tambahan (Opsional)</summary>
                        <div class="form-group" style="margin-top:12px; margin-bottom:0;">
                            <label for="notes">Catatan untuk Admin</label>
                            <input type="text" id="notes" name="notes" placeholder="Misal: Pakai hosting Domainesia & RDM..." value="<?= Helpers::e((string) ($old['notes'] ?? '')) ?>">
                        </div>
                    </details>
                </div>

                <!-- Step 3: Pilih Metode Pembayaran Otomatis -->
                <div class="card-panel">
                    <div class="card-panel-head">
                        <span class="step-badge">3</span>
                        <div>
                            <h2>Metode Pembayaran Otomatis</h2>
                            <p>Pilih QRIS, GoPay, atau DANA — terkonfirmasi otomatis.</p>
                        </div>
                    </div>

                    <div class="payment-methods-grid">
                        <?php foreach ($paymentMethods as $pm): ?>
                            <label class="payment-option <?= $selectedMethod === $pm['key'] ? 'active' : '' ?>">
                                <input type="radio" name="payment_method" value="<?= Helpers::e($pm['key']) ?>" <?= $selectedMethod === $pm['key'] ? 'checked' : '' ?>>
                                <div class="payment-option-body">
                                    <div class="payment-option-head">
                                        <span class="pay-logo pay-logo-<?= Helpers::e($pm['key']) ?>"><?= Helpers::e($pm['short']) ?></span>
                                        <strong><?= Helpers::e($pm['label']) ?></strong>
                                        <span class="badge badge-soft"><?= Helpers::e($pm['badge']) ?></span>
                                    </div>
                                    <p><?= Helpers::e($pm['subtitle']) ?></p>
                                </div>
                            </label>
                        <?php endforeach; ?>
                    </div>

                    <?php if ($provider === 'simulation'): ?>
                        <div class="info-banner">
                            <strong>Catatan:</strong> Pembayaran sedang dalam mode simulasi pengujian. Ubah ke <strong>Tripay</strong> di <code>/admin/settings</code> untuk transaksi asli.
                        </div>
                    <?php elseif (empty($paymentReady)): ?>
                        <div class="info-banner">
                            Pembayaran otomatis sedang dipersiapkan. Jika mengalami kendala saat klik Bayar Sekarang, silakan klik tombol <strong>Tanya Admin via WhatsApp</strong> di samping.
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Sticky Order Summary -->
            <aside class="checkout-sidebar">
                <div class="summary-card">
                    <h3>Ringkasan Pembayaran</h3>
                    <div class="summary-items" data-checkout-summary-items></div>
                    <div class="summary-row">
                        <span>Biaya Admin Gateway</span>
                        <strong class="text-emerald">Gratis</strong>
                    </div>
                    <div class="summary-total">
                        <span>Total Tagihan</span>
                        <strong data-checkout-total>Rp 0</strong>
                    </div>

                    <button type="submit" class="btn btn-primary btn-block btn-lg">
                        Bayar Sekarang &rarr;
                    </button>

                    <div class="divider-or"><span>atau butuh bantuan?</span></div>

                    <a
                        href="<?= Helpers::e(Helpers::whatsappUrl($waPhone, 'Halo Admin Operator Kit (opkit.web.id), saya ingin dibantu proses pemesanan Website Sekolah.')) ?>"
                        target="_blank"
                        rel="noopener"
                        class="btn btn-wa-outline btn-block"
                        data-checkout-wa-btn
                    >
                        <?= Helpers::iconSvg('whatsapp', 'icon-sm') ?>
                        Tanya Admin via WhatsApp
                    </a>
                </div>
            </aside>
        </form>
    </div>
</section>
