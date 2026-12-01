<?php $preOrder = $kind === 'pre-order' ?>
<?= $this->extend('account/layout') ?>
<?= $this->section('content') ?>
<section class="card">
    <h1><?= esc($title) ?></h1>
    <p class="muted"><?= esc($product['name']) ?></p>
    <?= view('seller/errors', ['errors' => $errors]) ?>
    <form method="post" action="<?= esc(site_url('penjual/produk/' . $product['id'] . '/' . $kind), 'attr') ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="creation_key" value="<?= esc($values['creation_key'], 'attr') ?>">
        <label for="stock"><?= $preOrder ? 'Kuota porsi' : 'Jumlah porsi' ?></label>
        <input id="stock" name="stock" type="number" inputmode="numeric" min="1" max="2147483647" step="1" required
               value="<?= esc($values['stock'] ?? '', 'attr') ?>">
        <?php if ($preOrder): ?>
            <label for="handoff_date">Tanggal serah terima (WIB)</label>
            <input id="handoff_date" name="handoff_date" type="date" min="<?= esc($now->format('Y-m-d'), 'attr') ?>"
                   max="<?= esc($now->modify('+1 day')->format('Y-m-d'), 'attr') ?>" required
                   value="<?= esc($values['handoff_date'] ?? '', 'attr') ?>">
            <div class="filter-fields">
                <div><label for="start_time">Jam mulai (WIB)</label>
                    <input id="start_time" name="start_time" type="time" required value="<?= esc($values['start_time'] ?? '', 'attr') ?>"></div>
                <div><label for="end_time">Jam akhir (WIB)</label>
                    <input id="end_time" name="end_time" type="time" required value="<?= esc($values['end_time'] ?? '', 'attr') ?>"></div>
            </div>
            <label for="cutoff">Batas pemesanan (WIB)</label>
            <input id="cutoff" name="cutoff" type="datetime-local" required value="<?= esc($values['cutoff'] ?? '', 'attr') ?>">
        <?php else: ?>
            <label for="ready_time">Jam siap (WIB) <span class="hint">(opsional)</span></label>
            <input id="ready_time" name="ready_time" type="time" value="<?= esc($values['ready_time'] ?? '', 'attr') ?>">
        <?php endif ?>
        <fieldset class="methods">
            <legend>Metode serah terima</legend>
            <label><input type="checkbox" name="pickup" value="1" <?= ($values['pickup'] ?? '') === '1' ? 'checked' : '' ?>> Ambil sendiri</label>
            <label><input type="checkbox" name="delivery" value="1" <?= ($values['delivery'] ?? '') === '1' ? 'checked' : '' ?>> Diantar</label>
        </fieldset>
        <button type="submit"><?= $preOrder ? 'Buka pre-order' : 'Buat batch' ?></button>
    </form>
    <a class="action-link" href="<?= esc(site_url('penjual'), 'attr') ?>">Kembali ke Lapak Saya</a>
</section>
<?= $this->endSection() ?>
