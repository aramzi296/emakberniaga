<?php

namespace App\Controllers;

use App\Libraries\BatchSchedule;
use App\Libraries\CartRules;
use App\Libraries\CartSession;
use App\Models\CheckoutModel;
use App\Models\UserModel;
use CodeIgniter\HTTP\ResponseInterface;
use DomainException;
use Throwable;

class Checkout extends BaseController
{
    public function index(): ResponseInterface
    {
        $method = $this->request->getGet('metode');

        return $this->summary(is_string($method) ? $method : null);
    }

    public function submit(): ResponseInterface
    {
        $key = $this->request->getPost('checkout_key');
        $fingerprint = $this->request->getPost('fingerprint');
        $method = $this->request->getPost('method');
        if (! is_string($key) || ! preg_match('/\A[a-f0-9]{32}\z/', $key)
            || ! is_string($fingerprint) || ! preg_match('/\A[a-f0-9]{64}\z/', $fingerprint)
            || ! is_string($method) || ! isset(CartRules::METHODS[$method])) {
            return $this->summary(null, 'Formulir checkout tidak valid. Tinjau kembali ringkasan.', 422);
        }

        $cart = CartSession::current();
        $saved = (session()->get('checkout_quotes') ?? [])[$key] ?? null;
        $matches = $saved !== null && $saved['buyer'] === (string) session()->get('user_id')
            && $saved['revision'] === $cart['revision'] && $saved['method'] === $method
            && hash_equals($saved['fingerprint'], $fingerprint);

        try {
            $id = (new CheckoutModel())->place(
                session()->get('user_id'), $key, $fingerprint, $method, $matches ? $cart['items'] : null,
            );
        } catch (DomainException $error) {
            return $this->summary($method, $error->getMessage(), 409);
        } catch (Throwable $error) {
            log_message('error', 'Checkout gagal: {error}', ['error' => $error->getMessage()]);
            return $this->page('checkout/retry', ['title' => 'Checkout belum selesai']
                + compact('key', 'fingerprint', 'method'), 500);
        }
        if ($matches) {
            CartSession::store([]);
        }

        return redirect()->to(site_url('pesanan/konfirmasi/' . $id));
    }

    private function summary(?string $method, ?string $message = null, int $status = 200): ResponseInterface
    {
        $cart = CartSession::current();
        $model = new CheckoutModel();
        $lines = $model->lines($cart['items'], BatchSchedule::now());
        $methods = CartRules::methods($lines);
        $selected = $method !== null && isset($methods[$method]) ? $method : array_key_first($methods);
        $buyer = model(UserModel::class)->signedInUser();
        if ($buyer === null) {
            return redirect()->to(site_url('masuk'));
        }
        $quote = $key = $problem = null;
        try {
            $quote = $model->quote($cart['items'], $lines, $buyer, $selected ?? '');
            $key = bin2hex(random_bytes(16));
            $quotes = session()->get('checkout_quotes') ?? [];
            $quotes[$key] = ['buyer' => (string) $buyer['id'], 'revision' => $cart['revision'],
                'method' => $selected, 'fingerprint' => $quote['fingerprint']];
            session()->set('checkout_quotes', array_slice($quotes, -12, null, true));
        } catch (DomainException $error) {
            $problem = $error->getMessage();
        }

        return $this->page('checkout/summary', ['title' => 'Ringkasan checkout']
            + compact('methods', 'selected', 'quote', 'key', 'problem', 'message'), $status);
    }

    private function page(string $view, array $data, int $status = 200): ResponseInterface
    {
        return $this->response->noCache()->setStatusCode($status)->setBody(view($view, $data));
    }
}
