<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#ad3810">
    <title><?= esc($title) ?> · Admin Dapur Tempayan</title>
    <link rel="stylesheet" href="<?= esc(base_url('css/account.css'), 'attr') ?>">
    <link rel="stylesheet" href="<?= esc(base_url('css/admin.css'), 'attr') ?>">
</head>
<body class="admin-body">
<a class="admin-skip" href="#content">Lewati navigasi</a>
<div class="admin-shell">
    <aside class="admin-sidebar">
        <a class="admin-brand" href="<?= esc(site_url('admin'), 'attr') ?>">Dapur Tempayan<small>Ruang pengelola</small></a>
        <nav aria-label="Navigasi admin">
            <?php foreach (['' => 'Ringkasan'] + array_map(static fn ($s) => $s[1], \App\Models\AdminModel::SECTIONS) + ['pemulihan' => 'Pemulihan akun', 'laporan' => 'Laporan transaksi'] as $path => $label): ?>
                <a href="<?= esc(site_url('admin' . ($path === '' ? '' : '/' . $path)), 'attr') ?>" <?= $section === $path ? 'aria-current="page"' : '' ?>><?= esc($label) ?></a>
            <?php endforeach ?>
        </nav>
        <a class="admin-return" href="<?= esc(site_url('profil'), 'attr') ?>">Kembali ke profil</a>
    </aside>
    <main class="admin-main" id="content">
        <header class="admin-top"><span>ADMINISTRASI</span><a href="<?= esc(site_url('/'), 'attr') ?>">Buka aplikasi</a></header>
        <?php if ($notice = session()->getFlashdata('notice')): ?><p class="notice" role="status"><?= esc($notice) ?></p><?php endif ?>
        <?= $this->renderSection('content') ?>
    </main>
</div>
</body>
</html>
