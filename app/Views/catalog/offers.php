<?php
use App\Libraries\BatchSchedule;

helper('marketplace');
?>
<?php if ($offers === []): ?>
    <div class="card empty-menu"><p class="muted"><?= esc($empty) ?></p></div>
<?php endif ?>
<div class="offer-list">
    <?php foreach ($offers as $offer): ?>
        <?php $photo = marketplace_photo($offer['image_url']) ?>
        <article class="card offer">
            <?php if ($photo !== null): ?>
                <img class="offer-photo" src="<?= esc($photo, 'attr') ?>" alt="" loading="lazy" decoding="async">
            <?php endif ?>
            <div class="offer-content">
                <p class="muted offer-shop"><?= esc($offer['shop_name']) ?> · <?= esc($offer['housing_complex']) ?></p>
                <h3><?= esc($offer['name']) ?></h3>
                <?php if ($offer['description'] !== null): ?>
                    <p class="muted offer-description"><?= esc($offer['description']) ?></p>
                <?php endif ?>
                <div class="offer-price">
                    <strong><?= esc(marketplace_rupiah($offer['price'])) ?></strong>
                    <?php if ((int) $offer['remaining_stock'] === 0): ?>
                        <span class="tag tag-out">Habis</span>
                    <?php else: ?>
                        <span class="tag tag-open">Sisa <?= esc($offer['remaining_stock']) ?> porsi</span>
                    <?php endif ?>
                </div>
                <?php if ($offer['batch_type'] === 'PRE_ORDER'): ?>
                    <dl class="offer-schedule">
                        <dt>Serah terima</dt>
                        <dd><?= esc(BatchSchedule::display($offer['handoff_starts_at'])) ?>–<?= esc(BatchSchedule::display($offer['handoff_ends_at'], 'H:i')) ?> WIB</dd>
                        <dt>Metode</dt>
                        <dd><?= esc(BatchSchedule::methods($offer)) ?></dd>
                        <dt>Pesan sebelum</dt>
                        <dd><?= esc(BatchSchedule::display($offer['order_cutoff_at'])) ?> WIB</dd>
                    </dl>
                <?php elseif ($offer['handoff_starts_at'] !== null): ?>
                    <p class="muted offer-time">Siap <?= esc(BatchSchedule::display($offer['handoff_starts_at'],
                        $offer['batch_type'] === 'MULTI_DAY' ? 'd/m/Y H:i' : 'H:i')) ?> WIB</p>
                <?php endif ?>
                <?php if ((int) $offer['remaining_stock'] > 0): ?>
                    <form method="post" action="<?= esc(site_url('keranjang/tambah'), 'attr') ?>">
                        <?= csrf_field() ?>
                        <input type="hidden" name="batch_id" value="<?= esc($offer['id'], 'attr') ?>">
                        <input type="hidden" name="quantity" value="1">
                        <button type="submit">Masukkan ke Keranjang</button>
                    </form>
                <?php endif ?>
            </div>
        </article>
    <?php endforeach ?>
</div>
