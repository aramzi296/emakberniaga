<?php

namespace App\Controllers;

use App\Libraries\BatchSchedule;
use App\Libraries\CartRules;
use App\Libraries\CartSession;
use App\Models\CheckoutModel;
use CodeIgniter\HTTP\ResponseInterface;
use DomainException;

class Cart extends BaseController
{
    public function index(): ResponseInterface
    {
        return $this->cartPage();
    }

    public function add(): ResponseInterface
    {
        $id = $this->number('batch_id', PHP_INT_MAX);
        $quantity = $this->number('quantity', CartRules::MAX_QUANTITY);
        if ($id === null || $quantity === null) {
            return $this->cartPage('Pilih jumlah porsi yang valid.', 422);
        }

        $cart = CartSession::current();
        $items = $cart['items'];
        $count = ($items[$id] ?? 0) + $quantity;
        if ($count > CartRules::MAX_QUANTITY) {
            return $this->cartPage('Jumlah porsi terlalu besar.', 422);
        }
        $items[$id] = $count;
        $lines = (new CheckoutModel())->lines($items, BatchSchedule::now());
        $line = $lines[$id] ?? null;
        $issue = $line === null ? 'Penawaran tidak ditemukan.' : CartRules::issue($line);
        if ($issue !== null) {
            return $this->cartPage($issue, 409);
        }

        if (count($lines) !== count($items) || ! CartRules::compatible($lines) || CartRules::methods($lines) === []) {
            $token = bin2hex(random_bytes(16));
            session()->set('cart_replacement', [
                'token' => $token, 'revision' => $cart['revision'], 'id' => $id, 'quantity' => $quantity,
            ]);

            return $this->page('cart/replace', ['title' => 'Ganti isi keranjang?', 'line' => $line,
                'token' => $token, 'quantity' => $quantity], 409);
        }
        if (count($items) > CartRules::MAX_LINES) {
            return $this->cartPage('Keranjang dapat memuat maksimal 30 penawaran.', 422);
        }
        CartSession::store($items);

        return $this->saved('Menu ditambahkan ke keranjang.');
    }

    public function replace(): ResponseInterface
    {
        $pending = session()->get('cart_replacement');
        $token = $this->request->getPost('token');
        if ($pending === null || ! is_string($token) || ! hash_equals($pending['token'], $token)
            || CartSession::current()['revision'] !== $pending['revision']) {
            return $this->cartPage('Konfirmasi penggantian sudah tidak berlaku.', 409);
        }
        $items = [$pending['id'] => $pending['quantity']];
        $line = (new CheckoutModel())->lines($items, BatchSchedule::now())[$pending['id']] ?? null;
        $issue = $line === null ? 'Penawaran tidak ditemukan.' : CartRules::issue($line);
        if ($issue !== null) {
            return $this->cartPage($issue, 409);
        }
        CartSession::store($items);

        return $this->saved('Isi keranjang diganti.');
    }

    public function update(): ResponseInterface
    {
        $id = $this->number('batch_id', PHP_INT_MAX);
        $items = CartSession::current()['items'];
        if ($id === null || ! isset($items[$id])) {
            return $this->cartPage('Item tidak tersedia di keranjang Anda.', 422);
        }
        $action = $this->request->getPost('action');
        if ($action === 'hapus') {
            unset($items[$id]);
            CartSession::store($items);

            return $this->saved('Item dihapus dari keranjang.');
        }
        $quantity = $this->number('quantity', CartRules::MAX_QUANTITY);
        if ($action !== 'ubah' || $quantity === null) {
            return $this->cartPage('Pilih jumlah porsi yang valid.', 422);
        }
        $line = (new CheckoutModel())->lines([$id => $quantity], BatchSchedule::now())[$id] ?? null;
        $issue = $line === null ? 'Penawaran tidak ditemukan.' : CartRules::issue($line);
        if ($issue !== null) {
            return $this->cartPage($issue, 409);
        }
        $items[$id] = $quantity;
        CartSession::store($items);

        return $this->saved('Jumlah porsi diperbarui.');
    }

    private function cartPage(?string $message = null, int $status = 200): ResponseInterface
    {
        $items = CartSession::current()['items'];
        $lines = (new CheckoutModel())->lines($items, BatchSchedule::now());
        $ready = $items !== [] && count($items) === count($lines) && CartRules::compatible($lines)
            && CartRules::methods($lines) !== [];
        $issues = [];
        foreach ($lines as $id => $line) {
            $issues[$id] = CartRules::issue($line);
            try {
                $lines[$id]['subtotal'] = CartRules::subtotal((int) $line['price'], $line['quantity']);
            } catch (DomainException $error) {
                $issues[$id] ??= $error->getMessage();
            }
            $ready = $ready && $issues[$id] === null;
        }

        return $this->page('cart/index', ['title' => 'Keranjang'] + compact('items', 'lines', 'ready', 'issues', 'message'), $status);
    }

    private function number(string $field, int $max): ?int
    {
        $value = $this->request->getPost($field);
        $number = is_string($value)
            ? filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => $max]])
            : false;

        return $number === false ? null : $number;
    }

    private function saved(string $message): ResponseInterface
    {
        return redirect()->to(site_url('keranjang'))->with('notice', $message);
    }

    private function page(string $view, array $data, int $status): ResponseInterface
    {
        return $this->response->noCache()->setStatusCode($status)->setBody(view($view, $data));
    }
}
