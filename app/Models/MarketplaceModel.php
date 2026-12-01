<?php

namespace App\Models;

use App\Libraries\BatchSchedule;
use CodeIgniter\Database\BaseConnection;
use DateTimeImmutable;
use RuntimeException;
use Throwable;

final class MarketplaceModel
{
    private BaseConnection $db;

    public function __construct()
    {
        $this->db = db_connect();
    }

    public function closePastDailyBatches(): int
    {
        $this->write("UPDATE product_batches SET is_open = false, updated_at = statement_timestamp()
            WHERE is_open AND batch_type = 'DAILY_READY'
                AND sale_date < (statement_timestamp() AT TIME ZONE 'Asia/Jakarta')::date", []);

        return $this->db->affectedRows();
    }

    public function categories(): array
    {
        return $this->db->table('categories')->where('is_archived', false)->orderBy('name')->get()->getResultArray();
    }

    public function housingOptions(): array
    {
        return $this->db->table('shops s')->select('u.housing_complex')->distinct()
            ->join('users u', 'u.id = s.user_id')->where('s.is_open', true)
            ->where('s.is_suspended', false)->where('u.is_active', true)
            ->orderBy('u.housing_complex')->get()->getResultArray();
    }

    public function offers(DateTimeImmutable $now, string $category, string $housing): array
    {
        $window = BatchSchedule::WINDOW_SQL;

        return $this->db->query("
            SELECT b.*, p.name, p.description, p.price, p.image_url, s.shop_name, u.housing_complex
            FROM product_batches b
            JOIN products p ON p.id = b.product_id
            JOIN shops s ON s.id = p.shop_id
            JOIN users u ON u.id = s.user_id
            JOIN categories c ON c.id = p.category_id
            WHERE s.is_open AND NOT s.is_suspended AND u.is_active
                AND NOT p.is_archived AND NOT c.is_archived AND b.is_open AND $window
                AND (:category: = '' OR c.slug = :category:)
                AND (:housing: = '' OR u.housing_complex = :housing:)
            ORDER BY b.remaining_stock = 0, b.handoff_starts_at NULLS LAST, p.name, b.id DESC
            ", BatchSchedule::bindings($now) + compact('category', 'housing'))->getResultArray();
    }

    public function shop(string|int $userId): ?array
    {
        return $this->db->table('shops')->where('user_id', $userId)->get()->getRowArray();
    }

    public function createShop(string|int $userId, array $data): bool
    {
        $this->write('INSERT INTO shops (user_id, shop_name, description)
            SELECT id, :shop_name:, :description: FROM users WHERE id = :user: AND is_verified
            ON CONFLICT (user_id) DO NOTHING', $data + ['user' => $userId]);

        return $this->db->affectedRows() === 1;
    }

    public function updateShop(string|int $userId, array $data): void
    {
        if (! $this->db->table('shops')->where('user_id', $userId)->update($data + ['updated_at' => date(DATE_ATOM)])) {
            throw new RuntimeException('Gagal menyimpan lapak.');
        }
    }

    public function products(string|int $shopId): array
    {
        return $this->db->table('products p')->select('p.*, c.name AS category_name')
            ->join('categories c', 'c.id = p.category_id')->where('p.shop_id', $shopId)
            ->orderBy('p.name')->orderBy('p.id')->get()->getResultArray();
    }

    public function product(string|int $shopId, string|int $id): ?array
    {
        return $this->db->table('products')->where(['shop_id' => $shopId, 'id' => $id])->get()->getRowArray();
    }

    public function saveProduct(string|int $shopId, ?int $id, array $data): ?string
    {
        if ($id === null) {
            if (! $this->db->table('products')->insert($data + ['shop_id' => $shopId])) {
                throw new RuntimeException('Gagal menambahkan produk.');
            }

            return null;
        }

        $scope = ['shop_id' => $shopId, 'id' => $id];
        if (! $this->db->transBegin()) {
            throw new RuntimeException('Gagal memulai perubahan produk.');
        }
        try {
            $previous = $this->db->query('SELECT image_url FROM products WHERE shop_id = ? AND id = ? FOR UPDATE',
                [$shopId, $id])->getRowArray();
            if ($previous === null || ! $this->db->table('products')->where($scope)
                ->update($data + ['updated_at' => date(DATE_ATOM)]) || ! $this->db->transStatus()) {
                throw new RuntimeException('Gagal menyimpan produk.');
            }
            if (! $this->db->transCommit()) {
                throw new RuntimeException('Gagal menyimpan produk.');
            }
        } catch (Throwable $error) {
            $this->db->transRollback();
            throw $error;
        }

        return $previous['image_url'];
    }

    public function batches(string|int $shopId, DateTimeImmutable $now): array
    {
        $window = BatchSchedule::WINDOW_SQL;

        return $this->db->query("
            SELECT b.*, $window AS in_window
            FROM product_batches b JOIN products p ON p.id = b.product_id
            WHERE p.shop_id = :shop:
            ORDER BY b.sale_date DESC, b.id DESC
            ", BatchSchedule::bindings($now) + ['shop' => $shopId])->getResultArray();
    }

    public function hasBatchKey(string|int $shopId, int $productId, string $key): bool
    {
        return $this->db->table('product_batches b')->select('b.id')
            ->join('products p', 'p.id = b.product_id')
            ->where(['p.shop_id' => $shopId, 'b.product_id' => $productId, 'b.creation_key' => $key])
            ->get()->getRowArray() !== null;
    }

    public function createBatch(string|int $shopId, int $productId, array $data): bool
    {
        $this->write('INSERT INTO product_batches
            (product_id, batch_type, sale_date, remaining_stock, is_open, pickup_available, delivery_available,
             handoff_starts_at, handoff_ends_at, order_cutoff_at, creation_key)
            SELECT p.id, :batch_type:, :sale_date:, :remaining_stock:, true, :pickup_available:, :delivery_available:,
                   :handoff_starts_at:, :handoff_ends_at:, :order_cutoff_at:, :creation_key:
            FROM products p WHERE p.id = :product: AND p.shop_id = :shop:
            ON CONFLICT (product_id, creation_key) DO NOTHING', $data + ['shop' => $shopId, 'product' => $productId]);

        return $this->db->affectedRows() === 1;
    }

    public function batch(string|int $shopId, int $id): ?array
    {
        return $this->db->table('product_batches b')->select('b.id')->join('products p', 'p.id = b.product_id')
            ->where(['p.shop_id' => $shopId, 'b.id' => $id])->get()->getRowArray();
    }

    public function setBatchOpen(string|int $shopId, int $id, bool $open, DateTimeImmutable $now): bool
    {
        $window = BatchSchedule::WINDOW_SQL;
        $this->write("UPDATE product_batches b SET is_open = :open:, updated_at = :asOf:
            FROM products p WHERE p.id = b.product_id AND p.shop_id = :shop: AND b.id = :batch:
                AND (NOT :open: OR $window)",
            BatchSchedule::bindings($now) + ['shop' => $shopId, 'batch' => $id, 'open' => $open]);

        return $this->db->affectedRows() === 1;
    }

    private function write(string $sql, array $binds): void
    {
        if ($this->db->query($sql, $binds) === false) {
            throw new RuntimeException('Perubahan lapak belum tersimpan.');
        }
    }
}
