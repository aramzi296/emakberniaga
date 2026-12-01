<?= $this->extend('account/layout') ?>
<?= $this->section('content') ?>
<?php use App\Libraries\DemoIdentity; ?>

<div class="card">
    <h1><?= esc($title) ?></h1>

    <?php if ($errors !== []): ?>
        <ul class="errors" role="alert">
            <?php foreach ($errors as $error): ?>
                <li><?= esc($error) ?></li>
            <?php endforeach ?>
        </ul>
    <?php endif ?>

    <?php if ($mode === 'profil'): ?>
        <?php $verified = in_array($values['is_verified'], [true, 't'], true) ?>
        <dl class="account-details">
            <dt>Nomor akun</dt>
            <dd>+<?= esc($values['whatsapp_number']) ?></dd>
            <dt>Verifikasi warga oleh admin</dt>
            <dd><span class="verification<?= $verified ? ' is-verified' : '' ?>"><?= $verified ? 'Terverifikasi' : 'Belum terverifikasi' ?></span></dd>
        </dl>
    <?php endif ?>

    <form method="post" action="<?= esc(site_url($mode), 'attr') ?>">
        <?= csrf_field() ?>

        <?php if ($showQuickLogin): ?>
            <div id="quick-login" class="quick-login" role="group" aria-label="Isi cepat akun demo"
                 data-password="<?= esc(DemoIdentity::QUICK_PASSWORD, 'attr') ?>">
                <button class="secondary" type="button" data-number="<?= esc(DemoIdentity::QUICK_ADMIN, 'attr') ?>">Isi Admin Demo</button>
                <button class="secondary" type="button" data-number="<?= esc(DemoIdentity::QUICK_USER, 'attr') ?>">Isi User Demo</button>
            </div>
            <script defer src="<?= esc(base_url('quick-login.js'), 'attr') ?>"></script>
        <?php endif ?>

        <?php if ($mode !== 'profil'): ?>
            <label for="whatsapp_number">Nomor WhatsApp</label>
            <input id="whatsapp_number" name="whatsapp_number" type="tel" inputmode="tel" autocomplete="username"
                   maxlength="60" value="<?= esc($values['whatsapp_number'] ?? '', 'attr') ?>" required
                   <?= $mode === 'daftar' ? 'aria-describedby="number-note"' : '' ?>>
            <?php if ($mode === 'daftar'): ?>
                <p id="number-note" class="hint">Contoh 0812 3456 7890. Kepemilikan nomor belum diverifikasi saat pendaftaran.</p>
            <?php endif ?>
        <?php endif ?>

        <?php if ($mode !== 'masuk'): ?>
            <label for="name">Nama</label>
            <input id="name" name="name" autocomplete="name" required maxlength="100"
                   value="<?= esc($values['name'] ?? '', 'attr') ?>">

            <label for="housing_complex">Perumahan</label>
            <input id="housing_complex" name="housing_complex" required maxlength="100"
                   value="<?= esc($values['housing_complex'] ?? '', 'attr') ?>">

            <label for="block_address">Alamat blok/rumah</label>
            <input id="block_address" name="block_address" autocomplete="address-line1" required maxlength="100"
                   value="<?= esc($values['block_address'] ?? '', 'attr') ?>">

            <label for="rt_rw">RT/RW <span class="hint">(opsional)</span></label>
            <input id="rt_rw" name="rt_rw" maxlength="20" value="<?= esc($values['rt_rw'] ?? '', 'attr') ?>">
        <?php endif ?>

        <?php if ($mode !== 'profil'): ?>
            <label for="password">Kata sandi</label>
            <input id="password" name="password" type="password" required
                   <?= $mode === 'daftar' ? 'minlength="8" autocomplete="new-password" aria-describedby="password-note"' : 'autocomplete="current-password"' ?>>
            <?php if ($mode === 'daftar'): ?>
                <p class="hint" id="password-note">Gunakan minimal 8 karakter.</p>
                <label for="password_confirmation">Ulangi kata sandi</label>
                <input id="password_confirmation" name="password_confirmation" type="password"
                       autocomplete="new-password" minlength="8" required>
            <?php endif ?>
        <?php endif ?>

        <button type="submit"><?= $mode === 'profil' ? 'Simpan profil' : esc($title) ?></button>
    </form>

    <?php if ($mode === 'daftar'): ?>
        <p class="account-action">Sudah punya akun? <a href="<?= esc(site_url('masuk'), 'attr') ?>">Masuk</a></p>
    <?php elseif ($mode === 'masuk'): ?>
        <p class="account-action"><a href="<?= esc(site_url('lupa-kata-sandi'), 'attr') ?>">Lupa kata sandi?</a></p>
        <p class="account-action">Belum punya akun? <a href="<?= esc(site_url('daftar'), 'attr') ?>">Daftar</a></p>
    <?php else: ?>
        <div class="account-action">
            <?php if ($values['role'] === 'ADMIN'): ?>
                <a href="<?= esc(site_url('admin'), 'attr') ?>">Halaman Admin</a>
            <?php endif ?>
            <form method="post" action="<?= esc(site_url('keluar'), 'attr') ?>">
                <?= csrf_field() ?>
                <button class="secondary" type="submit">Keluar</button>
            </form>
        </div>
    <?php endif ?>
</div>

<?= $this->endSection() ?>
