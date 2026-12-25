<?php

use OpKit\Helpers;
?>

<div class="admin-stats-grid">
    <div class="stat-card">
        <span>Total Pendapatan (Lunas)</span>
        <strong><?= Helpers::rupiah($stats['revenue']) ?></strong>
    </div>
    <div class="stat-card">
        <span>Pesanan Lunas</span>
        <strong><?= (int) $stats['paid_orders'] ?></strong>
        <small><?= (int) $stats['pending_orders'] ?> menunggu bayar</small>
    </div>
    <div class="stat-card">
        <span>Modul Aktif Dijual</span>
        <strong><?= (int) $stats['active_modules'] ?></strong>
        <small><a href="/admin/modules/create">+ Tambah modul baru</a></small>
    </div>
    <div class="stat-card">
        <span>Lisensi Sekolah Aktif</span>
        <strong><?= (int) $stats['active_licenses'] ?></strong>
        <small>API: <code>/api/v1/check</code></small>
    </div>
</div>

<div class="admin-panel-card">
    <div class="admin-card-head">
        <div>
            <h2>Pesanan Terbaru</h2>
            <p>Daftar transaksi otomatis (QRIS / GoPay / DANA) yang masuk dari website.</p>
        </div>
        <div class="admin-head-actions">
            <a href="/admin/modules/create" class="btn btn-primary btn-sm">+ Tambah Modul Baru</a>
            <a href="/admin/orders" class="btn btn-outline btn-sm">Semua Pesanan</a>
        </div>
    </div>

    <?php if (empty($recentOrders)): ?>
        <div class="empty-inline">Belum ada pesanan masuk. Coba lakukan test checkout dari halaman depan untuk melihat alur pembayaran otomatis.</div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Kode</th>
                        <th>Sekolah / Pemesan</th>
                        <th>Metode</th>
                        <th>Total</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($recentOrders as $ord): ?>
                        <tr>
                            <td><code><?= Helpers::e($ord['order_code']) ?></code></td>
                            <td>
                                <strong><?= Helpers::e($ord['school_name']) ?></strong><br>
                                <small><?= Helpers::e($ord['customer_name']) ?> &bull; <?= Helpers::e($ord['customer_whatsapp']) ?></small>
                            </td>
                            <td><span class="badge badge-soft"><?= strtoupper(Helpers::e($ord['payment_method'])) ?></span></td>
                            <td><strong><?= Helpers::rupiah($ord['total_amount']) ?></strong></td>
                            <td><span class="status-pill status-<?= strtolower($ord['status']) ?>"><?= Helpers::e($ord['status']) ?></span></td>
                            <td><a href="/order/<?= Helpers::e($ord['order_code']) ?>" target="_blank" class="btn btn-outline btn-xs">Buka Invoice</a></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
