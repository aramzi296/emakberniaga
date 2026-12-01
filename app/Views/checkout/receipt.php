<?php helper('marketplace') ?>
<ul class="receipt-items">
    <?php foreach ($items as $item): ?>
        <li>
            <div>
                <strong><?= esc($item['product_name'] ?? $item['name']) ?></strong>
                <p class="muted"><?= esc($item['quantity']) ?> porsi × <?= esc(marketplace_rupiah($item['unit_price'] ?? $item['price'])) ?></p>
            </div>
            <strong><?= esc(marketplace_rupiah($item['subtotal'])) ?></strong>
        </li>
    <?php endforeach ?>
</ul>
<dl class="receipt-totals">
    <dt>Subtotal</dt><dd><?= esc(marketplace_rupiah((int) $total - (int) $fee)) ?></dd>
    <dt>Ongkos antar</dt><dd><?= esc(marketplace_rupiah($fee)) ?></dd>
    <dt>Total COD</dt><dd><strong><?= esc(marketplace_rupiah($total)) ?></strong></dd>
</dl>
