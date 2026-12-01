<?php
use App\Libraries\BatchSchedule;
$labels = ['PENDING' => 'Menunggu verifikasi', 'ISSUED' => 'Tautan diterbitkan', 'COMPLETED' => 'Selesai', 'REJECTED' => 'Ditolak'];
?>
<?= $this->extend('admin/layout') ?>
<?= $this->section('content') ?>
<div class="admin-heading"><div><h1>Pemulihan akun</h1><p class="muted"><?= esc($total) ?> permintaan · 25 per halaman</p></div></div>
<?php if ($error !== null): ?><p class="errors" role="alert"><?= esc($error) ?></p><?php endif ?>
<?php if ($issued !== null): ?>
    <?php $link = site_url('atur-ulang-kata-sandi') . '#' . $issued['token']; ?>
    <section class="card"><h2>Tautan pemulihan siap diberikan</h2>
        <p>Kirim hanya ke nomor terdaftar <strong>+<?= esc($issued['number']) ?></strong> setelah memverifikasi pemilik akun.</p>
        <label for="reset-link">Tautan sekali pakai</label><textarea readonly id="reset-link" rows="3"><?= esc($link) ?></textarea>
        <p class="hint">Berlaku sampai <?= esc(BatchSchedule::display($issued['expires_at'])) ?> WIB. Tautan rahasia hanya ditampilkan pada halaman hasil ini; jangan bagikan kepada pihak lain.</p>
        <a class="action-link primary" rel="noreferrer noopener" target="_blank" href="<?= esc('https://wa.me/' . $issued['number'] . '?text=' . rawurlencode('Tautan pemulihan akun Dapur Tempayan Anda (berlaku 30 menit, sekali pakai). Jangan bagikan tautan ini: ' . $link), 'attr') ?>">Buka WhatsApp untuk mengirim tautan</a>
    </section>
<?php endif ?>
<section class="card"><h2>Permintaan pengguna</h2><p>Konfirmasikan kepemilikan nomor melalui komunikasi dengan pemilik akun sebelum menerbitkan tautan. Pencocokan nama dan alamat saja tidak cukup sebagai bukti kepemilikan.</p>
<p class="hint">Permintaan berulang tidak membatalkan tautan yang masih berlaku. Jika tautan hilang, tunggu kedaluwarsa untuk menerbitkan ulang, atau tolak permintaan agar tautan dicabut.</p>
<?php if ($rows === []): ?><p>Belum ada permintaan pemulihan.</p><?php endif ?>
<?php foreach ($rows as $row): ?>
    <article class="card">
        <div class="heading-row"><h3><?= esc($row['name']) ?></h3><span class="admin-badge"><?= esc($labels[$row['status']]) ?></span></div>
        <p><a href="<?= esc(site_url('admin/warga/' . $row['user_id']), 'attr') ?>">Akun #<?= esc($row['user_id']) ?></a> · +<?= esc($row['whatsapp_number']) ?> · <?= $row['is_active'] === 't' ? 'Aktif' : 'Nonaktif' ?></p>
        <p class="hint">Diajukan <?= esc(BatchSchedule::display($row['created_at'])) ?> WIB<?= $row['expires_at'] ? ' · Batas tautan ' . esc(BatchSchedule::display($row['expires_at'])) . ' WIB' : '' ?></p>
        <?php if (in_array($row['status'], ['PENDING', 'ISSUED'], true)): ?>
            <form method="post" action="<?= esc(site_url('admin/pemulihan/' . $row['id']), 'attr') ?>">
                <?= csrf_field() ?>
                <label class="admin-check"><input type="checkbox" name="verified" value="1"> Saya sudah memverifikasi kepemilikan nomor WhatsApp terdaftar.</label>
                <label for="reason-<?= esc($row['id'], 'attr') ?>">Catatan verifikasi atau alasan penolakan</label>
                <textarea name="reason" id="reason-<?= esc($row['id'], 'attr') ?>" required maxlength="500" rows="2"></textarea>
                <label for="action-<?= esc($row['id'], 'attr') ?>">Tindakan</label>
                <select name="action" id="action-<?= esc($row['id'], 'attr') ?>" required><option value="">Pilih tindakan</option><?php if ($row['is_active'] === 't'): ?><option value="issue">Terbitkan tautan pemulihan</option><?php endif ?><option value="reject">Tolak dan cabut tautan</option></select>
                <button type="submit">Jalankan tindakan</button>
            </form>
        <?php endif ?>
    </article>
<?php endforeach ?>
<nav class="admin-pagination" aria-label="Halaman permintaan">
    <?php if ($page > 1): ?><a href="<?= esc(site_url('admin/pemulihan') . '?page=' . ($page - 1), 'attr') ?>">Sebelumnya</a><?php endif ?>
    <span>Halaman <?= esc($page) ?></span>
    <?php if ($page * 25 < $total): ?><a href="<?= esc(site_url('admin/pemulihan') . '?page=' . ($page + 1), 'attr') ?>">Berikutnya</a><?php endif ?>
</nav></section>
<?= $this->endSection() ?>
