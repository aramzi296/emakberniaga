<?php

namespace App\Controllers;

use App\Libraries\DemoIdentity;
use App\Models\UserModel;
use CodeIgniter\HTTP\ResponseInterface;

class Account extends BaseController
{
    private const PROFILE_FIELDS = [
        'name' => ['Nama', 100],
        'housing_complex' => ['Perumahan', 100],
        'block_address' => ['Alamat blok/rumah', 100],
        'rt_rw' => ['RT/RW', 20],
    ];

    // Keep the password check on the same algorithm even when the account has no hash.
    private const DUMMY_HASH = '$2y$10$E6pBiaGvvcrobkJQIZcUCu27kAVakVksA5P3GHkuEjOEi8y67s3zGdata';

    public function registrationForm(): ResponseInterface
    {
        return $this->guestForm('daftar');
    }

    public function register(): ResponseInterface
    {
        $users = model(UserModel::class);
        if ($users->signedInUser() !== null) {
            return redirect()->to(site_url('profil'));
        }

        [$profile, $errors] = $this->submittedProfile();
        $rawNumber = $this->request->getPost('whatsapp_number');
        $number = $this->normalizeNumber($rawNumber);
        $password = $this->request->getPost('password');

        if ($number === null || DemoIdentity::reserved($number)) {
            $errors[] = 'Masukkan nomor WhatsApp Indonesia, misalnya 0812 3456 7890.';
        }
        if (! $this->validPassword($password)) {
            $errors[] = 'Kata sandi minimal 8 karakter dan maksimal 72 byte.';
        } elseif ($password !== $this->request->getPost('password_confirmation')) {
            $errors[] = 'Ulangi kata sandi yang sama.';
        }

        if ($errors === [] && ! $users->createPasswordAccount($number, password_hash($password, PASSWORD_BCRYPT), $profile)) {
            $errors[] = 'Nomor WhatsApp ini sudah terdaftar.';
        }

        if ($errors !== []) {
            $profile['whatsapp_number'] = is_string($rawNumber) ? mb_substr($rawNumber, 0, 60) : '';

            return $this->form('daftar', $profile, $errors, 422);
        }

        return redirect()->to(site_url('masuk'))->with('notice', 'Akun berhasil dibuat. Silakan masuk.');
    }

    public function loginForm(): ResponseInterface
    {
        return $this->guestForm('masuk');
    }

    public function login(): ResponseInterface
    {
        $users = model(UserModel::class);
        if ($users->signedInUser() !== null) {
            return redirect()->to(site_url('profil'));
        }

        $rawNumber = $this->request->getPost('whatsapp_number');
        $number = $this->normalizeNumber($rawNumber);
        $password = $this->request->getPost('password');
        $values = ['whatsapp_number' => is_string($rawNumber) ? mb_substr($rawNumber, 0, 60) : ''];
        $throttler = service('throttler');
        if (! $throttler->check('web-login-' . hash('sha256', $this->request->getIPAddress()), 12, 60)) {
            return $this->form('masuk', $values, ['Terlalu banyak percobaan masuk. Coba lagi sebentar.'], 429)
                ->setHeader('Retry-After', (string) $throttler->getTokenTime());
        }

        $user = $number === null
            || (ENVIRONMENT === 'production' && DemoIdentity::reserved($number))
            || (DemoIdentity::quickLoginNumber($number) && ! DemoIdentity::quickLoginAllowed($this->request->getServer('REMOTE_ADDR')))
            ? null : $users->where('whatsapp_number', $number)->first();
        $hash = $user['password_hash'] ?? null;

        if (! $this->validPassword($password) || ! password_verify($password, $hash ?? self::DUMMY_HASH) || $hash === null
            || ($user['is_active'] ?? 'f') !== 't') {
            return $this->form('masuk', $values, ['Nomor WhatsApp atau kata sandi salah.'], 422);
        }

        $session = session();
        $destination = $session->get('login_destination') ?? site_url('profil');
        $session->remove('login_destination');
        $session->regenerate(true);
        $session->set('user_id', $user['id']);
        $session->set('auth_version', (int) $user['auth_version']);

        return redirect()->to($destination);
    }

    public function profile(): ResponseInterface
    {
        $user = model(UserModel::class)->signedInUser();

        return $user === null ? redirect()->to(site_url('masuk')) : $this->form('profil', $user);
    }

    public function updateProfile(): ResponseInterface
    {
        $users = model(UserModel::class);
        $user = $users->signedInUser();
        if ($user === null) {
            return redirect()->to(site_url('masuk'));
        }

        [$profile, $errors] = $this->submittedProfile();
        if ($errors !== []) {
            return $this->form('profil', $profile + $user, $errors, 422);
        }

        if (! $users->update($user['id'], $profile)) {
            return $this->form('profil', $profile + $user, ['Profil belum tersimpan. Silakan coba lagi.'], 500);
        }

        return redirect()->to(site_url('profil'))->with('notice', 'Profil berhasil diperbarui.');
    }

    public function logout(): ResponseInterface
    {
        session()->destroy();

        return redirect()->to(site_url('/'));
    }

    private function guestForm(string $mode): ResponseInterface
    {
        return model(UserModel::class)->signedInUser() === null
            ? $this->form($mode)
            : redirect()->to(site_url('profil'));
    }

    private function form(string $mode, array $values = [], array $errors = [], int $status = 200): ResponseInterface
    {
        return $this->response->noCache()->setStatusCode($status)->setBody(view('account/form', [
            'title' => match ($mode) {
                'daftar' => 'Buat akun',
                'masuk' => 'Masuk',
                'profil' => 'Profil saya',
            },
            'mode' => $mode,
            'showQuickLogin' => $mode === 'masuk' && DemoIdentity::quickLoginAllowed($this->request->getServer('REMOTE_ADDR')),
            'values' => $values,
            'errors' => $errors,
        ]));
    }

    private function submittedProfile(): array
    {
        $profile = [];
        $errors = [];

        foreach (self::PROFILE_FIELDS as $field => [$label, $limit]) {
            $raw = $this->request->getPost($field) ?? '';
            $value = is_string($raw) ? preg_replace('/\A\s+|\s+\z/u', '', $raw) : null;

            if ($value === null || mb_strlen($value) > $limit || preg_match('/\p{Cc}/u', $value)) {
                $errors[] = "$label harus berupa teks dengan panjang maksimal $limit karakter.";
            } elseif ($value === '' && $field !== 'rt_rw') {
                $errors[] = "$label wajib diisi.";
            }

            $profile[$field] = $value === null || $value === '' ? null : mb_substr($value, 0, $limit);
        }

        return [$profile, $errors];
    }

    private function normalizeNumber(mixed $input): ?string
    {
        return \App\Libraries\AccountCredentials::number($input);
    }

    private function validPassword(mixed $password): bool
    {
        return \App\Libraries\AccountCredentials::validPassword($password);
    }
}
