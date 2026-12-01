<?php
helper('marketplace');
$photo = marketplace_photo($values['image_url'] ?? null);
$action = isset($values['id']) ? 'penjual/produk/' . $values['id'] . '/edit' : 'penjual/produk/baru';
?>
<?= $this->extend('account/layout') ?>
<?= $this->section('content') ?>
<section class="card">
    <h1><?= esc($title) ?></h1>
    <?= view('seller/errors', ['errors' => $errors]) ?>
    <form method="post" enctype="multipart/form-data" action="<?= esc(site_url($action), 'attr') ?>">
        <?= csrf_field() ?>
        <label for="name">Nama produk</label>
        <input id="name" name="name" required maxlength="120" value="<?= esc($values['name'] ?? '', 'attr') ?>">
        <label for="category_id">Kategori</label>
        <select id="category_id" name="category_id" required>
            <option value="">Pilih kategori</option>
            <?php foreach ($categories as $category): ?>
                <option value="<?= esc($category['id'], 'attr') ?>"
                    <?= (string) ($values['category_id'] ?? '') === (string) $category['id'] ? 'selected' : '' ?>>
                    <?= esc($category['name']) ?>
                </option>
            <?php endforeach ?>
        </select>
        <label for="price">Harga (Rp)</label>
        <input id="price" name="price" type="number" inputmode="numeric" min="0" step="1" required value="<?= esc($values['price'] ?? '', 'attr') ?>">
        <label for="description">Deskripsi <span class="hint">(opsional)</span></label>
        <textarea id="description" name="description" maxlength="1000" rows="3"><?= esc($values['description'] ?? '') ?></textarea>
        <label for="photo"><?= $photo === null ? 'Foto produk' : 'Ganti foto produk' ?> <span class="hint">(opsional)</span></label>
        <?php if ($photo !== null): ?>
            <img class="photo-preview" src="<?= esc($photo, 'attr') ?>" alt="Foto produk saat ini">
        <?php endif ?>
        <input id="photo" name="photo" type="file" accept="image/jpeg,image/png,image/webp" aria-describedby="photo-help">
        <p class="hint" id="photo-help">JPEG, PNG, atau WebP. Maksimal 5 MB dan 12 megapiksel.</p>
        <button type="submit">Simpan produk</button>
    </form>
    <a class="action-link" href="<?= esc(site_url('penjual'), 'attr') ?>">Kembali ke Lapak Saya</a>
</section>
<?= $this->endSection() ?>
