<?= $this->extend('account/layout') ?>
<?= $this->section('content') ?>

<a class="location-strip" href="<?= esc(site_url('profil'), 'attr') ?>">
    <svg class="icon" viewBox="0 0 24 24" aria-hidden="true">
        <path d="M19 10c0 5-7 10-7 10S5 15 5 10a7 7 0 1 1 14 0Z"/><circle cx="12" cy="10" r="2.5"/>
    </svg>
    <span>Perumahan dan alamat rumah</span>
    <span class="location-action">Atur</span>
</a>

<div class="home-banner">
    <svg class="icon" aria-hidden="true"><use href="#icon-pot"/></svg>
    <p>Masakan rumahan dari tetangga</p>
    <?php if (session()->get('user_id') === null): ?>
        <a href="<?= esc(site_url('daftar'), 'attr') ?>">Buat akun</a>
    <?php endif ?>
</div>

<form class="card catalog-filter" method="get" action="<?= esc(site_url('/'), 'attr') ?>" aria-label="Filter katalog">
    <div class="filter-fields">
        <div>
            <label for="kategori">Kategori</label>
            <select id="kategori" name="kategori">
                <option value="">Semua kategori</option>
                <?php foreach ($categories as $category): ?>
                    <option value="<?= esc($category['slug'], 'attr') ?>" <?= $filters['kategori'] === $category['slug'] ? 'selected' : '' ?>>
                        <?= esc($category['name']) ?>
                    </option>
                <?php endforeach ?>
            </select>
        </div>
        <div>
            <label for="perumahan">Perumahan</label>
            <select id="perumahan" name="perumahan">
                <option value="">Semua perumahan</option>
                <?php foreach ($housingOptions as $option): ?>
                    <?php $housing = $option['housing_complex'] ?>
                    <option value="<?= esc($housing, 'attr') ?>" <?= $filters['perumahan'] === $housing ? 'selected' : '' ?>>
                        <?= esc($housing) ?>
                    </option>
                <?php endforeach ?>
            </select>
        </div>
    </div>
    <button type="submit" class="secondary">Tampilkan menu</button>
</form>

<nav class="stock-actions" aria-label="Bagian katalog">
    <a class="action-link" href="#menu-heading">Menu Hari Ini</a>
    <a class="action-link" href="#pre-order">Pre-order</a>
</nav>

<section aria-labelledby="menu-heading">
    <h1 id="menu-heading"><?= esc($title) ?></h1>
    <?= view('catalog/offers', ['offers' => $menu, 'empty' => 'Belum ada menu siap jual yang cocok.']) ?>
</section>
<section aria-labelledby="pre-order">
    <h2 id="pre-order">Pre-order</h2>
    <?= view('catalog/offers', ['offers' => $preOrder, 'empty' => 'Belum ada pre-order yang cocok.']) ?>
</section>

<?= $this->endSection() ?>
