<?php
use App\Libraries\BatchSchedule;

helper('marketplace');
$open = $shop['is_open'] === 't';
?>
<?= $this->extend('account/layout') ?>
<?= $this->section('content') ?>
<section class="card">
    <div class="heading-row">
        <h1><?= esc($title) ?></h1>
        <span class="tag <?= $open ? 'tag-open' : 'tag-closed' ?>"><?= $open ? 'Buka' : 'Tutup' ?></span>
    </div>
    <a class="action-link primary" href="<?= esc(site_url('penjual/pesanan'), 'attr') ?>">Pesanan masuk</a>
    <form method="post" action="<?= esc(site_url('penjual/lapak/status'), 'attr') ?>">
        <?= csrf_field() ?>
        <button class="secondary" name="status" value="<?= $open ? 'tutup' : 'buka' ?>" type="submit">
            <?= $open ? 'Tutup lapak' : 'Buka lapak' ?>
        </button>
    </form>
    <?= view('seller/errors', ['errors' => $errors]) ?>
    <form method="post" action="<?= esc(site_url('penjual/lapak'), 'attr') ?>">
        <?= csrf_field() ?>
        <?= view('seller/shop_fields', ['values' => $shop]) ?>
        <button type="submit">Simpan informasi lapak</button>
    </form>
</section>

<section aria-labelledby="product-heading">
    <div class="heading-row">
        <h2 id="product-heading">Daftar produk</h2>
        <a class="action-link primary" href="<?= esc(site_url('penjual/produk/baru'), 'attr') ?>">Tambah produk</a>
    </div>
    <?php if ($products === []): ?>
        <div class="card empty-menu"><p class="muted">Belum ada produk di lapak ini.</p></div>
    <?php endif ?>
    <div class="offer-list">
        <?php foreach ($products as $product): ?>
            <?php $productPath = 'penjual/produk/' . $product['id'] . '/' ?>
            <article class="card seller-product">
                <div class="heading-row">
                    <div>
                        <h3><?= esc($product['name']) ?></h3>
                        <p class="muted"><?= esc($product['category_name']) ?> · <?= esc(marketplace_rupiah($product['price'])) ?></p>
                    </div>
                    <a class="action-link" href="<?= esc(site_url($productPath . 'edit'), 'attr') ?>">Edit</a>
                </div>
                <div class="stock-actions">
                    <a class="action-link primary" href="<?= esc(site_url($productPath . 'jual-lagi'), 'attr') ?>">Jual Lagi Hari Ini</a>
                    <a class="action-link" href="<?= esc(site_url($productPath . 'lintas-hari'), 'attr') ?>">Stok lintas hari</a>
                    <a class="action-link" href="<?= esc(site_url($productPath . 'pre-order'), 'attr') ?>">Pre-order</a>
                </div>
                <?php if (isset($batches[$product['id']])): ?>
                    <details class="batch-history" open>
                        <summary>Batch stok (<?= count($batches[$product['id']]) ?>)</summary>
                        <ul>
                            <?php foreach ($batches[$product['id']] as $batch): ?>
                                <?php
                                $inWindow = $batch['in_window'] === 't';
                                $batchOpen = $batch['is_open'] === 't';
                                $stock = (int) $batch['remaining_stock'];
                                ?>
                                <li>
                                    <div class="heading-row">
                                        <strong><?= esc(BatchSchedule::TYPES[$batch['batch_type']]) ?></strong>
                                        <span class="tag <?= $inWindow && $batchOpen && $stock > 0 ? 'tag-open' : 'tag-closed' ?>">
                                            <?= ! $inWindow ? 'Di luar masa jual' : (! $batchOpen ? 'Tutup' : ($stock === 0 ? 'Habis' : 'Buka')) ?>
                                        </span>
                                    </div>
                                    <p class="muted"><?= esc($batch['sale_date']) ?> · <?= esc($stock) ?> porsi tersisa</p>
                                    <?php if ($batch['order_cutoff_at'] !== null): ?>
                                        <p class="muted">
                                            Serah terima <?= esc(BatchSchedule::display($batch['handoff_starts_at'])) ?>–<?= esc(BatchSchedule::display($batch['handoff_ends_at'], 'H:i')) ?> WIB<br>
                                            Pesan sebelum <?= esc(BatchSchedule::display($batch['order_cutoff_at'])) ?> WIB
                                        </p>
                                    <?php elseif ($batch['handoff_starts_at'] !== null): ?>
                                        <p class="muted">Siap <?= esc(BatchSchedule::display($batch['handoff_starts_at'])) ?> WIB</p>
                                    <?php endif ?>
                                    <p class="muted"><?= esc(BatchSchedule::methods($batch)) ?></p>
                                    <?php if ($inWindow): ?>
                                        <form method="post" action="<?= esc(site_url('penjual/batch/' . $batch['id'] . '/status'), 'attr') ?>">
                                            <?= csrf_field() ?>
                                            <button type="submit" class="secondary" name="status" value="<?= $batchOpen ? 'tutup' : 'buka' ?>">
                                                <?= $batchOpen ? 'Tutup batch' : 'Buka batch' ?>
                                            </button>
                                        </form>
                                    <?php endif ?>
                                </li>
                            <?php endforeach ?>
                        </ul>
                    </details>
                <?php endif ?>
            </article>
        <?php endforeach ?>
    </div>
</section>
<?= $this->endSection() ?>
