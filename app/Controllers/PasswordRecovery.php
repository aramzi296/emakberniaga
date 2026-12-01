<?php

namespace App\Controllers;

use App\Libraries\AccountCredentials;
use App\Models\PasswordRecoveryModel;
use CodeIgniter\HTTP\ResponseInterface;
use DomainException;
use Throwable;

class PasswordRecovery extends BaseController
{
    public function forgot(): ResponseInterface
    {
        return $this->form(false);
    }

    public function request(): ResponseInterface
    {
        if (! $this->limit('request', 5)) {
            return $this->form(false, ['Terlalu banyak permintaan. Coba lagi dalam 15 menit.'], 429);
        }
        $number = AccountCredentials::number($this->request->getPost('whatsapp_number'));
        if ($number === null) {
            return $this->form(false, ['Masukkan nomor WhatsApp Indonesia, misalnya 0812 3456 7890.'], 422);
        }
        $throttler = service('throttler');
        if ($throttler->check('password-recovery-number-' . hash('sha256', $number), 3, 900)) {
            try {
                (new PasswordRecoveryModel())->request($number);
            } catch (Throwable $error) {
                log_message('error', 'Gagal mencatat permintaan pemulihan akun.');
                return $this->form(false, ['Permintaan belum dapat diproses. Silakan coba lagi nanti.'], 503);
            }
        }

        return redirect()->to(site_url('lupa-kata-sandi'))->with('notice',
            'Jika nomor terdaftar pada akun aktif, permintaan pemulihan akan tersedia untuk admin. Hubungi admin lingkungan untuk verifikasi kepemilikan akun.');
    }

    public function resetForm(): ResponseInterface
    {
        return $this->form(true);
    }

    public function reset(): ResponseInterface
    {
        $token = $this->request->getPost('token');
        $safeToken = is_string($token) && preg_match('/\A[a-f0-9]{64}\z/', $token) ? $token : '';
        if (! $this->limit('reset', 10)) {
            return $this->form(true, ['Terlalu banyak percobaan. Coba lagi dalam 15 menit.'], 429, $safeToken);
        }
        try {
            (new PasswordRecoveryModel())->reset($token, $this->request->getPost('password'), $this->request->getPost('password_confirmation'));
        } catch (DomainException $error) {
            return $this->form(true, [$error->getMessage()], 422, $safeToken);
        } catch (Throwable $error) {
            log_message('error', 'Gagal menyelesaikan pemulihan akun.');
            return $this->form(true, ['Kata sandi belum tersimpan. Silakan coba lagi nanti.'], 503, $safeToken);
        }
        session()->destroy();

        return redirect()->to(site_url('masuk'))->with('notice', 'Kata sandi berhasil diganti. Silakan masuk dengan kata sandi baru.');
    }

    public function adminIndex(): ResponseInterface
    {
        return $this->adminPage();
    }

    public function adminAction(string $id): ResponseInterface
    {
        $reason = $this->request->getPost('reason');
        $action = $this->request->getPost('action');
        if (! ctype_digit($id) || strlen($id) > 18 || ! is_string($reason) || ! is_string($action)
            || ($action === 'issue' && $this->request->getPost('verified') !== '1')) {
            return $this->adminPage('Konfirmasikan verifikasi pemilik akun, pilih tindakan, dan isi catatan.', 422);
        }
        try {
            $issued = (new PasswordRecoveryModel())->act((int) $id, (int) session()->get('user_id'), $action, $reason);
        } catch (DomainException $error) {
            return $this->adminPage($error->getMessage(), $error->getCode());
        } catch (Throwable $error) {
            log_message('error', 'Gagal memproses tindakan admin untuk pemulihan akun.');
            return $this->adminPage('Perubahan belum tersimpan. Silakan coba lagi nanti.', 503);
        }
        if ($issued === null) {
            return redirect()->to(site_url('admin/pemulihan'))->with('notice', 'Permintaan pemulihan ditolak.');
        }

        return $this->adminPage(null, 200, $issued);
    }

    private function adminPage(?string $error = null, int $status = 200, ?array $issued = null): ResponseInterface
    {
        $rawPage = $this->request->getGet('page');
        $page = is_string($rawPage) ? max(1, min(1000000, (int) $rawPage)) : 1;
        $data = (new PasswordRecoveryModel())->listing($page);

        return $this->privateResponse($status)->setBody(view('admin/recovery', $data + [
            'title' => 'Pemulihan akun', 'section' => 'pemulihan', 'page' => $page, 'error' => $error, 'issued' => $issued,
        ]));
    }

    private function limit(string $kind, int $count): bool
    {
        return service('throttler')->check('password-recovery-' . $kind . '-' . hash('sha256', $this->request->getIPAddress()), $count, 900);
    }

    private function form(bool $reset, array $errors = [], int $status = 200, string $token = ''): ResponseInterface
    {
        return $this->privateResponse($status)->setBody(view('account/recovery', [
            'title' => $reset ? 'Buat kata sandi baru' : 'Lupa kata sandi', 'reset' => $reset,
            'errors' => $errors, 'token' => $token,
        ]));
    }

    private function privateResponse(int $status): ResponseInterface
    {
        return $this->response->noCache()->setStatusCode($status)
            ->setHeader('Referrer-Policy', 'no-referrer')->setHeader('X-Robots-Tag', 'noindex, nofollow')
            ->setHeader('Cache-Control', 'no-store, private');
    }
}
