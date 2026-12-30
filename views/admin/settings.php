<?php

use OpKit\Helpers;

$provider = $settings['payment_provider'] ?? 'tripay';
$tripayQris = $settings['tripay_qris_channel'] ?? 'QRIS2';
?>

<form method="POST" action="/admin/settings">
    <input type="hidden" name="_csrf" value="<?= Helpers::e(Helpers::csrfToken()) ?>">

    <div class="admin-panel-card">
        <div class="admin-card-head">
            <div>
                <h2>Identitas Toko, WhatsApp &amp; Link Demo</h2>
                <p>Ubah nomor WhatsApp, link demo, dan informasi brand <strong>opkit.web.id</strong> dari sini.</p>
            </div>
        </div>

        <div class="form-grid-2">
            <div class="form-group">
                <label for="brand_name">Nama Brand</label>
                <input type="text" id="brand_name" name="brand_name" value="<?= Helpers::e($settings['brand_name'] ?? 'Operator Kit') ?>">
            </div>
            <div class="form-group">
                <label for="brand_domain">Domain Resmi</label>
                <input type="text" id="brand_domain" name="brand_domain" value="<?= Helpers::e($settings['brand_domain'] ?? 'opkit.web.id') ?>">
            </div>
            <div class="form-group">
                <label for="whatsapp_number">Nomor WhatsApp (Format 628xxx)</label>
                <input type="text" id="whatsapp_number" name="whatsapp_number" value="<?= Helpers::e($settings['whatsapp_number'] ?? '') ?>">
                <small class="field-help">Dipakai untuk tombol Chat Langsung WA, widget melayang, dan order WA.</small>
            </div>
            <div class="form-group">
                <label for="whatsapp_display">Tampilan Nomor WA</label>
                <input type="text" id="whatsapp_display" name="whatsapp_display" value="<?= Helpers::e($settings['whatsapp_display'] ?? '') ?>">
            </div>
            <div class="form-group">
                <label for="demo_url">URL Demo Aplikasi</label>
                <input type="url" id="demo_url" name="demo_url" value="<?= Helpers::e($settings['demo_url'] ?? '') ?>">
            </div>
            <div class="form-group">
                <label for="support_email">Email Support</label>
                <input type="email" id="support_email" name="support_email" value="<?= Helpers::e($settings['support_email'] ?? '') ?>">
            </div>
        </div>

        <div class="form-group">
            <label for="whatsapp_default_message">Pesan Default Chat WhatsApp</label>
            <textarea id="whatsapp_default_message" name="whatsapp_default_message" rows="2"><?= Helpers::e($settings['whatsapp_default_message'] ?? '') ?></textarea>
        </div>

        <div class="form-group">
            <label for="footer_note">Deskripsi Singkat Footer</label>
            <input type="text" id="footer_note" name="footer_note" value="<?= Helpers::e($settings['footer_note'] ?? '') ?>">
        </div>
    </div>

    <div class="admin-panel-card" style="margin-top:20px;">
        <div class="admin-card-head">
            <div>
                <h2>Payment Gateway Otomatis (QRIS / GoPay / DANA)</h2>
                <p>Pilih <strong>Simulasi</strong> untuk pengujian lokal, atau sambungkan ke <strong>Midtrans / Tripay</strong> untuk menerima pembayaran otomatis sungguhan.</p>
            </div>
        </div>

        <div class="form-grid-2">
            <div class="form-group">
                <label for="payment_provider">Provider Pembayaran Aktif</label>
                <select id="payment_provider" name="payment_provider">
                    <option value="doku" <?= $provider === 'doku' ? 'selected' : '' ?>>DOKU Checkout (QRIS, DANA, GoPay via QRIS, &amp; VA Bank)</option>
                    <option value="midtrans" <?= $provider === 'midtrans' ? 'selected' : '' ?>>Midtrans Core API / Snap (QRIS &amp; GoPay)</option>
                    <option value="tripay" <?= $provider === 'tripay' ? 'selected' : '' ?>>Tripay Payment Gateway (QRIS, GoPay via QRIS, &amp; DANA)</option>
                    <option value="simulation" <?= $provider === 'simulation' ? 'selected' : '' ?>>Mode Simulasi Pengujian (Khusus Uji Lokal)</option>
                </select>
            </div>
            <div class="form-group">
                <label for="payment_expiry_hours">Batas Waktu Pembayaran (Jam)</label>
                <input type="number" id="payment_expiry_hours" name="payment_expiry_hours" min="1" max="168" value="<?= Helpers::e($settings['payment_expiry_hours'] ?? '24') ?>">
            </div>
        </div>

        <div class="checkbox-row" style="margin-bottom:16px;">
            <label><input type="checkbox" name="payment_sandbox" value="1" <?= ($settings['payment_sandbox'] ?? '0') === '1' ? 'checked' : '' ?>> Gunakan Mode Sandbox Payment Gateway (biarkan TIDAK dicentang untuk terima pembayaran asli)</label>
        </div>

        <div class="gateway-grid">
            <div class="gateway-box" style="border-color: var(--primary); background:#f6fefb;">
                <h3>Konfigurasi Tripay (Utama)</h3>
                <p class="field-help">Callback URL di Dashboard Tripay:<br><code><?= Helpers::e(Helpers::baseUrl('/api/webhook/tripay')) ?></code></p>
                <div class="form-group">
                    <label for="tripay_api_key">API Key</label>
                    <input type="text" id="tripay_api_key" name="tripay_api_key" value="<?= Helpers::e($settings['tripay_api_key'] ?? '') ?>" placeholder="Masukkan API Key Produksi Tripay">
                </div>
                <div class="form-group">
                    <label for="tripay_private_key">Private Key</label>
                    <input type="text" id="tripay_private_key" name="tripay_private_key" value="<?= Helpers::e($settings['tripay_private_key'] ?? '') ?>" placeholder="Masukkan Private Key Produksi Tripay">
                </div>
                <div class="form-group">
                    <label for="tripay_merchant_code">Merchant Code</label>
                    <input type="text" id="tripay_merchant_code" name="tripay_merchant_code" value="<?= Helpers::e($settings['tripay_merchant_code'] ?? '') ?>" placeholder="Contoh: T12345">
                </div>
                <div class="form-group" style="margin-bottom:0;">
                    <label for="tripay_qris_channel">Kode Channel QRIS Tripay</label>
                    <select id="tripay_qris_channel" name="tripay_qris_channel">
                        <option value="QRIS2" <?= $tripayQris === 'QRIS2' ? 'selected' : '' ?>>QRIS2 (QRIS Semua E-Wallet &amp; Bank — Default Tripay)</option>
                        <option value="QRIS" <?= $tripayQris === 'QRIS' ? 'selected' : '' ?>>QRIS (QRIS Customizable)</option>
                        <option value="QRISC" <?= $tripayQris === 'QRISC' ? 'selected' : '' ?>>QRISC (QRIS Customizable v2)</option>
                    </select>
                    <small class="field-help">Sesuaikan dengan kode channel QRIS yang aktif di merchant Tripay Anda.</small>
                </div>
            </div>

            <div class="gateway-box">
                <h3>Konfigurasi Midtrans (QRIS &amp; GoPay)</h3>
                <p class="field-help">Webhook / Payment Notification URL di Dashboard Midtrans:<br><code><?= Helpers::e(Helpers::baseUrl('/api/webhook/midtrans')) ?></code></p>
                <div class="form-group">
                    <label for="midtrans_server_key">Server Key (Core API = Write)</label>
                    <input type="text" id="midtrans_server_key" name="midtrans_server_key" value="<?= Helpers::e($settings['midtrans_server_key'] ?? '') ?>" placeholder="SB-Mid-server-... atau Mid-server-...">
                </div>
                <div class="form-group">
                    <label for="midtrans_signature_key">Signature Secret Key (untuk verifikasi Webhook)</label>
                    <input type="text" id="midtrans_signature_key" name="midtrans_signature_key" value="<?= Helpers::e($settings['midtrans_signature_key'] ?? '') ?>" placeholder="Tempel Signature Secret Key dari General Credentials">
                    <small class="field-help">Wajib diisi jika memakai tampilan baru Midtrans (Multi-Server Key).</small>
                </div>
                <div class="form-group">
                    <label for="midtrans_client_key">Client Key</label>
                    <input type="text" id="midtrans_client_key" name="midtrans_client_key" value="<?= Helpers::e($settings['midtrans_client_key'] ?? '') ?>" placeholder="SB-Mid-client-... atau Mid-client-...">
                </div>
                <div class="form-group" style="margin-bottom:0;">
                    <label for="midtrans_merchant_id">Merchant ID (Opsional)</label>
                    <input type="text" id="midtrans_merchant_id" name="midtrans_merchant_id" value="<?= Helpers::e($settings['midtrans_merchant_id'] ?? '') ?>" placeholder="G123456789 (boleh dikosongkan)">
                </div>
            </div>

            <div class="gateway-box" style="border-color: #dc2626; background:#fffafa; grid-column: 1 / -1;">
                <h3>Konfigurasi DOKU Checkout (Jokul)</h3>
                <p class="field-help">Notification / Webhook URL di Dashboard DOKU:<br><code><?= Helpers::e(Helpers::baseUrl('/api/webhook/doku')) ?></code></p>
                <div class="form-grid-2">
                    <div class="form-group" style="margin-bottom:0;">
                        <label for="doku_client_id">Client ID</label>
                        <input type="text" id="doku_client_id" name="doku_client_id" value="<?= Helpers::e($settings['doku_client_id'] ?? '') ?>" placeholder="Contoh: BRN-0209-1700000000000">
                    </div>
                    <div class="form-group" style="margin-bottom:0;">
                        <label for="doku_secret_key">Secret Key</label>
                        <input type="text" id="doku_secret_key" name="doku_secret_key" value="<?= Helpers::e($settings['doku_secret_key'] ?? '') ?>" placeholder="Contoh: SK-xxxxxxxxxxxx">
                    </div>
                </div>
                <small class="field-help" style="margin-top:8px;">Diambil dari Dashboard DOKU &rarr; Menu <strong>Integration &rarr; Credentials</strong> (Sandbox atau Production sesuai checkbox Mode Sandbox di atas).</small>
            </div>
        </div>
    </div>

    <div class="admin-panel-card" style="margin-top:20px;">
        <div class="admin-card-head">
            <div>
                <h2>Login Pembeli dengan Google (Google OAuth 2.0)</h2>
                <p>Memungkinkan pembeli masuk 1 klik pakai akun Google saat checkout tanpa mengetik form panjang. Jika dikosongkan, tombol Google otomatis berjalan pada mode simulasi lokal.</p>
            </div>
        </div>
        <p class="field-help" style="margin-bottom:14px;">
            Masukkan URL berikut ke <strong>Authorized redirect URIs</strong> di Google Cloud Console:<br>
            <code><?= Helpers::e(Helpers::baseUrl('/auth/google/callback')) ?></code>
        </p>
        <div class="form-grid-2">
            <div class="form-group">
                <label for="google_client_id">Google Client ID</label>
                <input type="text" id="google_client_id" name="google_client_id" value="<?= Helpers::e($settings['google_client_id'] ?? '') ?>" placeholder="1234567890-xxxxx.apps.googleusercontent.com">
            </div>
            <div class="form-group">
                <label for="google_client_secret">Google Client Secret</label>
                <input type="text" id="google_client_secret" name="google_client_secret" value="<?= Helpers::e($settings['google_client_secret'] ?? '') ?>" placeholder="GOCSPX-...">
            </div>
        </div>
    </div>

    <div class="admin-panel-card" style="margin-top:20px;">
        <h3>Keamanan Akun Admin</h3>
        <p class="field-help" style="margin-bottom:14px;">Demi keamanan, ubah email &amp; password default admin Anda. Untuk mengubah keduanya, wajib masukkan <strong>Password Admin Saat Ini</strong>.</p>
        <div class="form-grid-2">
            <div class="form-group">
                <label for="new_admin_email">Email Login Admin</label>
                <input type="email" id="new_admin_email" name="new_admin_email" value="<?= Helpers::e((string) ($_SESSION['admin_email'] ?? '')) ?>" placeholder="email-pribadi-anda@domain.com">
            </div>
            <div class="form-group">
                <label for="current_admin_password">Password Admin Saat Ini (Wajib jika ubah email/password)</label>
                <input type="password" id="current_admin_password" name="current_admin_password" autocomplete="current-password" placeholder="Masukkan password saat ini">
            </div>
        </div>
        <div class="form-group" style="max-width:460px;">
            <label for="new_admin_password">Password Admin Baru (Opsional, minimal 10 karakter)</label>
            <input type="password" id="new_admin_password" name="new_admin_password" autocomplete="new-password" placeholder="Kosongkan jika tidak ingin mengganti password">
        </div>
        <div style="display:flex; gap:10px; flex-wrap:wrap; align-items:center;">
            <button type="submit" class="btn btn-primary">Simpan Semua Pengaturan</button>
        </div>
    </div>
</form>

<div class="admin-panel-card" style="margin-top:20px;">
    <div class="admin-card-head" style="margin-bottom:0;">
        <div>
            <h3>Uji Koneksi Payment Gateway</h3>
            <p>Setelah menyimpan key di atas, klik tombol sesuai gateway yang Anda gunakan untuk memastikan koneksi API aktif.</p>
        </div>
        <div class="admin-head-actions">
            <form method="POST" action="/admin/settings/test-doku">
                <input type="hidden" name="_csrf" value="<?= Helpers::e(Helpers::csrfToken()) ?>">
                <button type="submit" class="btn btn-primary btn-sm">Uji Koneksi DOKU</button>
            </form>
            <form method="POST" action="/admin/settings/test-midtrans">
                <input type="hidden" name="_csrf" value="<?= Helpers::e(Helpers::csrfToken()) ?>">
                <button type="submit" class="btn btn-outline btn-sm">Uji Koneksi Midtrans</button>
            </form>
            <form method="POST" action="/admin/settings/test-tripay">
                <input type="hidden" name="_csrf" value="<?= Helpers::e(Helpers::csrfToken()) ?>">
                <button type="submit" class="btn btn-emerald btn-sm">Uji Koneksi Tripay</button>
            </form>
        </div>
    </div>
</div>

<?php if (!empty($webhookLogs)): ?>
    <div class="admin-panel-card" style="margin-top:20px;">
        <h3>Log Webhook Pembayaran Terbaru</h3>
        <div class="table-wrap" style="margin-top:12px;">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Waktu</th>
                        <th>Provider</th>
                        <th>Order</th>
                        <th>Catatan</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($webhookLogs as $log): ?>
                        <tr>
                            <td><?= Helpers::e($log['created_at']) ?></td>
                            <td><span class="badge badge-soft"><?= Helpers::e($log['provider']) ?></span></td>
                            <td><code><?= Helpers::e((string) ($log['order_code'] ?? '-')) ?></code></td>
                            <td><?= Helpers::e((string) $log['notes']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endif; ?>
