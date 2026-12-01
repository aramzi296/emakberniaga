<?php
use App\Libraries\BatchSchedule;
use App\Libraries\CartRules;
use App\Libraries\OrderWorkflow;
?>
<?= $this->extend('account/layout') ?>
<?= $this->section('content') ?>
<section class="card">
    <div class="heading-row">
        <h1><?= esc($title) ?></h1>
        <span class="tag <?= $order['status'] === 'CANCELLED' ? 'tag-closed' : 'tag-open' ?>">
            <?= esc(OrderWorkflow::STATUS[$order['status']]) ?>
        </span>
    </div>
    <dl class="checkout-details">
        <dt>Kode pesanan</dt><dd class="order-code"><?= esc($order['order_code']) ?></dd>
        <dt>Lapak</dt><dd><?= esc($order['shop_name']) ?></dd>
        <dt>Serah terima</dt><dd><?= esc(CartRules::METHODS[$order['delivery_method']]) ?></dd>
        <dt>Alamat</dt><dd><?= esc($order['pickup_address'] ?? $order['delivery_address']) ?></dd>
        <dt><?= $order['order_type'] === 'PRE_ORDER' ? 'Jadwal pre-order' : 'Perkiraan jam siap' ?></dt>
        <dd><?= esc(CartRules::schedule($order['handoff_starts_at'], $order['handoff_ends_at'])) ?></dd>
        <?php if ($order['status'] === 'PENDING'): ?>
            <dt>Tenggat respons penjual</dt><dd><?= esc(BatchSchedule::display($order['effective_due_at'], 'd/m/Y H:i:s')) ?> WIB</dd>
        <?php elseif ($order['status'] === 'CANCELLED'): ?>
            <dt>Alasan</dt>
            <dd><?= esc(OrderWorkflow::REASONS[$order['cancellation_reason']] ?? $order['cancellation_reason']) ?></dd>
        <?php endif ?>
    </dl>
</section>
<section class="card">
    <h2>Rincian pesanan</h2>
    <?= view('checkout/receipt', ['items' => $order['items'], 'fee' => $order['delivery_fee'], 'total' => $order['total_amount']]) ?>
    <p class="muted">Pembayaran tunai saat serah terima.</p>
</section>
<?php if ($overdue): ?>
    <p class="notice" role="status">Tenggat tercapai. Pesanan ini menunggu proses kedaluwarsa.</p>
<?php endif ?>
<?php if ($actions !== [] || $contact !== null): ?>
    <section class="card">
        <h2>Aksi pesanan</h2>
        <?php if ($actions !== []): ?>
            <?php $actionPath = $seller ? 'penjual/pesanan/' . $order['id'] . '/aksi' : 'pesanan/' . $order['id'] . '/batal' ?>
            <form method="post" action="<?= esc(site_url($actionPath), 'attr') ?>">
                <?= csrf_field() ?>
                <?php foreach ($actions as $action => $step): ?>
                    <button type="submit" name="action" value="<?= esc($action, 'attr') ?>"
                            <?= $step['status'] === 'CANCELLED' ? 'class="secondary"' : '' ?>>
                        <?= esc($step['label']) ?>
                    </button>
                <?php endforeach ?>
            </form>
        <?php endif ?>
        <?php if ($contact !== null): ?>
            <a class="action-link" href="<?= esc('https://wa.me/' . $contact, 'attr') ?>" rel="noreferrer">
                <?= $seller ? 'Hubungi pembeli di WhatsApp' : 'Hubungi penjual di WhatsApp' ?>
            </a>
        <?php endif ?>
    </section>
<?php endif ?>
<a class="action-link checkout-back" href="<?= esc(site_url($seller ? 'penjual/pesanan' : 'pesanan'), 'attr') ?>">
    <?= $seller ? 'Kembali ke pesanan masuk' : 'Kembali ke Pesanan Saya' ?>
</a>
<?= $this->endSection() ?>
