<?php

use OpKit\Helpers;

$isReg = ($tab ?? 'login') === 'register';
$nextUrl = $next ?? '/akun';
$googleUrl = '/auth/google?next=' . rawurlencode($nextUrl);
?>

<section class="section-sm">
    <div class="container">
        <div class="auth-card">
            <div class="auth-header">
                <h1><?= $isReg ? 'Buat Akun Pembeli' : 'Masuk ke Akun Pembeli' ?></h1>
                <p>Masuk sekali saja — tidak perlu isi form berulang saat checkout, dan semua file <code>.zip</code> serta License Key tersimpan otomatis di akun Anda.</p>
            </div>

            <?php if (!empty($googleConfigured)): ?>
                <!-- 1-Click Google Login Button (Aktif saat Client ID & Secret diisi di Admin) -->
                <a href="<?= Helpers::e($googleUrl) ?>" class="btn-google">
                    <svg width="20" height="20" viewBox="0 0 24 24" aria-hidden="true">
                        <path fill="#4285F4" d="M23.49 12.27c0-.79-.07-1.54-.2-2.27H12v4.51h6.47c-.29 1.48-1.14 2.73-2.4 3.58v3h3.86c2.26-2.09 3.56-5.17 3.56-8.82z"/>
                        <path fill="#34A853" d="M12 24c3.24 0 5.95-1.08 7.93-2.91l-3.86-3c-1.08.72-2.45 1.16-4.07 1.16-3.13 0-5.78-2.11-6.73-4.96H1.29v3.09C3.26 21.3 7.31 24 12 24z"/>
                        <path fill="#FBBC05" d="M5.27 14.29c-.25-.72-.38-1.49-.38-2.29s.14-1.57.38-2.29V6.62H1.29C.47 8.24 0 10.06 0 12s.47 3.76 1.29 5.38l3.98-3.09z"/>
                        <path fill="#EA4335" d="M12 4.75c1.77 0 3.35.61 4.6 1.8l3.42-3.42C17.95 1.19 15.24 0 12 0 7.31 0 3.26 2.7 1.29 6.62l3.98 3.09c.95-2.85 3.6-4.96 6.73-4.96z"/>
                    </svg>
                    <span>Lanjutkan dengan Google</span>
                </a>

                <div class="divider-or"><span>atau gunakan email</span></div>
            <?php endif; ?>

            <div class="auth-tabs">
                <a href="/masuk?tab=login&next=<?= rawurlencode($nextUrl) ?>" class="auth-tab <?= !$isReg ? 'active' : '' ?>">Masuk Email</a>
                <a href="/masuk?tab=register&next=<?= rawurlencode($nextUrl) ?>" class="auth-tab <?= $isReg ? 'active' : '' ?>">Daftar Baru</a>
            </div>

            <?php if (!$isReg): ?>
                <form method="POST" action="/masuk">
                    <input type="hidden" name="_csrf" value="<?= Helpers::e(Helpers::csrfToken()) ?>">
                    <input type="hidden" name="next" value="<?= Helpers::e($nextUrl) ?>">

                    <div class="form-group">
                        <label for="login_email">Email</label>
                        <input type="email" id="login_email" name="email" required placeholder="operator@sekolah.sch.id">
                    </div>
                    <div class="form-group">
                        <label for="login_password">Password</label>
                        <input type="password" id="login_password" name="password" required placeholder="Masukkan password">
                    </div>
                    <button type="submit" class="btn btn-primary btn-block btn-lg">Masuk dengan Email &rarr;</button>
                </form>
            <?php else: ?>
                <form method="POST" action="/daftar">
                    <input type="hidden" name="_csrf" value="<?= Helpers::e(Helpers::csrfToken()) ?>">
                    <input type="hidden" name="next" value="<?= Helpers::e($nextUrl) ?>">

                    <div class="form-group">
                        <label for="reg_name">Nama Lengkap / Operator</label>
                        <input type="text" id="reg_name" name="name" required placeholder="Contoh: Ahmad Fauzi">
                    </div>
                    <div class="form-group">
                        <label for="reg_email">Email Aktif</label>
                        <input type="email" id="reg_email" name="email" required placeholder="operator@sekolah.sch.id">
                    </div>
                    <div class="form-group">
                        <label for="reg_password">Buat Password (min. 6 karakter)</label>
                        <input type="password" id="reg_password" name="password" required minlength="6" placeholder="Minimal 6 karakter">
                    </div>
                    <button type="submit" class="btn btn-primary btn-block btn-lg">Daftar &amp; Lanjutkan &rarr;</button>
                </form>
            <?php endif; ?>

            <div class="auth-foot-note">
                Atau lanjutkan langsung ke <a href="<?= Helpers::e($nextUrl) ?>">halaman sebelumnya</a> tanpa login.
            </div>
        </div>
    </div>
</section>
