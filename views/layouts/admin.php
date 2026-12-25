<?php

use OpKit\Helpers;

$brandName = $settings['brand_name'] ?? 'Operator Kit';
$activeNav = $activeNav ?? 'dashboard';
$flashSuccess = Helpers::flash('success');
$flashError = Helpers::flash('error');
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= Helpers::e($pageTitle ?? 'Admin Panel — Operator Kit') ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@500;600&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/assets/css/style.css">
</head>
<body class="admin-body">
<div class="admin-shell">
    <aside class="admin-sidebar">
        <a href="/admin" class="brand brand-light admin-brand">
            <span class="brand-mark">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2 2 7l10 5 10-5-10-5Z"/><path d="m2 17 10 5 10-5"/><path d="m2 12 10 5 10-5"/></svg>
            </span>
            <span class="brand-text">
                <strong><?= Helpers::e($brandName) ?></strong>
                <small>Admin Portal</small>
            </span>
        </a>

        <nav class="admin-nav">
            <a href="/admin" class="<?= $activeNav === 'dashboard' ? 'active' : '' ?>">Dashboard</a>
            <a href="/admin/modules" class="<?= $activeNav === 'modules' ? 'active' : '' ?>">Produk &amp; Modul (.zip)</a>
            <a href="/admin/orders" class="<?= $activeNav === 'orders' ? 'active' : '' ?>">Pesanan &amp; Transaksi</a>
            <a href="/admin/licenses" class="<?= $activeNav === 'licenses' ? 'active' : '' ?>">Lisensi Sekolah</a>
            <a href="/admin/settings" class="<?= $activeNav === 'settings' ? 'active' : '' ?>">Pengaturan &amp; Payment</a>
        </nav>

        <div class="admin-sidebar-foot">
            <a href="/" target="_blank" class="btn btn-outline-light btn-sm btn-block">Lihat Website Publik &nearr;</a>
            <form method="POST" action="/admin/logout" style="margin-top: 8px;">
                <button type="submit" class="btn btn-danger-soft btn-sm btn-block">Keluar</button>
            </form>
        </div>
    </aside>

    <div class="admin-main">
        <header class="admin-topbar">
            <div>
                <strong><?= Helpers::e($pageTitle ?? 'Admin Panel') ?></strong>
            </div>
            <div class="admin-user-pill">
                <span><?= Helpers::e((string) ($_SESSION['admin_name'] ?? 'Admin')) ?></span>
                <small><?= Helpers::e((string) ($_SESSION['admin_email'] ?? '')) ?></small>
            </div>
        </header>

        <div class="admin-content">
            <?php if ($flashSuccess): ?>
                <div class="alert alert-success"><?= Helpers::e((string) $flashSuccess) ?></div>
            <?php endif; ?>
            <?php if ($flashError): ?>
                <div class="alert alert-error"><?= Helpers::e((string) $flashError) ?></div>
            <?php endif; ?>

            <?= $content ?>
        </div>
    </div>
</div>
<script src="/assets/js/app.js"></script>
</body>
</html>
