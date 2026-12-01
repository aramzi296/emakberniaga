<?= view('account/area', [
    'title' => 'Permintaan ditolak',
    'message' => $exception instanceof \CodeIgniter\Security\Exceptions\SecurityException
        ? lang('Security.disallowedAction')
        : 'Akun Anda tidak memiliki akses ke halaman ini.',
]) ?>
