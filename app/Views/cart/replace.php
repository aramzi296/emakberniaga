<?= $this->extend('account/layout') ?>
<?= $this->section('content') ?>
<section class="card">
    <h1><?= esc($title) ?></h1>
    <p>Setiap keranjang memakai satu lapak, satu jadwal, dan metode serah terima yang sesuai untuk semua item.</p>
    <p>Ganti isi keranjang dengan <strong><?= esc($quantity) ?> porsi <?= esc($line['name']) ?></strong> dari <?= esc($line['shop_name']) ?>?</p>
    <form method="post" action="<?= esc(site_url('keranjang/ganti'), 'attr') ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="token" value="<?= esc($token, 'attr') ?>">
        <button type="submit">Ganti keranjang</button>
    </form>
    <a class="action-link" href="<?= esc(site_url('keranjang'), 'attr') ?>">Pertahankan keranjang</a>
</section>
<?= $this->endSection() ?>
