<?= $this->extend('admin/layout') ?>
<?= $this->section('content') ?>
<div class="admin-heading"><div><p class="admin-eyebrow">Dapur Bukit Tempayan</p><h1>Ringkasan operasional</h1><p class="muted"><?= esc(\App\Libraries\BatchSchedule::now()->format('d/m/Y')) ?> · WIB</p></div></div>
<div class="admin-stats">
    <?php foreach ([['Pesanan hari ini', $stats['orders_today'], 'pesanan'],
        ['Nilai pesanan selesai hari ini', marketplace_rupiah($stats['completed_value']), 'laporan'],
        ['Lapak sedang buka', $stats['open_shops'], 'lapak'],
        ['Warga menunggu verifikasi', $stats['unverified'], 'warga?status=belum-verifikasi'],
        ['Tenggat pesanan terlewati', $stats['overdue'], 'pesanan?status=PENDING']] as [$label, $value, $path]): ?>
        <a class="admin-stat" href="<?= esc(site_url('admin/' . $path), 'attr') ?>"><span><?= esc($label) ?></span><strong><?= esc($value) ?></strong></a>
    <?php endforeach ?>
</div>
<section class="card"><div class="heading-row"><h2>Pesanan terbaru</h2><a href="<?= esc(site_url('admin/pesanan'), 'attr') ?>">Lihat semua</a></div>
<p class="muted">Nilai ringkasan dihitung dari pesanan yang dibuat hari ini. Pesanan batal tidak masuk nilai transaksi selesai.</p>
<?php if ($recent === []): ?><p>Belum ada pesanan.</p><?php endif ?>
<div class="admin-table-wrap"><table class="admin-table"><thead><tr><th>Kode</th><th>Lapak</th><th>Status</th><th>Total</th></tr></thead><tbody>
<?php foreach (array_slice($recent, 0, 8) as $row): ?><tr>
    <td><a href="<?= esc(site_url('admin/pesanan/' . $row['id']), 'attr') ?>"><?= esc($row['order_code']) ?></a></td>
    <td><?= esc($row['shop_name']) ?></td><td><?= esc(\App\Libraries\OrderWorkflow::STATUS[$row['status']]) ?></td><td><?= esc(marketplace_rupiah($row['total_amount'])) ?></td>
</tr><?php endforeach ?>
</tbody></table></div></section>
<?= $this->endSection() ?>
