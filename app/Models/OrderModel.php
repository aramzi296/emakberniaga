<?php

namespace App\Models;

use App\Libraries\OrderWorkflow;
use CodeIgniter\Database\BaseBuilder;
use CodeIgniter\Database\BaseConnection;
use DateTimeImmutable;
use DomainException;
use RuntimeException;
use Throwable;

final class OrderModel
{
    // Checkout caps the saved deadline. A later change may further shorten it, but cannot extend it.
    private const DEADLINE = "LEAST(o.seller_response_due_at, (
        SELECT min(b.order_cutoff_at) FROM order_items i JOIN product_batches b ON b.id = i.product_batch_id
        WHERE i.order_id = o.id AND o.order_type = 'PRE_ORDER' AND o.status = 'PENDING'
    ))";

    private BaseConnection $db;

    public function __construct()
    {
        $this->db = db_connect();
    }

    public function listing(string|int $userId, bool $seller, ?int $before, int $limit): array
    {
        $orders = $this->owned($userId, $seller)
            ->select('o.id, o.order_code, o.status, o.order_type, o.total_amount, o.delivery_method,
                o.handoff_starts_at, o.handoff_ends_at, o.created_at, s.shop_name')
            ->select(self::DEADLINE . ' AS effective_due_at', false);
        if ($before !== null) {
            $orders->where('o.id <', $before);
        }

        return $orders->orderBy('o.id', 'DESC')->get($limit)->getResultArray();
    }

    public function detail(string|int $userId, bool $seller, int $id): ?array
    {
        $order = $this->owned($userId, $seller)
            ->select('o.*, s.shop_name, buyer.whatsapp_number AS buyer_phone, owner.whatsapp_number AS seller_phone')
            ->select(self::DEADLINE . ' AS effective_due_at', false)
            ->join('users buyer', 'buyer.id = o.buyer_id')
            ->join('users owner', 'owner.id = s.user_id')
            ->where('o.id', $id)->get()->getRowArray();
        if ($order === null) {
            return null;
        }

        $order['items'] = $this->db->table('order_items')->where('order_id', $id)->orderBy('id')->get()->getResultArray();

        return $order;
    }

    public function dueIds(int $after, int $limit): array
    {
        return array_column($this->db->table('orders o')->select('o.id')
            ->where('o.status', 'PENDING')->where('o.id >', $after)
            ->where(self::DEADLINE . ' <= statement_timestamp()', null, false)
            ->orderBy('o.id')->get($limit)->getResultArray(), 'id');
    }

    public function transition(int $id, string $action, string|int|null $userId = null): ?array
    {
        $seller = in_array($action, OrderWorkflow::SELLER_ACTIONS, true);
        $system = $action === 'expire';
        if ($system !== ($userId === null) || (! $system && ! $seller && $action !== 'batal')) {
            throw new DomainException('Aksi pesanan tidak tersedia.', 422);
        }
        if (! $this->db->transBegin()) {
            throw new RuntimeException('Gagal memulai transaksi pesanan.');
        }

        try {
            $this->write('SET TRANSACTION ISOLATION LEVEL READ COMMITTED');
            $order = $this->lockOrder($id, $seller, $userId);
            if ($order === null) {
                if (! $system) {
                    throw new DomainException('Pesanan tersebut tidak tersedia untuk akun ini.', 404);
                }
                $next = null;
            } else {
                $next = $this->apply($order, $action);
            }
            if (! $this->db->transStatus() || ! $this->db->transCommit()) {
                throw new RuntimeException('Perubahan pesanan belum tersimpan.');
            }

            return $next;
        } catch (Throwable $error) {
            $this->db->transRollback();
            $this->db->resetTransStatus();
            throw $error;
        }
    }

    /** Called inside AdminModel's authorized, audited transaction with the order locked. */
    public function applyAdmin(array $order, mixed $action): void
    {
        if (! is_string($action) || ! in_array($action, [...OrderWorkflow::SELLER_ACTIONS, 'batal', 'bayar'], true)) {
            throw new DomainException('Aksi pesanan tidak tersedia.', 422);
        }
        if ($action === 'bayar') {
            if ($order['status'] !== 'COMPLETED' || $order['payment_status'] !== 'UNPAID') {
                throw new DomainException('Konfirmasi COD hanya tersedia untuk pesanan selesai yang belum dibayar.', 409);
            }
            $this->write("UPDATE orders SET payment_status = 'PAID', updated_at = clock_timestamp() WHERE id = ?", [$order['id']]);
        } else {
            $next = $this->apply($order, $action);
            if ($next !== null && $next['status'] === 'CANCELLED' && $next['reason'] !== 'EXPIRED') {
                $this->write("UPDATE orders SET cancellation_reason = 'ADMIN_CANCELLED' WHERE id = ?", [$order['id']]);
            }
        }
    }

    private function owned(string|int $userId, bool $seller): BaseBuilder
    {
        return $this->db->table('orders o')->join('shops s', 's.id = o.shop_id')
            ->where($seller ? 's.user_id' : 'o.buyer_id', $userId);
    }

    private function lockOrder(int $id, bool $seller, string|int|null $userId): ?array
    {
        if ($seller) {
            return $this->db->query('SELECT o.* FROM orders o JOIN shops s ON s.id = o.shop_id
                WHERE o.id = ? AND s.user_id = ? FOR UPDATE OF o FOR SHARE OF s', [$id, $userId])->getRowArray();
        }
        if ($userId !== null) {
            return $this->db->query('SELECT * FROM orders WHERE id = ? AND buyer_id = ? FOR UPDATE',
                [$id, $userId])->getRowArray();
        }

        return $this->db->query('SELECT * FROM orders WHERE id = ? FOR UPDATE', [$id])->getRowArray();
    }

    private function apply(array $order, string $action): ?array
    {
        $batches = [];
        $deadline = new DateTimeImmutable($order['seller_response_due_at']);
        if ($order['status'] === 'PENDING') {
            $batches = $this->db->query('SELECT b.id, b.order_cutoff_at, reserved.quantity
                FROM product_batches b JOIN (
                    SELECT product_batch_id, SUM(quantity) AS quantity
                    FROM order_items WHERE order_id = ? GROUP BY product_batch_id
                ) reserved ON reserved.product_batch_id = b.id
                ORDER BY b.id FOR UPDATE OF b', [$order['id']])->getResultArray();
            if ($order['order_type'] === 'PRE_ORDER') {
                foreach ($batches as $batch) {
                    if ($batch['order_cutoff_at'] !== null) {
                        $deadline = min($deadline, new DateTimeImmutable($batch['order_cutoff_at']));
                    }
                }
            }
        }

        // Read the clock after acquiring locks. A request that waited can now be past the deadline.
        $timestamp = $this->db->query('SELECT clock_timestamp() AS checked_at')->getRowArray()['checked_at'];
        $order['effective_due_at'] = $deadline->format('Y-m-d H:i:s.uP');
        $next = OrderWorkflow::next($order, $action, new DateTimeImmutable($timestamp));
        if ($next === null) {
            return null;
        }

        $this->write('UPDATE orders SET status = ?, cancellation_reason = ?, updated_at = ? WHERE id = ?',
            [$next['status'], $next['reason'], $timestamp, $order['id']]);
        if ($next['status'] === 'CANCELLED') {
            foreach ($batches as $batch) {
                $this->write('UPDATE product_batches SET remaining_stock = remaining_stock + ?, updated_at = ? WHERE id = ?',
                    [$batch['quantity'], $timestamp, $batch['id']]);
            }
        }

        return $next;
    }

    private function write(string $sql, array $bindings = []): void
    {
        if ($this->db->query($sql, $bindings) === false) {
            throw new RuntimeException('Gagal menyimpan perubahan pesanan.');
        }
    }
}
