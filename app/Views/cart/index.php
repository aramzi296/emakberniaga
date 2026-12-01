<?php
use App\Libraries\CartRules;

helper('marketplace');
?>
<?= $this->extend('account/layout') ?>
<?= $this->section('content') ?>
<h1 class="page-heading"><?= esc($title) ?></h1>
<?php if ($message !== null): ?>
    <p class="errors" role="alert"><?= esc($message) ?></p>
<?php endif ?>
<?php if ($items === []): ?>
    <div class="card"><p class="muted">Keranjang masih kosong.</p></div>
<?php endif ?>
<?php foreach ($items as $id => $quantity): ?>
    <?php $line = $lines[$id] ?? null ?>
    <article class="card">
        <h2><?= esc($line['name'] ?? 'Penawaran tidak tersedia') ?></h2>
        <?php if ($line !== null): ?>
            <p class="muted"><?= esc($line['shop_name']) ?> · <?= esc(marketplace_rupiah($line['price'])) ?> per porsi</p>
            <p class="muted cart-schedule"><?= esc(CartRules::schedule($line['handoff_starts_at'], $line['handoff_ends_at'])) ?></p>
        <?php endif ?>
        <?php if (isset($issues[$id])): ?>
            <p class="errors"><?= esc($issues[$id]) ?></p>
        <?php endif ?>
        <form method="post" action="<?= esc(site_url('keranjang/ubah'), 'attr') ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="batch_id" value="<?= esc($id, 'attr') ?>">
            <?php if ($line !== null): ?>
                <label for="qty-<?= esc($id, 'attr') ?>">Jumlah porsi</label>
                <input type="number" id="qty-<?= esc($id, 'attr') ?>" name="quantity" min="1" step="1"
                       value="<?= esc($quantity, 'attr') ?>" inputmode="numeric" required>
                <?php if (isset($line['subtotal'])): ?>
                    <p class="cart-subtotal">Subtotal <strong><?= esc(marketplace_rupiah($line['subtotal'])) ?></strong></p>
                <?php endif ?>
            <?php endif ?>
            <div class="cart-actions">
                <?php if ($line !== null): ?><button type="submit" name="action" value="ubah">Simpan jumlah</button><?php endif ?>
                <button type="submit" class="secondary" name="action" value="hapus" formnovalidate>Hapus</button>
            </div>
        </form>
    </article>
<?php endforeach ?>
<div class="cart-actions">
    <a class="action-link" href="<?= esc(site_url('/'), 'attr') ?>">Lihat katalog</a>
    <?php if ($ready): ?>
        <a class="action-link primary" href="<?= esc(site_url('checkout'), 'attr') ?>">Lanjut ke checkout</a>
    <?php endif ?>
</div>
<?php if ($items !== [] && ! $ready): ?>
    <p class="muted">Perbarui isi keranjang sebelum melanjutkan.</p>
<?php endif ?>
<?= $this->endSection() ?>
