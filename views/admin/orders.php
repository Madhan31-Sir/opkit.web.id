<?php

use OpKit\Helpers;
?>

<div class="admin-panel-card">
    <div class="admin-card-head">
        <div>
            <h2>Pesanan &amp; Transaksi</h2>
            <p>Pantau seluruh transaksi QRIS, GoPay, dan DANA. Pesanan lunas otomatis menerbitkan License Key &amp; tautan download.</p>
        </div>
        <div class="filter-pills">
            <a href="/admin/orders" class="btn btn-xs <?= $statusFilter === '' ? 'btn-primary' : 'btn-outline' ?>">Semua</a>
            <a href="/admin/orders?status=PENDING" class="btn btn-xs <?= $statusFilter === 'PENDING' ? 'btn-primary' : 'btn-outline' ?>">Pending</a>
            <a href="/admin/orders?status=PAID" class="btn btn-xs <?= $statusFilter === 'PAID' ? 'btn-primary' : 'btn-outline' ?>">Lunas</a>
            <a href="/admin/orders?status=CANCELLED" class="btn btn-xs <?= $statusFilter === 'CANCELLED' ? 'btn-primary' : 'btn-outline' ?>">Batal</a>
        </div>
    </div>

    <?php if (empty($orders)): ?>
        <div class="empty-inline">Tidak ada pesanan dengan filter saat ini.</div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Kode &amp; Waktu</th>
                        <th>Sekolah &amp; Kontak</th>
                        <th>Item Dibeli</th>
                        <th>Metode &amp; Total</th>
                        <th>Status &amp; Lisensi</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($orders as $ord): ?>
                        <tr>
                            <td>
                                <code><?= Helpers::e($ord['order_code']) ?></code>
                                <div class="table-sub"><?= Helpers::e($ord['created_at']) ?></div>
                            </td>
                            <td>
                                <strong><?= Helpers::e($ord['school_name']) ?></strong>
                                <div class="table-sub"><?= Helpers::e($ord['customer_name']) ?> &bull; <?= Helpers::e($ord['customer_email']) ?></div>
                                <div class="table-sub">WA: <a target="_blank" href="<?= Helpers::e(Helpers::whatsappUrl($ord['customer_whatsapp'], 'Halo ' . $ord['customer_name'] . ', terkait pesanan ' . $ord['order_code'] . ' di opkit.web.id:')) ?>"><?= Helpers::e($ord['customer_whatsapp']) ?></a></div>
                            </td>
                            <td>
                                <?php foreach ($ord['items'] as $it): ?>
                                    <span class="badge badge-soft" style="margin:2px 2px 2px 0;"><?= Helpers::e($it['module_name']) ?></span>
                                <?php endforeach; ?>
                            </td>
                            <td>
                                <span class="badge badge-ver"><?= strtoupper(Helpers::e($ord['payment_method'])) ?></span>
                                <small>(<?= Helpers::e($ord['payment_provider']) ?>)</small><br>
                                <strong><?= Helpers::rupiah($ord['total_amount']) ?></strong>
                            </td>
                            <td>
                                <span class="status-pill status-<?= strtolower($ord['status']) ?>"><?= Helpers::e($ord['status']) ?></span>
                                <?php if (!empty($ord['license_key'])): ?>
                                    <div class="table-sub"><code><?= Helpers::e($ord['license_key']) ?></code></div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="action-row">
                                    <a href="/order/<?= Helpers::e($ord['order_code']) ?>" target="_blank" class="btn btn-outline btn-xs">Invoice</a>
                                    <?php if ($ord['status'] === 'PENDING'): ?>
                                        <form method="POST" action="/admin/orders/<?= Helpers::e($ord['order_code']) ?>/mark-paid" onsubmit="return confirm('Tandai pesanan ini LUNAS dan terbitkan lisensi?');">
                                            <input type="hidden" name="_csrf" value="<?= Helpers::e(Helpers::csrfToken()) ?>">
                                            <button type="submit" class="btn btn-emerald btn-xs">Tandai Lunas</button>
                                        </form>
                                        <form method="POST" action="/admin/orders/<?= Helpers::e($ord['order_code']) ?>/cancel" onsubmit="return confirm('Batalkan pesanan ini?');">
                                            <input type="hidden" name="_csrf" value="<?= Helpers::e(Helpers::csrfToken()) ?>">
                                            <button type="submit" class="btn btn-danger-soft btn-xs">Batal</button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
