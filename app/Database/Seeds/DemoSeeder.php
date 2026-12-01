<?php

namespace App\Database\Seeds;

use App\Libraries\BatchSchedule;
use App\Libraries\CartRules;
use App\Libraries\DemoIdentity;
use CodeIgniter\Database\Seeder;
use Config\Checkout;
use DateTimeImmutable;
use RuntimeException;
use Throwable;

class DemoSeeder extends Seeder
{
    private const HOUSING = 'Perumahan Taman Tempayan Demo';
    private const PASSWORD = 'DapurDemo!2026';
    private const MARKER = 'dapur-demo-v1-selesai';
    private const PENDING_PREFIX = 'dapur-demo-v1-pending-';

    private DateTimeImmutable $now;

    public function run(): void
    {
        if (! in_array(ENVIRONMENT, ['development', 'testing'], true)) {
            throw new RuntimeException('DemoSeeder hanya dapat dijalankan di development atau testing.');
        }
        if (! $this->db->transBegin()) {
            throw new RuntimeException('Gagal memulai transaksi demo.');
        }

        try {
            $this->db->query('SELECT pg_advisory_xact_lock(hashtext(?))', ['dapur-tempayan-demo-v1'])->getRowArray();
            $this->now = BatchSchedule::now();
            $this->call(CategorySeeder::class);
            $accounts = $this->accounts();
            $this->populate($accounts);
            if (! $this->db->transStatus() || ! $this->db->transCommit()) {
                throw new RuntimeException('Data demo belum tersimpan.');
            }
        } catch (Throwable $error) {
            $this->db->transRollback();
            throw $error;
        }
    }

    private function accounts(): array
    {
        $definitions = [
            DemoIdentity::BUYER => ['Pembeli Demo', 'Blok A-01'],
            DemoIdentity::MELATI => ['Penjual Melati Demo', 'Blok B-01'],
            DemoIdentity::KENANGA => ['Penjual Kenanga Demo', 'Blok B-02'],
            DemoIdentity::CEMARA => ['Penjual Cemara Demo', 'Blok B-03'],
        ];
        $existing = $this->db->table('users')->whereIn('whatsapp_number', array_keys($definitions))->get()->getResultArray();
        $accounts = array_column($existing, null, 'whatsapp_number');
        $marker = $this->db->table('orders o')->select('o.buyer_id, o.checkout_idempotency_key, s.user_id')
            ->join('shops s', 's.id = o.shop_id')->where('o.order_code', 'DEMO-SELESAI')->get()->getRowArray();
        if ($existing !== [] || $marker !== null) {
            if (count($accounts) !== count($definitions) || $marker === null
                || $marker['checkout_idempotency_key'] !== self::MARKER
                || $marker['buyer_id'] !== $accounts[DemoIdentity::BUYER]['id']
                || $marker['user_id'] !== $accounts[DemoIdentity::MELATI]['id']) {
                throw new RuntimeException('Identitas demo sudah dipakai oleh data lain. Gunakan database demo terpisah.');
            }

            return $accounts;
        }

        foreach ($definitions as $number => [$name, $address]) {
            $row = [
                'whatsapp_number' => $number,
                'name' => $name,
                'housing_complex' => self::HOUSING,
                'block_address' => $address,
                'is_verified' => $number !== DemoIdentity::BUYER,
                'password_hash' => password_hash(self::PASSWORD, PASSWORD_BCRYPT),
            ];
            $accounts[$number] = $row + ['id' => $this->insert('users', $row)];
        }

        return $accounts;
    }

    private function populate(array $accounts): void
    {
        $buyer = $accounts[DemoIdentity::BUYER];
        $melati = $this->shop($accounts[DemoIdentity::MELATI]['id'], 'Dapur Melati Demo', true);
        $kenanga = $this->shop($accounts[DemoIdentity::KENANGA]['id'], 'Kedai Kenanga Demo', true);
        $cemara = $this->shop($accounts[DemoIdentity::CEMARA]['id'], 'Kedai Cemara Demo', false);
        $categories = array_column($this->db->table('categories')->get()->getResultArray(), 'id', 'slug');

        $nasi = $this->product($melati, 'nasi', 'Nasi Uduk Demo', $categories['lauk-matang'], 18000);
        $puding = $this->product($melati, 'puding', 'Puding Cokelat Demo', $categories['cemilan-kue'], 8000);
        $bolu = $this->product($melati, 'bolu', 'Bolu Kukus Pre-order Demo', $categories['cemilan-kue'], 16000);
        $sup = $this->product($kenanga, 'sup', 'Sup Sayur Demo', $categories['lauk-matang'], 15000);
        $frozen = $this->product($kenanga, 'frozen', 'Risol Beku Demo', $categories['frozen-food'], 22000);
        $jus = $this->product($cemara, 'jus', 'Jus Jambu Demo', $categories['minuman'], 10000);

        $today = $this->now->format('Y-m-d');
        $nasiBatch = $this->batch($nasi, 'harian:' . $today, 'DAILY_READY', 16, $today);
        $pudingBatch = $this->batch($puding, 'harian:' . $today, 'DAILY_READY', 0, $today);
        $supBatch = $this->batch($sup, 'harian:' . $today, 'DAILY_READY', 8, $today);
        $this->batch($frozen, 'lintas-hari', 'MULTI_DAY', 12, $this->now->modify('-1 day')->format('Y-m-d'));
        $this->batch($jus, 'harian:' . $today, 'DAILY_READY', 6, $today);
        $this->preOrder($bolu, $this->now->setTime(0, 0));
        $tomorrow = $this->preOrder($bolu, $this->now->modify('+1 day')->setTime(0, 0));

        // The sold-out pudding has two units in its completed order.
        $this->order($buyer, $accounts[DemoIdentity::MELATI], $puding, $pudingBatch, 'DEMO-SELESAI',
            self::MARKER, 'COMPLETED', 'PICKUP', 2);
        $this->order($buyer, $accounts[DemoIdentity::MELATI], $nasi, $nasiBatch, 'DEMO-SIAP',
            'dapur-demo-v1-siap', 'READY_FOR_PICKUP', 'PICKUP', 1);
        $this->order($buyer, $accounts[DemoIdentity::KENANGA], $sup, $supBatch, 'DEMO-DIANTAR',
            'dapur-demo-v1-diantar', 'DELIVERING', 'DELIVERY', 1);
        $this->order($buyer, $accounts[DemoIdentity::MELATI], $bolu, $tomorrow, 'DEMO-JADWAL',
            'dapur-demo-v1-jadwal', 'SCHEDULED', 'DELIVERY', 1);
        $this->order($buyer, $accounts[DemoIdentity::MELATI], $nasi, $nasiBatch, 'DEMO-BATAL',
            'dapur-demo-v1-batal', 'CANCELLED', 'PICKUP', 1);

        $pending = $this->db->table('orders')->where('buyer_id', $buyer['id'])->where('status', 'PENDING')
            ->where('seller_response_due_at >', $this->stamp($this->now))
            ->like('checkout_idempotency_key', self::PENDING_PREFIX, 'after')->get(1)->getRowArray();
        if ($pending === null && $nasiBatch['is_open'] === 't' && (int) $nasiBatch['remaining_stock'] > 0) {
            $token = strtoupper(bin2hex(random_bytes(8)));
            $this->order($buyer, $accounts[DemoIdentity::MELATI], $nasi, $nasiBatch, 'DEMO-' . $token,
                self::PENDING_PREFIX . $token, 'PENDING', 'PICKUP', 1);
        }
    }

    private function shop(string|int $userId, string $name, bool $open): string
    {
        $existing = $this->db->table('shops')->where('user_id', $userId)->get()->getRowArray();

        return $existing['id'] ?? $this->insert('shops', [
            'user_id' => $userId, 'shop_name' => $name, 'description' => 'Lapak fiktif untuk mencoba aplikasi.', 'is_open' => $open,
        ]);
    }

    private function product(string $shop, string $slot, string $name, string|int $category, int $price): array
    {
        // The fixture prefix identifies the product through its batches even after the demo seller edits its name.
        $prefix = substr(hash('sha256', 'dapur-demo-v1:' . $slot), 0, 16);
        $product = $this->db->table('products p')->select('p.*')
            ->join('product_batches b', 'b.product_id = p.id')->where('p.shop_id', $shop)
            ->like('b.creation_key', $prefix, 'after')->orderBy('b.id')->get(1)->getRowArray();
        if ($product === null) {
            $product = ['shop_id' => $shop, 'category_id' => $category, 'name' => $name, 'price' => $price];
            $product['id'] = $this->insert('products', $product);
        }

        return $product + ['fixture' => $prefix];
    }

    private function batch(array $product, string $slot, string $kind, int $stock, string $day, array $schedule = []): array
    {
        $key = $product['fixture'] . substr(hash('sha256', $slot), 0, 16);
        $existing = $this->db->table('product_batches')->where(['product_id' => $product['id'], 'creation_key' => $key])
            ->get()->getRowArray();
        if ($existing !== null) {
            return $existing;
        }
        $row = [
            'product_id' => $product['id'], 'batch_type' => $kind, 'sale_date' => $day, 'remaining_stock' => $stock,
            'is_open' => true, 'pickup_available' => true, 'delivery_available' => true, 'creation_key' => $key,
        ] + $schedule + ['handoff_starts_at' => null, 'handoff_ends_at' => null, 'order_cutoff_at' => null];
        $id = $this->insert('product_batches', $row);

        return $this->db->table('product_batches')->where('id', $id)->get()->getRowArray();
    }

    private function preOrder(array $product, DateTimeImmutable $day): ?array
    {
        $nextDay = $day->modify('+1 day');
        $existing = $this->db->table('product_batches')->where('product_id', $product['id'])
            ->where('batch_type', 'PRE_ORDER')->where('is_open', true)
            ->like('creation_key', $product['fixture'], 'after')
            ->where('handoff_starts_at >=', $this->stamp($day))->where('handoff_starts_at <', $this->stamp($nextDay))
            ->where('order_cutoff_at >', $this->stamp($this->now))->get(1)->getRowArray();
        if ($existing !== null) {
            return $existing;
        }

        if ($day > $this->now) {
            [$cutoff, $start, $end] = [$day->setTime(10, 0), $day->setTime(11, 0), $day->setTime(12, 0)];
        } else {
            $seconds = $nextDay->getTimestamp() - $this->now->getTimestamp() - 1;
            if ($seconds < 4) {
                return null;
            }
            $cutoff = $this->now->modify('+' . min(1800, intdiv($seconds, 3)) . ' seconds');
            $start = $this->now->modify('+' . min(3600, intdiv(2 * $seconds, 3)) . ' seconds');
            $end = min($start->modify('+1 hour'), $nextDay->modify('-1 second'));
        }

        return $this->batch($product, 'pre:' . $this->stamp($start), 'PRE_ORDER', 10, $this->now->format('Y-m-d'), [
            'handoff_starts_at' => $this->stamp($start),
            'handoff_ends_at' => $this->stamp($end),
            'order_cutoff_at' => $this->stamp($cutoff),
        ]);
    }

    private function order(
        array $buyer, array $seller, array $product, array $batch, string $code, string $key, string $status,
        string $method, int $quantity,
    ): void {
        if ($this->db->table('orders')->where(['buyer_id' => $buyer['id'], 'checkout_idempotency_key' => $key])
            ->get()->getRowArray() !== null) {
            return;
        }
        // Cancelled history has returned its units; the sold-out fixture has already consumed its completed units.
        if ($status !== 'CANCELLED' && $key !== self::MARKER) {
            $updated = $this->db->query('UPDATE product_batches SET remaining_stock = remaining_stock - ?
                WHERE id = ? AND remaining_stock >= ?', [$quantity, $batch['id'], $quantity]);
            if ($updated === false || $this->db->affectedRows() !== 1) {
                throw new RuntimeException('Stok demo tidak mencukupi untuk riwayat pesanan.');
            }
        }
        $config = config(Checkout::class);
        $fee = $method === 'DELIVERY' ? $config->deliveryFee : 0;
        $deadline = $this->now->modify('+' . $config->sellerResponseMinutes . ' minutes');
        if ($batch['order_cutoff_at'] !== null) {
            $deadline = min($deadline, new DateTimeImmutable($batch['order_cutoff_at']));
        }
        $id = $this->insert('orders', [
            'order_code' => $code, 'buyer_id' => $buyer['id'], 'shop_id' => $product['shop_id'],
            'checkout_idempotency_key' => $key, 'order_type' => $batch['batch_type'] === 'PRE_ORDER' ? 'PRE_ORDER' : 'READY',
            'delivery_method' => $method, 'pickup_address' => $method === 'PICKUP' ? CartRules::address($seller) : null,
            'delivery_address' => $method === 'DELIVERY' ? CartRules::address($buyer) : null,
            'handoff_starts_at' => $batch['handoff_starts_at'], 'handoff_ends_at' => $batch['handoff_ends_at'],
            'seller_response_due_at' => $this->stamp($deadline), 'created_at' => $this->stamp($this->now),
            'cancellation_reason' => $status === 'CANCELLED' ? 'BUYER_CANCELLED' : null,
            'delivery_fee' => $fee, 'total_amount' => (int) $product['price'] * $quantity + $fee, 'status' => $status,
        ]);
        $this->insert('order_items', [
            'order_id' => $id, 'shop_id' => $product['shop_id'], 'product_id' => $product['id'], 'product_batch_id' => $batch['id'],
            'product_name' => $product['name'], 'quantity' => $quantity, 'unit_price' => $product['price'],
        ]);
    }

    private function insert(string $table, array $row): string
    {
        if (! $this->db->table($table)->insert($row)) {
            throw new RuntimeException('Gagal menambahkan data demo.');
        }

        return (string) $this->db->insertID();
    }

    private function stamp(DateTimeImmutable $date): string
    {
        return $date->format('Y-m-d H:i:s.uP');
    }
}
