<?= $this->extend('admin/layout') ?>
<?= $this->section('content') ?>
<div class="admin-heading"><div><h1>Laporan transaksi</h1><p class="muted">Berdasarkan tanggal pembuatan pesanan, dalam WIB.</p></div></div>
<form method="get" class="admin-filters card" action="<?= esc(site_url('admin/laporan'), 'attr') ?>">
    <div><label for="from">Dari tanggal</label><input id="from" name="from" type="date" value="<?= esc($from, 'attr') ?>" required></div>
    <div><label for="to">Sampai tanggal</label><input id="to" name="to" type="date" value="<?= esc($to, 'attr') ?>" required></div><button type="submit">Tampilkan</button>
    <a href="<?= esc(site_url('admin/laporan/ekspor') . '?' . http_build_query(compact('from', 'to')), 'attr') ?>">Unduh CSV</a>
</form>
<section class="card"><p>Nilai transaksi selesai ditampilkan terpisah dari pesanan aktif dan batal. Status selesai tidak otomatis berarti COD sudah dibayar.</p>
<div class="admin-table-wrap"><table class="admin-table"><thead><tr><th>Status</th><th>Jumlah pesanan</th><th>Nilai termasuk ongkos antar</th></tr></thead><tbody>
<?php foreach ($rows as $row): ?><tr><td><?= esc(\App\Libraries\OrderWorkflow::STATUS[$row['status']]) ?></td><td><?= esc($row['quantity']) ?></td><td><?= esc(marketplace_rupiah($row['amount'])) ?></td></tr><?php endforeach ?>
</tbody></table></div><?php if ($rows === []): ?><p>Belum ada pesanan dalam periode ini.</p><?php endif ?></section>
<?= $this->endSection() ?>
