<?php
use App\Models\AdminModel;
use App\Libraries\BatchSchedule;
use App\Libraries\OrderWorkflow;
?>
<?= $this->extend('admin/layout') ?>
<?= $this->section('content') ?>
<a href="<?= esc(site_url('admin/' . ($section === 'pengaturan' ? '' : $section)), 'attr') ?>">Kembali ke <?= $section === 'pengaturan' ? 'ringkasan' : 'daftar' ?></a>
<div class="admin-heading"><h1><?= esc($title) ?></h1><?php if ($id > 0): ?><span class="muted">#<?= esc($id) ?></span><?php endif ?></div>
<?php if ($error !== null): ?><p class="errors" role="alert"><?= esc($error) ?> Nilai terbaru ditampilkan di bawah; silakan periksa kembali.</p><?php endif ?>
<div class="admin-edit-grid"><section class="card">
<?php if ($section === 'warga'): ?><p>Nomor akun: <strong>+<?= esc($record['whatsapp_number']) ?></strong></p><p class="hint">Akun nonaktif tidak dapat masuk. Lapaknya tidak ditampilkan di katalog. Pesanan yang sudah ada tetap tercatat.</p><?php endif ?>
<?php if ($section === 'lapak'): ?><p>Pemilik: <a href="<?= esc(site_url('admin/warga/' . $record['user_id']), 'attr') ?>">Akun #<?= esc($record['user_id']) ?></a></p><p class="hint">Penangguhan menghentikan penjualan meskipun penjual membuka lapaknya kembali.</p><?php endif ?>
<?php if ($section === 'produk'): ?><p>Lapak: <a href="<?= esc(site_url('admin/lapak/' . $record['shop_id']), 'attr') ?>">#<?= esc($record['shop_id']) ?></a></p><p class="hint">Perubahan harga berlaku untuk pemesanan berikutnya. Produk arsip tidak dapat dipesan.</p>
<?php if ($photo = marketplace_photo($record['image_url'])): ?><img class="admin-photo" src="<?= esc($photo, 'attr') ?>" alt="<?= esc($record['name'], 'attr') ?>"><?php endif ?><?php endif ?>
<?php if ($section === 'batch'): ?><dl class="admin-details"><dt>Produk</dt><dd><a href="<?= esc(site_url('admin/produk/' . $record['product_id']), 'attr') ?>">Produk #<?= esc($record['product_id']) ?></a></dd><dt>Jenis</dt><dd><?= esc(BatchSchedule::TYPES[$record['batch_type']]) ?></dd><dt>Tanggal jual</dt><dd><?= esc($record['sale_date']) ?></dd><dt>Stok tersisa</dt><dd><strong><?= esc($record['remaining_stock']) ?> porsi</strong></dd><dt>Jadwal WIB</dt><dd><?= esc(\App\Libraries\CartRules::schedule($record['handoff_starts_at'], $record['handoff_ends_at'])) ?></dd><dt>Batas pemesanan</dt><dd><?= $record['order_cutoff_at'] ? esc(BatchSchedule::display($record['order_cutoff_at'])) . ' WIB' : '—' ?></dd></dl>
<p class="hint">Isi 5 untuk menambah 5 porsi, atau -2 untuk mengurangi 2 porsi. Pembatalan pesanan mengembalikan stok secara otomatis. Perubahan jadwal tidak mengganti jadwal yang telah disimpan pada pesanan. Batas pesan yang diperpendek juga membatasi tenggat pesanan pre-order yang masih menunggu.</p><?php endif ?>
<?php if ($section === 'pengaturan'): ?><p class="hint">Pengaturan berlaku untuk checkout berikutnya. Ongkos dan tenggat pada pesanan yang sudah dibuat tetap tersimpan.</p><?php endif ?>
<?php if ($section === 'kategori'): ?><p class="hint">Kategori arsip beserta produknya disembunyikan dari katalog. Riwayat pesanan tetap tersedia.</p><?php endif ?>
<?php if ($section === 'pesanan'): ?>
<h2><?= esc($record['order_code']) ?></h2><dl class="admin-details">
    <dt>Status</dt><dd><?= esc(OrderWorkflow::STATUS[$record['status']]) ?></dd>
    <dt>Pembeli</dt><dd><a href="<?= esc(site_url('admin/warga/' . $record['buyer_id']), 'attr') ?>">Akun #<?= esc($record['buyer_id']) ?></a></dd>
    <dt>Lapak</dt><dd><a href="<?= esc(site_url('admin/lapak/' . $record['shop_id']), 'attr') ?>">Lapak #<?= esc($record['shop_id']) ?></a></dd>
    <dt>Total</dt><dd><?= esc(marketplace_rupiah($record['total_amount'])) ?></dd>
    <dt>Ongkos antar</dt><dd><?= esc(marketplace_rupiah($record['delivery_fee'])) ?></dd>
    <dt>COD</dt><dd><?= $record['payment_status'] === 'PAID' ? 'Dibayar' : 'Belum dibayar' ?></dd>
    <dt>Serah terima</dt><dd><?= $record['delivery_method'] === 'PICKUP' ? 'Ambil sendiri' : 'Diantar' ?></dd>
    <dt>Alamat pesanan</dt><dd><?= esc($record['pickup_address'] ?? $record['delivery_address']) ?></dd>
    <dt>Jadwal</dt><dd><?= esc(\App\Libraries\CartRules::schedule($record['handoff_starts_at'], $record['handoff_ends_at'])) ?></dd>
    <dt>Tenggat respons</dt><dd><?= esc(BatchSchedule::display($record['seller_response_due_at'])) ?> WIB</dd>
    <dt>Catatan</dt><dd><?= esc($record['notes'] ?? '—') ?></dd>
    <dt>Alasan pembatalan</dt><dd><?= esc(OrderWorkflow::REASONS[$record['cancellation_reason'] ?? ''] ?? $record['cancellation_reason'] ?? '—') ?></dd>
</dl><h3>Item pesanan</h3><ul class="admin-items"><?php foreach ($items as $item): ?><li><?= esc($item['product_name']) ?> × <?= esc($item['quantity']) ?><strong><?= esc(marketplace_rupiah($item['subtotal'])) ?></strong></li><?php endforeach ?></ul>
<p class="hint">Tindakan mengikuti alur pesanan. Pembatalan tersedia saat menunggu penjual dan mengembalikan stok satu kali. Pesanan melewati tenggat akan ditutup sebagai kedaluwarsa.</p>
<?php endif ?>
<?php if ($section === 'aktivitas'): ?>
<p><?= esc($record['reason']) ?></p><p><?= esc(BatchSchedule::display($record['created_at'])) ?> WIB · Admin #<?= esc($record['admin_id']) ?> · <?= esc($record['entity']) ?> #<?= esc($record['entity_id']) ?></p>
<?php foreach (['before_data' => 'Sebelum', 'after_data' => 'Sesudah'] as $key => $label): ?><h3><?= esc($label) ?></h3><pre class="admin-json"><?= esc(json_encode(json_decode($record[$key] ?? 'null'), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) ?></pre><?php endforeach ?>
<?php elseif ($fields !== [] || $actions !== []): ?>
<form method="post" enctype="multipart/form-data" action="<?= esc(site_url('admin/' . $section . '/' . $id), 'attr') ?>">
    <?= csrf_field() ?>
    <input type="hidden" name="version" value="<?= $id > 0 ? esc(AdminModel::version($record), 'attr') : '' ?>">
    <?php foreach ($fields as $key => [$label, $type, $max]): ?>
        <?php if ($type === 'bool'): ?>
            <label class="admin-check"><input type="checkbox" name="<?= esc($key, 'attr') ?>" value="1" <?= ($record[$key] ?? 'f') === 't' ? 'checked' : '' ?>> <?= esc($label) ?></label>
        <?php else: ?>
            <label for="<?= esc($key, 'attr') ?>"><?= esc($label) ?></label>
            <?php if ($type === 'textarea'): ?><textarea id="<?= esc($key, 'attr') ?>" name="<?= esc($key, 'attr') ?>" maxlength="<?= $max ?>" rows="4"><?= esc($record[$key] ?? '') ?></textarea>
            <?php elseif ($type === 'datetime' || $type === 'date'): ?><input id="<?= esc($key, 'attr') ?>" name="<?= esc($key, 'attr') ?>" type="<?= $type === 'date' ? 'date' : 'datetime-local' ?>" value="<?= esc($type === 'date' ? ($record[$key] ?? '') : (empty($record[$key]) ? '' : BatchSchedule::display($record[$key], 'Y-m-d\TH:i')), 'attr') ?>" <?= $type === 'date' ? 'required' : '' ?>>
            <?php elseif ($type === 'role'): ?><select id="role" name="role"><option value="USER" <?= ($record['role'] ?? '') === 'USER' ? 'selected' : '' ?>>Warga</option><option value="ADMIN" <?= ($record['role'] ?? '') === 'ADMIN' ? 'selected' : '' ?>>Admin</option></select>
            <?php elseif ($type === 'category'): ?><select id="category_id" name="category_id" required><?php foreach ($categories as $category): ?><?php if ($category['is_archived'] !== 't' || $category['id'] === $record['category_id']): ?><option value="<?= esc($category['id'], 'attr') ?>" <?= $category['id'] === $record['category_id'] ? 'selected' : '' ?>><?= esc($category['name']) ?><?= $category['is_archived'] === 't' ? ' (arsip)' : '' ?></option><?php endif ?><?php endforeach ?></select>
            <?php else: ?><input id="<?= esc($key, 'attr') ?>" name="<?= esc($key, 'attr') ?>" type="<?= in_array($type, ['number', 'minutes', 'delta'], true) ? 'number' : 'text' ?>"
                value="<?= esc($type === 'delta' ? '0' : ($record[$key] ?? ''), 'attr') ?>"
                <?php if (in_array($type, ['number', 'minutes', 'delta'], true)): ?>min="<?= $type === 'delta' ? '-2147483647' : ($type === 'minutes' ? '1' : '0') ?>" max="<?= $max ?>" step="1"<?php else: ?>maxlength="<?= $max ?>"<?php endif ?> <?= $type !== 'optional' ? 'required' : '' ?>><?php endif ?>
        <?php endif ?>
    <?php endforeach ?>
    <?php if ($section === 'produk'): ?><label for="photo">Ganti foto (opsional)</label><input id="photo" name="photo" type="file" accept="image/jpeg,image/png,image/webp"><p class="hint">JPEG, PNG, WebP. Maksimal 5 MB dan 12 megapiksel.</p><?php endif ?>
    <?php if ($actions !== []): ?><label for="action">Tindakan pesanan</label><select name="action" id="action" required><option value="">Pilih tindakan</option><?php foreach ($actions as $key => $action): ?><option value="<?= esc($key, 'attr') ?>"><?= esc($action['label']) ?></option><?php endforeach ?></select><?php endif ?>
    <label for="reason">Alasan perubahan</label><textarea name="reason" id="reason" maxlength="500" required rows="3" placeholder="Jelaskan alasan agar pengelola lain dapat menelusurinya."></textarea>
    <button type="submit"><?= $section === 'pesanan' ? 'Jalankan tindakan' : 'Simpan perubahan' ?></button>
</form>
<?php else: ?><p>Tidak ada tindakan tersedia untuk status ini.</p><?php endif ?>
</section>
<?php if ($section !== 'aktivitas'): ?><aside class="card admin-history"><h2>Riwayat perubahan</h2><p class="hint">15 tindakan admin terbaru untuk data ini.</p>
<?php if ($history === []): ?><p class="muted">Belum ada tindakan admin.</p><?php endif ?>
<?php foreach ($history as $entry): ?><article><strong><?= esc($entry['admin_name']) ?></strong><small><?= esc(BatchSchedule::display($entry['created_at'])) ?> WIB</small><p><?= esc($entry['reason']) ?></p><a href="<?= esc(site_url('admin/aktivitas/' . $entry['id']), 'attr') ?>">Lihat perubahan</a></article><?php endforeach ?></aside><?php endif ?>
</div>
<?= $this->endSection() ?>
