<?php
use App\Libraries\BatchSchedule;
use App\Libraries\CartRules;
use App\Libraries\OrderWorkflow;

helper('marketplace');
?>
<?= $this->extend('account/layout') ?>
<?= $this->section('content') ?>
<h1 class="page-heading"><?= esc($title) ?></h1>
<?php if ($orders === []): ?>
    <section class="card">
        <p class="muted"><?= $seller ? 'Belum ada pesanan masuk di lapak Anda.' : 'Belum ada pesanan di halaman ini.' ?></p>
    </section>
<?php endif ?>
<div class="offer-list">
    <?php foreach ($orders as $order): ?>
        <article class="card">
            <div class="heading-row">
                <h2 class="order-code"><?= esc($order['order_code']) ?></h2>
                <span class="tag <?= $order['status'] === 'CANCELLED' ? 'tag-closed' : 'tag-open' ?>">
                    <?= esc(OrderWorkflow::STATUS[$order['status']]) ?>
                </span>
            </div>
            <p class="muted"><?= esc($order['shop_name']) ?> · <?= esc(marketplace_rupiah($order['total_amount'])) ?> COD</p>
            <p class="cart-schedule">
                <?= esc(CartRules::METHODS[$order['delivery_method']]) ?> ·
                <?= esc(CartRules::schedule($order['handoff_starts_at'], $order['handoff_ends_at'])) ?>
            </p>
            <?php if ($order['status'] === 'PENDING'): ?>
                <p class="muted cart-schedule">Tenggat <?= esc(BatchSchedule::display($order['effective_due_at'], 'd/m/Y H:i:s')) ?> WIB</p>
            <?php endif ?>
            <a class="action-link" href="<?= esc(site_url($base . '/' . $order['id']), 'attr') ?>"
               aria-label="<?= esc('Detail pesanan ' . $order['order_code'], 'attr') ?>">Lihat detail</a>
        </article>
    <?php endforeach ?>
</div>
<?php if ($before !== null || $next !== null): ?>
    <nav class="stock-actions" aria-label="Halaman pesanan">
        <?php if ($before !== null): ?>
            <a class="action-link" href="<?= esc(site_url($base), 'attr') ?>">Pesanan terbaru</a>
        <?php endif ?>
        <?php if ($next !== null): ?>
            <a class="action-link" href="<?= esc(site_url($base) . '?sebelum=' . $next, 'attr') ?>">Pesanan lebih lama</a>
        <?php endif ?>
    </nav>
<?php endif ?>
<a class="action-link checkout-back" href="<?= esc(site_url($seller ? 'penjual' : '/'), 'attr') ?>">
    <?= $seller ? 'Kembali ke Lapak Saya' : 'Kembali ke katalog' ?>
</a>
<?= $this->endSection() ?>
