<?php use App\Libraries\CartRules; ?>
<?= $this->extend('account/layout') ?>
<?= $this->section('content') ?>
<h1 class="page-heading"><?= esc($title) ?></h1>
<?php if ($message !== null): ?>
    <p class="errors" role="alert"><?= esc($message) ?></p>
<?php endif ?>
<?php if ($quote !== null): ?>
    <section class="card">
        <h2>Metode serah terima</h2>
        <nav class="stock-actions" aria-label="Pilihan metode serah terima">
            <?php foreach ($methods as $method => $label): ?>
                <a class="action-link<?= $selected === $method ? ' primary' : '' ?>"
                   <?= $selected === $method ? 'aria-current="true"' : '' ?>
                   href="<?= esc(site_url('checkout') . '?metode=' . $method, 'attr') ?>"><?= esc($label) ?></a>
            <?php endforeach ?>
        </nav>
        <dl class="checkout-details">
            <dt><?= $selected === 'PICKUP' ? 'Alamat pengambilan' : 'Alamat antar' ?></dt>
            <dd><?= esc($quote['address']) ?></dd>
            <dt><?= $quote['order_type'] === 'PRE_ORDER' ? 'Jadwal pre-order' : 'Perkiraan jam siap' ?></dt>
            <dd><?= esc(CartRules::schedule($quote['handoff_starts_at'], $quote['handoff_ends_at'])) ?></dd>
        </dl>
        <?php if ($selected === 'DELIVERY'): ?>
            <a class="action-link" href="<?= esc(site_url('profil'), 'attr') ?>">Ubah alamat di profil</a>
        <?php endif ?>
    </section>
    <section class="card">
        <h2><?= esc($quote['shop_name']) ?></h2>
        <?= view('checkout/receipt', ['items' => $quote['items'], 'fee' => $quote['delivery_fee'], 'total' => $quote['total_amount']]) ?>
        <p class="muted">Pembayaran tunai saat serah terima.</p>
        <form method="post" action="<?= esc(site_url('checkout'), 'attr') ?>">
            <?= view('checkout/fields', ['key' => $key, 'fingerprint' => $quote['fingerprint'], 'method' => $selected]) ?>
            <button type="submit">Buat Pesanan</button>
        </form>
    </section>
<?php elseif ($problem !== null && $problem !== $message): ?>
    <p class="errors" role="alert"><?= esc($problem) ?></p>
<?php endif ?>
<a class="action-link checkout-back" href="<?= esc(site_url('keranjang'), 'attr') ?>">Kembali ke keranjang</a>
<?= $this->endSection() ?>
