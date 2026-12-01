<?php
$signedIn = session()->get('user_id') !== null;
$activePage = explode('/', trim(uri_string(), '/'), 2)[0];
$cartCount = count(\App\Libraries\CartSession::current()['items']);
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#faf7f2">
    <title><?= esc($title) ?> · Dapur Bukit Tempayan</title>
    <link rel="manifest" href="<?= esc(base_url('manifest.json'), 'attr') ?>">
    <link rel="apple-touch-icon" href="<?= esc(base_url('icons/dapur-192.png'), 'attr') ?>">
    <link rel="stylesheet" href="<?= esc(base_url('css/account.css'), 'attr') ?>">
    <script defer src="<?= esc(base_url('pwa.js'), 'attr') ?>"></script>
</head>
<body>
    <svg class="icon-definitions" aria-hidden="true" xmlns="http://www.w3.org/2000/svg">
        <symbol id="icon-pot" viewBox="0 0 24 24">
            <path d="M3 10h18M5 10v7a3 3 0 0 0 3 3h8a3 3 0 0 0 3-3v-7M9 10V7a3 3 0 0 1 6 0v3M2 10h2M20 10h2"/>
        </symbol>
    </svg>
    <div class="app-shell">
        <header class="site-header">
            <a class="brand" href="<?= esc(site_url('/'), 'attr') ?>">
                <span class="brand-icon">
                    <svg class="icon" aria-hidden="true"><use href="#icon-pot"/></svg>
                </span>
                <span>
                    <strong>Dapur Tempayan</strong>
                    <small>Kel. Bukit Tempayan, Batam</small>
                </span>
            </a>
            <a class="header-account" href="<?= esc(site_url($signedIn ? 'profil' : 'masuk'), 'attr') ?>"
               <?= $activePage === ($signedIn ? 'profil' : 'masuk') ? 'aria-current="page"' : '' ?>>
                <svg class="icon" viewBox="0 0 24 24" aria-hidden="true">
                    <circle cx="12" cy="8" r="3"/><path d="M5 20v-1a7 7 0 0 1 14 0v1"/>
                </svg>
                <?= $signedIn ? 'Profil' : 'Masuk' ?>
            </a>
        </header>

        <main class="page">
            <?php if ($notice = session()->getFlashdata('notice')): ?>
                <p class="notice" role="status"><?= esc($notice) ?></p>
            <?php endif ?>
            <?= $this->renderSection('content') ?>
        </main>

        <nav class="bottom-nav" aria-label="Navigasi utama">
            <a href="<?= esc(site_url('/'), 'attr') ?>" <?= $activePage === '' ? 'aria-current="page"' : '' ?>>
                <svg class="icon" viewBox="0 0 24 24" aria-hidden="true">
                    <path d="m3 12 9-9 9 9M5 10v10h5v-5h4v5h5V10"/>
                </svg>
                <span>Menu Hari Ini</span>
            </a>
            <a href="<?= esc(site_url('keranjang'), 'attr') ?>" <?= in_array($activePage, ['keranjang', 'checkout'], true) ? 'aria-current="page"' : '' ?>
               aria-label="<?= esc($cartCount > 0 ? 'Keranjang, ' . $cartCount . ' penawaran' : 'Keranjang', 'attr') ?>">
                <span class="nav-icon" aria-hidden="true">
                    <svg class="icon" viewBox="0 0 24 24">
                        <path d="M3 4h2l2 11h12l2-8H6"/><circle cx="9" cy="19" r="1"/><circle cx="18" cy="19" r="1"/>
                    </svg>
                    <?php if ($cartCount > 0): ?><span class="cart-count"><?= esc($cartCount) ?></span><?php endif ?>
                </span>
                <span>Keranjang</span>
            </a>
            <a href="<?= esc(site_url('pesanan'), 'attr') ?>" <?= $activePage === 'pesanan' ? 'aria-current="page"' : '' ?>>
                <svg class="icon" viewBox="0 0 24 24" aria-hidden="true">
                    <rect x="9" y="3" width="6" height="4" rx="1"/>
                    <path d="M9 5H7a2 2 0 0 0-2 2v13a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1V7a2 2 0 0 0-2-2h-2m-6 7h6m-6 4h6"/>
                </svg>
                <span>Pesanan Saya</span>
            </a>
            <a class="seller-nav" href="<?= esc(site_url('penjual'), 'attr') ?>" <?= $activePage === 'penjual' ? 'aria-current="page"' : '' ?>>
                <svg class="icon" viewBox="0 0 24 24" aria-hidden="true">
                    <path d="M16 11V7a4 4 0 0 0-8 0v4M5 9h14l1 12H4L5 9Z"/>
                </svg>
                <span>Lapak Saya</span>
            </a>
        </nav>
    </div>
</body>
</html>
