<?php

namespace App\Controllers;

use App\Libraries\BatchSchedule;
use App\Libraries\DemoIdentity;
use App\Libraries\OrderWorkflow;
use App\Models\OrderModel;
use CodeIgniter\HTTP\ResponseInterface;
use DomainException;

class Orders extends BaseController
{
    private const PAGE_SIZE = 20;

    public function buyerIndex(): ResponseInterface
    {
        return $this->listing(false);
    }

    public function sellerIndex(): ResponseInterface
    {
        return $this->listing(true);
    }

    public function buyerDetail(string $id): ResponseInterface
    {
        return $this->detail($id, false);
    }

    public function sellerDetail(string $id): ResponseInterface
    {
        return $this->detail($id, true);
    }

    public function confirmation(string $id): ResponseInterface
    {
        return $this->detail($id, false, true);
    }

    public function buyerAction(string $id): ResponseInterface
    {
        return $this->action($id, false, 'batal');
    }

    public function sellerAction(string $id): ResponseInterface
    {
        $action = $this->request->getPost('action');
        if (! is_string($action) || ! in_array($action, OrderWorkflow::SELLER_ACTIONS, true)) {
            return $this->page('account/area', [
                'title' => 'Aksi tidak tersedia', 'message' => 'Pilih aksi dari halaman detail pesanan.',
            ], 422);
        }

        return $this->action($id, true, $action);
    }

    private function listing(bool $seller): ResponseInterface
    {
        $cursor = $this->request->getGet('sebelum');
        $before = is_string($cursor) ? $this->id($cursor) : null;
        $orders = (new OrderModel())->listing(session()->get('user_id'), $seller, $before, self::PAGE_SIZE + 1);
        $next = null;
        if (count($orders) > self::PAGE_SIZE) {
            array_pop($orders);
            $next = end($orders)['id'];
        }
        $title = $seller ? 'Pesanan masuk' : 'Pesanan Saya';
        $base = $seller ? 'penjual/pesanan' : 'pesanan';

        return $this->page('orders/index', compact('title', 'seller', 'base', 'orders', 'before', 'next'));
    }

    private function detail(string $rawId, bool $seller, bool $confirmation = false): ResponseInterface
    {
        $id = $this->id($rawId);
        $order = $id === null ? null : (new OrderModel())->detail(session()->get('user_id'), $seller, $id);
        if ($order === null) {
            return $this->notFound();
        }
        $now = BatchSchedule::now();
        $actions = OrderWorkflow::actions($order, $seller, $now);
        $overdue = $order['status'] === 'PENDING' && OrderWorkflow::deadlineReached($order['effective_due_at'], $now);
        $title = $confirmation && $order['status'] === 'PENDING' ? 'Pesanan dibuat' : 'Detail pesanan';
        $number = $seller ? $order['buyer_phone'] : $order['seller_phone'];
        $contact = in_array($order['status'], OrderWorkflow::ACTIVE, true)
            && ! DemoIdentity::reserved($order['buyer_phone']) && ! DemoIdentity::reserved($order['seller_phone'])
            && preg_match('/\A628[0-9]{1,12}\z/', $number) ? $number : null;

        return $this->page('orders/detail', compact('title', 'order', 'seller', 'actions', 'overdue', 'contact'));
    }

    private function action(string $rawId, bool $seller, string $action): ResponseInterface
    {
        $id = $this->id($rawId);
        if ($id === null) {
            return $this->notFound();
        }
        try {
            $result = (new OrderModel())->transition($id, $action, session()->get('user_id'));
        } catch (DomainException $error) {
            if ($error->getCode() === 404) {
                return $this->notFound();
            }

            return $this->page('account/area', [
                'title' => 'Aksi tidak tersedia',
                'message' => $error->getMessage(),
            ], 409);
        }

        $notice = $result['reason'] !== null ? OrderWorkflow::REASONS[$result['reason']] . '.'
            : 'Status pesanan diperbarui menjadi ' . OrderWorkflow::STATUS[$result['status']] . '.';
        $base = $seller ? 'penjual/pesanan/' : 'pesanan/';

        return redirect()->to(site_url($base . $id))->with('notice', $notice);
    }

    private function id(string $value): ?int
    {
        $id = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

        return $id === false ? null : $id;
    }

    private function notFound(): ResponseInterface
    {
        return $this->page('account/area', [
            'title' => 'Pesanan tidak ditemukan',
            'message' => 'Pesanan tersebut tidak tersedia untuk akun ini.',
        ], 404);
    }

    private function page(string $view, array $data, int $status = 200): ResponseInterface
    {
        return $this->response->noCache()->setStatusCode($status)->setBody(view($view, $data));
    }
}
