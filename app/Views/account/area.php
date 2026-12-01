<?= $this->extend('account/layout') ?>
<?= $this->section('content') ?>
<section class="card">
    <h1><?= esc($title) ?></h1>
    <?php if (isset($message)): ?>
        <p class="muted"><?= esc($message) ?></p>
    <?php endif ?>
</section>
<?= $this->endSection() ?>
