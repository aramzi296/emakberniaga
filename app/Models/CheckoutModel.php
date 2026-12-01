<?php

namespace App\Models;

use App\Libraries\BatchSchedule;
use App\Libraries\CartRules;
use CodeIgniter\Database\BaseConnection;
use Config\Checkout;
use DateTimeImmutable;
use DomainException;
use RuntimeException;
use Throwable;

final class CheckoutModel
{
    private BaseConnection $db;
    private Checkout $config;

    public function __construct()
    {
        $this->db = db_connect();
        $this->config = \App\Libraries\MarketplaceSettings::checkout();
    }

    public function lines(array $items, DateTimeImmutable $now): array
    {
        if ($items === []) {
            return [];
        }
        $window = BatchSchedule::WINDOW_SQL;
        $rows = $this->db->query("
            SELECT b.id, b.product_id, b.batch_type, b.sale_date, b.remaining_stock, b.is_open,
                b.pickup_available, b.delivery_available, b.handoff_starts_at, b.handoff_ends_at,
                b.order_cutoff_at, $window AS in_window,
                p.name, p.price, s.id AS shop_id, s.shop_name,
                (s.is_open AND NOT s.is_suspended AND u.is_active
                    AND NOT p.is_archived AND NOT c.is_archived) AS shop_open,
                u.housing_complex, u.block_address, u.rt_rw
            FROM product_batches b
            JOIN products p ON p.id = b.product_id
            JOIN shops s ON s.id = p.shop_id
            JOIN users u ON u.id = s.user_id
            JOIN categories c ON c.id = p.category_id
            WHERE b.id IN :ids:
            ORDER BY b.id
            ", BatchSchedule::bindings($now) + ['ids' => array_keys($items)])->getResultArray();

        $lines = [];
        foreach ($rows as $row) {
            $lines[$row['id']] = $row + ['quantity' => $items[$row['id']]];
        }

        return $lines;
    }

    public function quote(array $items, array $lines, array $buyer, string $method): array
    {
        if ($items === []) {
            throw new DomainException('Keranjang masih kosong.');
        }
        if (count($lines) !== count($items)) {
            throw new DomainException('Ada penawaran yang sudah tidak tersedia. Perbarui keranjang Anda.');
        }
        if (! CartRules::compatible($lines)) {
            throw new DomainException('Pilih produk dari satu lapak dengan jadwal dan jenis pesanan yang sama.');
        }
        foreach ($lines as $line) {
            $issue = CartRules::issue($line);
            if ($issue !== null) {
                throw new DomainException($line['name'] . ' — ' . $issue . ' Perbarui keranjang Anda.');
            }
        }
        $methods = CartRules::methods($lines);
        if (! isset($methods[$method])) {
            throw new DomainException('Metode serah terima tersebut tidak tersedia untuk semua item.');
        }

        $first = reset($lines);
        [$shopId, $type, $start, $end] = CartRules::group($first);
        $deliveryFee = $method === 'DELIVERY' ? $this->config->deliveryFee : 0;
        $total = $deliveryFee;
        if ($deliveryFee < 0 || $this->config->sellerResponseMinutes < 1) {
            throw new RuntimeException('Konfigurasi checkout tidak valid.');
        }
        $snapshot = [];
        foreach ($lines as $line) {
            $subtotal = CartRules::subtotal((int) $line['price'], $line['quantity']);
            if ($subtotal > PHP_INT_MAX - $total) {
                throw new DomainException('Nilai pesanan terlalu besar. Kurangi jumlah porsi.');
            }
            $total += $subtotal;
            $snapshot[] = array_intersect_key($line, array_flip([
                'id', 'product_id', 'name', 'price', 'quantity', 'batch_type', 'sale_date',
                'remaining_stock', 'pickup_available', 'delivery_available', 'order_cutoff_at',
            ])) + ['subtotal' => $subtotal];
        }
        $quote = [
            'shop_id' => $shopId,
            'shop_name' => $first['shop_name'],
            'order_type' => $type,
            'delivery_method' => $method,
            'delivery_fee' => $deliveryFee,
            'total_amount' => $total,
            'handoff_starts_at' => $start,
            'handoff_ends_at' => $end,
            'address' => CartRules::address($method === 'PICKUP' ? $first : $buyer),
            'items' => $snapshot,
        ];

        return $quote + ['fingerprint' => hash('sha256', json_encode($quote, JSON_THROW_ON_ERROR))];
    }

    public function place(string|int $buyerId, string $key, string $fingerprint, string $method, ?array $items): string
    {
        if (! $this->db->transBegin()) {
            throw new RuntimeException('Gagal memulai transaksi checkout.');
        }

        try {
            if ($this->db->query('SET TRANSACTION ISOLATION LEVEL READ COMMITTED') === false) {
                throw new RuntimeException('Gagal mengatur isolasi transaksi checkout.');
            }
            // Serialize this attempt across sessions and PHP processes before checking for a prior result.
            $this->db->query('SELECT pg_advisory_xact_lock(hashtextextended(?, 0))',
                ['dapur-checkout:' . $buyerId . ':' . $key])->getRowArray();
            $existing = $this->byKey($buyerId, $key);
            if ($existing !== null) {
                if ($existing['checkout_fingerprint'] !== $fingerprint || $existing['delivery_method'] !== $method) {
                    throw new DomainException('Kunci checkout ini sudah digunakan untuk rincian lain.');
                }
                $orderId = (string) $existing['id'];
            } else {
                if ($items === null || $items === []) {
                    throw new DomainException('Ringkasan checkout sudah tidak berlaku. Tinjau kembali keranjang Anda.');
                }
                $orderId = $this->create($buyerId, $key, $fingerprint, $method, $items);
            }

            if (! $this->db->transStatus() || ! $this->db->transCommit()) {
                throw new RuntimeException('Transaksi checkout belum tersimpan.');
            }

            return $orderId;
        } catch (Throwable $error) {
            $this->db->transRollback();
            throw $error;
        }
    }

    private function create(string|int $buyerId, string $key, string $fingerprint, string $method, array $items): string
    {
        $ids = array_keys($items);
        $this->db->query('SELECT id FROM product_batches WHERE id IN ? ORDER BY id FOR UPDATE', [$ids])->getResultArray();
        // Keep price, shop status, and the seller's pickup address stable through commit.
        $this->db->query('SELECT b.id FROM product_batches b JOIN products p ON p.id = b.product_id
            JOIN shops s ON s.id = p.shop_id JOIN users u ON u.id = s.user_id
            JOIN categories c ON c.id = p.category_id
            WHERE b.id IN ? ORDER BY b.id FOR SHARE OF p, s, u, c', [$ids])->getResultArray();
        $buyer = $this->db->query('SELECT housing_complex, block_address, rt_rw FROM users WHERE id = ? AND is_active FOR SHARE',
            [$buyerId])->getRowArray();
        if ($buyer === null) {
            throw new DomainException('Akun pembeli sudah tidak tersedia.');
        }

        // Take the WIB time after waiting for locks, including when the wait crosses a date or cutoff.
        $now = BatchSchedule::now();
        $quote = $this->quote($items, $this->lines($items, $now), $buyer, $method);
        if (! hash_equals($quote['fingerprint'], $fingerprint)) {
            throw new DomainException('Rincian pesanan berubah. Periksa ringkasan terbaru sebelum membuat pesanan.');
        }
        $deadline = $now->modify('+' . $this->config->sellerResponseMinutes . ' minutes');
        if ($quote['order_type'] === 'PRE_ORDER') {
            foreach ($quote['items'] as $item) {
                $deadline = min($deadline, new DateTimeImmutable($item['order_cutoff_at']));
            }
        }
        $createdAt = $now->format('Y-m-d H:i:s.uP');
        $order = array_intersect_key($quote, array_flip([
            'shop_id', 'order_type', 'delivery_method', 'delivery_fee', 'total_amount',
            'handoff_starts_at', 'handoff_ends_at',
        ])) + [
            'order_code' => 'BT-' . strtoupper(bin2hex(random_bytes(10))),
            'buyer_id' => $buyerId,
            'checkout_idempotency_key' => $key,
            'checkout_fingerprint' => $fingerprint,
            'pickup_address' => $method === 'PICKUP' ? $quote['address'] : null,
            'delivery_address' => $method === 'DELIVERY' ? $quote['address'] : null,
            'seller_response_due_at' => $deadline->format('Y-m-d H:i:s.uP'),
            'created_at' => $createdAt,
            'payment_method' => 'COD',
            'status' => 'PENDING',
        ];
        if (! $this->db->table('orders')->insert($order)) {
            throw new RuntimeException('Gagal menyimpan pesanan.');
        }
        $orderId = $this->byKey($buyerId, $key)['id'];
        $orderItems = [];
        foreach ($quote['items'] as $item) {
            $updated = $this->db->query('UPDATE product_batches SET remaining_stock = remaining_stock - ?, updated_at = ?
                WHERE id = ? AND remaining_stock >= ?', [$item['quantity'], $createdAt, $item['id'], $item['quantity']]);
            if ($updated === false || $this->db->affectedRows() !== 1) {
                throw new RuntimeException('Gagal menyimpan perubahan stok.');
            }
            $orderItems[] = [
                'order_id' => $orderId,
                'shop_id' => $quote['shop_id'],
                'product_id' => $item['product_id'],
                'product_batch_id' => $item['id'],
                'product_name' => $item['name'],
                'quantity' => $item['quantity'],
                'unit_price' => $item['price'],
            ];
        }
        if ($this->db->table('order_items')->insertBatch($orderItems) !== count($orderItems)) {
            throw new RuntimeException('Gagal menyimpan rincian pesanan.');
        }

        return (string) $orderId;
    }

    private function byKey(string|int $buyerId, string $key): ?array
    {
        return $this->db->table('orders')->select('id, checkout_fingerprint, delivery_method')
            ->where(['buyer_id' => $buyerId, 'checkout_idempotency_key' => $key])->get()->getRowArray();
    }
}
