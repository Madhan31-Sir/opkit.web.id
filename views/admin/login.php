<?php

use OpKit\Helpers;

$brandName = $settings['brand_name'] ?? 'Operator Kit';
$flashSuccess = Helpers::flash('success');
$flashError = Helpers::flash('error');
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>Login Admin — <?= Helpers::e($brandName) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= Helpers::e(Helpers::asset('/assets/css/style.css')) ?>">
</head>
<body class="login-body">
    <div class="login-card">
        <div class="brand" style="justify-content:center; margin-bottom:20px;">
            <span class="brand-mark">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2 2 7l10 5 10-5-10-5Z"/><path d="m2 17 10 5 10-5"/><path d="m2 12 10 5 10-5"/></svg>
            </span>
            <span class="brand-text">
                <strong><?= Helpers::e($brandName) ?></strong>
                <small>Admin Panel</small>
            </span>
        </div>

        <h1 style="text-align:center; font-size:1.35rem; margin-bottom:6px;">Masuk ke Admin Panel</h1>
        <p style="text-align:center; color:var(--muted); font-size:0.9rem; margin-bottom:20px;">Kelola modul .zip, pesanan otomatis, lisensi, dan pengaturan pembayaran.</p>

        <?php if ($flashSuccess): ?>
            <div class="alert alert-success"><?= Helpers::e((string) $flashSuccess) ?></div>
        <?php endif; ?>
        <?php if ($flashError): ?>
            <div class="alert alert-error"><?= Helpers::e((string) $flashError) ?></div>
        <?php endif; ?>

        <form method="POST" action="/admin/login">
            <input type="hidden" name="_csrf" value="<?= Helpers::e(Helpers::csrfToken()) ?>">
            <div class="form-group">
                <label for="email">Email Admin</label>
                <input type="email" id="email" name="email" required autocomplete="username" placeholder="Masukkan email admin">
            </div>
            <div class="form-group">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" required autocomplete="current-password" placeholder="Masukkan password admin">
            </div>
            <button type="submit" class="btn btn-primary btn-block">Masuk Admin Panel</button>
        </form>

        <div style="text-align:center; margin-top:16px;">
            <a href="/" style="font-size:0.88rem; color:var(--muted);">&larr; Kembali ke halaman utama opkit.web.id</a>
        </div>
    </div>
</body>
</html>
