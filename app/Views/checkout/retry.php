<?= $this->extend('account/layout') ?>
<?= $this->section('content') ?>
<section class="card">
    <h1><?= esc($title) ?></h1>
    <p class="muted">Terjadi gangguan saat menyimpan. Coba lagi untuk melanjutkan percobaan pesanan yang sama.</p>
    <form method="post" action="<?= esc(site_url('checkout'), 'attr') ?>">
        <?= view('checkout/fields', compact('key', 'fingerprint', 'method')) ?>
        <button type="submit">Coba lagi</button>
    </form>
    <a class="action-link" href="<?= esc(site_url('keranjang'), 'attr') ?>">Kembali ke keranjang</a>
</section>
<?= $this->endSection() ?>
