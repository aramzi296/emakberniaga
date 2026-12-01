<?= $this->extend('account/layout') ?>
<?= $this->section('content') ?>
<section class="card">
    <h1><?= esc($title) ?></h1>
    <p class="muted">Lapak dibuat dalam keadaan tutup. Buka lapak saat menu siap ditampilkan.</p>
    <?= view('seller/errors', ['errors' => $errors]) ?>
    <form method="post" action="<?= esc(site_url('penjual/buat'), 'attr') ?>">
        <?= csrf_field() ?>
        <?= view('seller/shop_fields', ['values' => $values]) ?>
        <button type="submit">Buat lapak</button>
    </form>
</section>
<?= $this->endSection() ?>
