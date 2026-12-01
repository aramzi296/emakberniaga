<?= $this->extend('account/layout') ?>
<?= $this->section('content') ?>
<section class="card">
    <h1><?= esc($title) ?></h1>
    <?php if ($errors !== []): ?><ul class="errors" role="alert"><?php foreach ($errors as $error): ?><li><?= esc($error) ?></li><?php endforeach ?></ul><?php endif ?>
    <?php if ($reset): ?>
        <p>Gunakan kata sandi baru yang hanya Anda ketahui. Setelah disimpan, semua sesi login sebelumnya akan berakhir.</p>
        <p id="recovery-link-error" class="errors" role="alert" hidden>Tautan pemulihan tidak lengkap. Buka kembali tautan yang diberikan admin.</p>
        <noscript><p class="errors">Aktifkan JavaScript untuk membuka tautan pemulihan, lalu buka kembali tautan dari admin.</p></noscript>
        <form method="post" action="<?= esc(site_url('atur-ulang-kata-sandi'), 'attr') ?>" id="password-reset-form">
            <?= csrf_field() ?>
            <input type="hidden" id="recovery-token" name="token" value="<?= esc($token, 'attr') ?>">
            <label for="password">Kata sandi baru</label>
            <input id="password" name="password" type="password" autocomplete="new-password" minlength="8" required aria-describedby="password-note">
            <p id="password-note" class="hint">Minimal 8 karakter, maksimal 72 byte.</p>
            <label for="password_confirmation">Ulangi kata sandi baru</label>
            <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" minlength="8" required>
            <button type="submit" id="password-reset-submit">Simpan kata sandi baru</button>
        </form>
        <script defer src="<?= esc(base_url('password-recovery.js'), 'attr') ?>"></script>
    <?php else: ?>
        <p>Masukkan nomor WhatsApp yang digunakan saat mendaftar, lalu hubungi admin lingkungan untuk verifikasi kepemilikan akun.</p>
        <p class="hint">Setelah diverifikasi, admin memberikan tautan untuk membuat kata sandi baru melalui nomor WhatsApp terdaftar. Tautan berlaku 30 menit dan hanya dapat digunakan sekali.</p>
        <form method="post" action="<?= esc(site_url('lupa-kata-sandi'), 'attr') ?>">
            <?= csrf_field() ?>
            <label for="whatsapp_number">Nomor WhatsApp terdaftar</label>
            <input id="whatsapp_number" name="whatsapp_number" type="tel" inputmode="tel" autocomplete="username" maxlength="60" placeholder="0812 3456 7890" required>
            <button type="submit">Ajukan pemulihan akun</button>
        </form>
    <?php endif ?>
    <p class="account-action"><a href="<?= esc(site_url('masuk'), 'attr') ?>">Kembali ke halaman masuk</a></p>
</section>
<?= $this->endSection() ?>
