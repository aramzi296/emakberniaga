<?php
use App\Libraries\BatchSchedule;
use App\Libraries\OrderWorkflow;
$columns = match ($section) {
    'warga' => ['name' => 'Nama', 'whatsapp_number' => 'WhatsApp', 'housing_complex' => 'Perumahan', 'is_verified' => 'Terverifikasi', 'is_active' => 'Aktif', 'role' => 'Peran'],
    'lapak' => ['shop_name' => 'Lapak', 'person_name' => 'Pemilik', 'is_open' => 'Buka', 'is_suspended' => 'Ditangguhkan'],
    'produk' => ['name' => 'Produk', 'shop_name' => 'Lapak', 'price' => 'Harga', 'is_archived' => 'Diarsipkan'],
    'batch' => ['product_name' => 'Produk', 'shop_name' => 'Lapak', 'batch_type' => 'Jenis', 'sale_date' => 'Tanggal jual', 'remaining_stock' => 'Sisa porsi', 'is_open' => 'Buka'],
    'pesanan' => ['order_code' => 'Kode', 'person_name' => 'Pembeli', 'shop_name' => 'Lapak', 'status' => 'Status', 'total_amount' => 'Total', 'payment_status' => 'COD'],
    'kategori' => ['name' => 'Kategori', 'slug' => 'Slug', 'is_archived' => 'Diarsipkan'],
    default => ['created_at' => 'Waktu WIB', 'person_name' => 'Admin', 'entity' => 'Data', 'entity_id' => 'ID data', 'reason' => 'Alasan'],
};
$statuses = match ($section) {
    'pesanan' => OrderWorkflow::STATUS,
    'warga' => ['belum-verifikasi' => 'Belum terverifikasi', 'nonaktif' => 'Nonaktif'],
    'lapak' => ['ditangguhkan' => 'Ditangguhkan'],
    'produk', 'kategori' => ['arsip' => 'Diarsipkan'], default => [],
};
?>
<?= $this->extend('admin/layout') ?>
<?= $this->section('content') ?>
<div class="admin-heading"><div><h1><?= esc($title) ?></h1><p class="muted"><?= esc($total) ?> data ditemukan</p></div>
<?php if ($section === 'kategori'): ?><a class="action-link primary" href="<?= esc(site_url('admin/kategori/baru'), 'attr') ?>">Tambah kategori</a><?php endif ?></div>
<form class="admin-filters card" method="get" action="<?= esc(site_url('admin/' . $section), 'attr') ?>">
    <div><label for="q">Cari data</label><input id="q" name="q" maxlength="100" value="<?= esc($q, 'attr') ?>" placeholder="Nama<?= $section === 'pesanan' ? ', kode pesanan, atau lapak' : ' atau kata kunci' ?>"></div>
    <?php if ($statuses !== []): ?><div><label for="status">Status</label><select name="status" id="status"><option value="">Semua status</option>
    <?php foreach ($statuses as $value => $label): ?><option value="<?= esc($value, 'attr') ?>" <?= $status === $value ? 'selected' : '' ?>><?= esc($label) ?></option><?php endforeach ?></select></div><?php endif ?>
    <button type="submit">Terapkan</button><a href="<?= esc(site_url('admin/' . $section), 'attr') ?>">Reset</a>
</form>
<section class="card">
<?php if ($rows === []): ?><p class="admin-empty">Tidak ada data yang cocok dengan pencarian.</p><?php else: ?>
<div class="admin-table-wrap" role="region" aria-label="Daftar <?= esc($title, 'attr') ?>" tabindex="0"><table class="admin-table"><thead><tr>
<?php foreach ($columns as $label): ?><th scope="col"><?= esc($label) ?></th><?php endforeach ?><th scope="col">Tindakan</th></tr></thead><tbody>
<?php foreach ($rows as $row): ?><tr>
<?php foreach ($columns as $key => $label): ?><td>
<?php if (str_starts_with($key, 'is_')): ?><span class="admin-badge <?= $row[$key] === 't' ? 'badge-yes' : '' ?>"><?= $row[$key] === 't' ? 'Ya' : 'Tidak' ?></span>
<?php elseif (in_array($key, ['price', 'total_amount'], true)): ?><?= esc(marketplace_rupiah($row[$key])) ?>
<?php elseif ($key === 'status'): ?><?= esc(OrderWorkflow::STATUS[$row[$key]]) ?>
<?php elseif ($key === 'batch_type'): ?><?= esc(BatchSchedule::TYPES[$row[$key]]) ?>
<?php elseif ($key === 'created_at'): ?><?= esc(BatchSchedule::display($row[$key])) ?>
<?php elseif ($key === 'payment_status'): ?><?= $row[$key] === 'PAID' ? 'Dibayar' : 'Belum dibayar' ?>
<?php else: ?><?= esc($row[$key] ?? '—') ?><?php endif ?></td><?php endforeach ?>
<td><a href="<?= esc(site_url('admin/' . $section . '/' . $row['id']), 'attr') ?>"><?= $section === 'aktivitas' ? 'Rincian' : 'Kelola' ?><span class="admin-sr"> <?= esc($row['name'] ?? $row['order_code'] ?? '#' . $row['id']) ?></span></a></td>
</tr><?php endforeach ?></tbody></table></div><?php endif ?>
<nav class="admin-pagination" aria-label="Halaman data">
    <?php if ($page > 1): ?><a href="<?= esc(site_url('admin/' . $section) . '?' . http_build_query(['q' => $q, 'status' => $status, 'page' => $page - 1]), 'attr') ?>">Sebelumnya</a><?php endif ?>
    <span>Halaman <?= esc($page) ?> dari <?= max(1, (int) ceil($total / 25)) ?></span>
    <?php if ($page * 25 < $total): ?><a href="<?= esc(site_url('admin/' . $section) . '?' . http_build_query(['q' => $q, 'status' => $status, 'page' => $page + 1]), 'attr') ?>">Berikutnya</a><?php endif ?>
</nav></section>
<?= $this->endSection() ?>
