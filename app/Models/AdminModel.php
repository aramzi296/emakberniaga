<?php

namespace App\Models;

use App\Libraries\BatchSchedule;
use App\Libraries\MarketplaceSettings;
use CodeIgniter\Database\BaseConnection;
use DomainException;
use RuntimeException;
use Throwable;

final class AdminModel
{
    public const SECTIONS = [
        'warga' => ['users', 'Warga & akun'],
        'lapak' => ['shops', 'Lapak'],
        'produk' => ['products', 'Produk'],
        'batch' => ['product_batches', 'Batch & stok'],
        'pesanan' => ['orders', 'Pesanan'],
        'kategori' => ['categories', 'Kategori'],
        'pengaturan' => ['app_settings', 'Pengaturan'],
        'aktivitas' => ['admin_activity', 'Aktivitas admin'],
    ];

    private BaseConnection $db;

    public function __construct()
    {
        $this->db = db_connect();
    }

    public static function fields(string $section): array
    {
        // label, input type, maximum length/value; all writes use this allowlist.
        return match ($section) {
            'warga' => [
                'name' => ['Nama', 'text', 100], 'housing_complex' => ['Perumahan', 'text', 100],
                'block_address' => ['Alamat blok/rumah', 'text', 100], 'rt_rw' => ['RT/RW', 'optional', 20],
                'is_verified' => ['Warga terverifikasi', 'bool', 1],
                'is_active' => ['Akun aktif', 'bool', 1], 'role' => ['Peran', 'role', 10],
            ],
            'lapak' => ['shop_name' => ['Nama lapak', 'text', 100],
                'description' => ['Deskripsi', 'textarea', 1000], 'is_open' => ['Lapak buka', 'bool', 1],
                'is_suspended' => ['Lapak ditangguhkan', 'bool', 1]],
            'produk' => ['name' => ['Nama produk', 'text', 120],
                'description' => ['Deskripsi', 'textarea', 1000], 'price' => ['Harga (Rp)', 'number', 100000000],
                'category_id' => ['Kategori', 'category', PHP_INT_MAX],
                'is_archived' => ['Produk diarsipkan', 'bool', 1]],
            'batch' => ['stock_delta' => ['Penyesuaian stok (+ tambah / − kurangi)', 'delta', 2147483647],
                'sale_date' => ['Tanggal jual (WIB)', 'date', 10],
                'handoff_starts_at' => ['Mulai serah terima (WIB)', 'datetime', 30],
                'handoff_ends_at' => ['Akhir serah terima (WIB)', 'datetime', 30],
                'order_cutoff_at' => ['Batas pemesanan pre-order (WIB)', 'datetime', 30],
                'is_open' => ['Batch buka', 'bool', 1]],
            'kategori' => ['name' => ['Nama kategori', 'text', 50], 'slug' => ['Slug', 'slug', 50],
                'is_archived' => ['Kategori diarsipkan', 'bool', 1]],
            'pengaturan' => ['delivery_fee' => ['Ongkos antar (Rp)', 'number', 100000000],
                'seller_response_minutes' => ['Tenggat respons penjual (menit)', 'minutes', 1440]],
            default => [],
        };
    }

    public function validate(string $section, array $input): array
    {
        $data = [];
        foreach (self::fields($section) as $key => [$label, $type, $max]) {
            $value = $input[$key] ?? ($type === 'bool' ? '0' : '');
            if (! is_string($value) || ! mb_check_encoding($value, 'UTF-8')) {
                throw new DomainException("$label tidak valid.", 422);
            }
            $value = trim($value);
            if ($type === 'bool') {
                if (! in_array($value, ['0', '1'], true)) {
                    throw new DomainException("$label tidak valid.", 422);
                }
                $data[$key] = $value === '1';
            } elseif (in_array($type, ['number', 'minutes', 'category', 'delta'], true)) {
                $min = match ($type) { 'delta' => -2147483647, 'minutes', 'category' => 1, default => 0 };
                $number = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => $min, 'max_range' => $max]]);
                if ($number === false) {
                    throw new DomainException("$label harus bilangan bulat antara $min dan $max.", 422);
                }
                $data[$key] = $number;
            } elseif ($type === 'datetime' || $type === 'date') {
                $date = BatchSchedule::parse($value . ($type === 'date' ? 'T00:00' : ''));
                if ($date === null && ! ($type === 'datetime' && $value === '')) {
                    throw new DomainException("$label tidak valid.", 422);
                }
                $data[$key] = $type === 'date' ? $value : $date?->format(DATE_ATOM);
            } else {
                if (mb_strlen($value) > $max || preg_match('/[\x00-\x08\x0b\x0c\x0e-\x1f\x7f]/', $value)
                    || ($value === '' && ! in_array($type, ['optional', 'textarea'], true))
                    || ($type === 'role' && ! in_array($value, ['USER', 'ADMIN'], true))
                    || ($type === 'slug' && ! preg_match('/\A[a-z0-9]+(-[a-z0-9]+)*\z/', $value))) {
                    throw new DomainException("$label tidak valid atau melebihi $max karakter.", 422);
                }
                $data[$key] = $value === '' ? null : $value;
            }
        }

        return $data;
    }

    public function record(string $section, int $id, bool $lock = false): ?array
    {
        $table = self::SECTIONS[$section][0];
        $row = $this->db->query("SELECT * FROM $table WHERE id = ?" . ($lock ? ' FOR UPDATE' : ''), [$id])->getRowArray();
        if ($row !== null) {
            unset($row['password_hash']);
        }

        return $row;
    }

    public static function version(array $row): string
    {
        unset($row['password_hash']);
        ksort($row);

        return hash('sha256', json_encode($row, JSON_THROW_ON_ERROR));
    }

    public function listing(string $section, string $search, string $status, int $page): array
    {
        $query = $this->db->table(self::SECTIONS[$section][0] . ' t');
        $query->select('t.*');
        $columns = match ($section) {
            'warga' => ['t.name', 't.whatsapp_number', 't.housing_complex'],
            'lapak' => ['t.shop_name', 'u.name'],
            'produk' => ['t.name', 's.shop_name'],
            'batch' => ['p.name', 's.shop_name'],
            'pesanan' => ['t.order_code', 'u.name', 's.shop_name'],
            'kategori' => ['t.name', 't.slug'],
            'aktivitas' => ['t.reason', 't.entity', 'u.name'],
            default => [],
        };
        if (in_array($section, ['lapak', 'pesanan', 'aktivitas'], true)) {
            $foreign = match ($section) { 'lapak' => 'user_id', 'pesanan' => 'buyer_id', default => 'admin_id' };
            $query->join('users u', 'u.id = t.' . $foreign)->select('u.name AS person_name');
        }
        if (in_array($section, ['produk', 'pesanan'], true)) {
            $query->join('shops s', 's.id = t.shop_id')->select('s.shop_name');
        }
        if ($section === 'batch') {
            $query->join('products p', 'p.id = t.product_id')->join('shops s', 's.id = p.shop_id')
                ->select('p.name AS product_name, s.shop_name');
        }
        if ($search !== '' && $columns !== []) {
            $query->groupStart();
            foreach ($columns as $column) {
                $query->orLike($column, $search, 'both', null, true);
            }
            $query->groupEnd();
        }
        if ($section === 'pesanan' && isset(\App\Libraries\OrderWorkflow::STATUS[$status])) {
            $query->where('t.status', $status);
        } elseif ($section === 'warga' && $status === 'belum-verifikasi') {
            $query->where('t.is_verified', false);
        } elseif ($section === 'warga' && $status === 'nonaktif') {
            $query->where('t.is_active', false);
        } elseif ($section === 'lapak' && $status === 'ditangguhkan') {
            $query->where('t.is_suspended', true);
        } elseif (in_array($section, ['produk', 'kategori'], true) && $status === 'arsip') {
            $query->where('t.is_archived', true);
        }
        $total = (clone $query)->countAllResults();
        $rows = $query->orderBy('t.id', 'DESC')->get(25, ($page - 1) * 25)->getResultArray();
        foreach ($rows as &$row) {
            unset($row['password_hash']);
        }

        return compact('rows', 'total');
    }

    public function dashboard(): array
    {
        return $this->db->query("SELECT
            (SELECT count(*) FROM users WHERE NOT is_verified AND is_active) AS unverified,
            (SELECT count(*) FROM shops s JOIN users u ON u.id = s.user_id
                WHERE s.is_open AND NOT s.is_suspended AND u.is_active) AS open_shops,
            (SELECT count(*) FROM orders WHERE (created_at AT TIME ZONE 'Asia/Jakarta')::date =
                (CURRENT_TIMESTAMP AT TIME ZONE 'Asia/Jakarta')::date) AS orders_today,
            (SELECT coalesce(sum(total_amount), 0) FROM orders WHERE status = 'COMPLETED'
                AND (created_at AT TIME ZONE 'Asia/Jakarta')::date =
                (CURRENT_TIMESTAMP AT TIME ZONE 'Asia/Jakarta')::date) AS completed_value,
            (SELECT count(*) FROM orders o WHERE status = 'PENDING' AND LEAST(seller_response_due_at,
                (SELECT min(b.order_cutoff_at) FROM order_items i JOIN product_batches b ON b.id = i.product_batch_id
                 WHERE i.order_id = o.id AND o.order_type = 'PRE_ORDER')) <= CURRENT_TIMESTAMP) AS overdue
            ")->getRowArray();
    }

    public function settings(): array
    {
        $config = MarketplaceSettings::checkout();

        return $this->record('pengaturan', 1) ?? ['id' => 1, 'delivery_fee' => (string) $config->deliveryFee,
            'seller_response_minutes' => (string) $config->sellerResponseMinutes, 'updated_at' => null];
    }

    public function save(string $section, int $id, array $input, int $actor): int
    {
        $reason = $input['reason'] ?? null;
        if (! is_string($reason) || ! mb_check_encoding($reason, 'UTF-8') || trim($reason) === ''
            || mb_strlen($reason) > 500 || preg_match('/\p{Cc}/u', $reason)) {
            throw new DomainException('Isi alasan perubahan, maksimal 500 karakter.', 422);
        }
        $data = $this->validate($section, $input);
        if (! $this->db->transBegin()) {
            throw new RuntimeException('Gagal memulai perubahan admin.');
        }
        try {
            // Serialize admin writes, including concurrent removal of the last active administrator.
            $this->db->query("SELECT pg_advisory_xact_lock(hashtextextended('dapur-admin-writes', 0))");
            $admin = $this->db->query("SELECT id FROM users WHERE id = ? AND role = 'ADMIN' AND is_active FOR SHARE", [$actor])->getRowArray();
            if ($admin === null) {
                throw new DomainException('Akses admin sudah tidak tersedia.', 403);
            }
            $before = $id === 0 ? null : $this->record($section, $id, true);
            if ($section === 'pengaturan' && $before === null) {
                $before = $this->settings();
            }
            if ($id !== 0 && $before === null) {
                throw new DomainException('Data tidak ditemukan.', 404);
            }
            if ($before !== null && (! is_string($input['version'] ?? null)
                || ! hash_equals(self::version($before), $input['version']))) {
                throw new DomainException('Data sudah berubah. Muat ulang halaman sebelum menyimpan kembali.', 409);
            }
            $table = self::SECTIONS[$section][0];
            if ($section === 'warga' && $before['role'] === 'ADMIN' && $before['is_active'] === 't'
                && ($data['role'] !== 'ADMIN' || ! $data['is_active'])
                && $this->db->table('users')->where('role', 'ADMIN')->where('is_active', true)->countAllResults() <= 1) {
                throw new DomainException('Admin aktif terakhir tidak dapat dinonaktifkan atau diturunkan perannya.', 422);
            }
            if ($section === 'produk') {
                if (isset($input['image_url']) && is_string($input['image_url'])
                    && preg_match('#\Auploads/products/[a-z0-9_.-]+\.webp\z#i', $input['image_url'])) {
                    $data['image_url'] = $input['image_url'];
                }
                $category = $this->record('kategori', $data['category_id'], true);
                if ($category === null || ($category['is_archived'] === 't' && $data['category_id'] !== (int) $before['category_id'])) {
                    throw new DomainException('Pilih kategori aktif yang tersedia.', 422);
                }
            }
            if ($section === 'kategori') {
                $duplicate = $this->db->table('categories')->where('slug', $data['slug'])->where('id !=', $id)->countAllResults();
                if ($duplicate > 0) {
                    throw new DomainException('Slug kategori sudah digunakan.', 422);
                }
            }
            if ($section === 'batch') {
                $stock = (int) $before['remaining_stock'] + $data['stock_delta'];
                if ($stock < 0 || $stock > 2147483647) {
                    throw new DomainException('Hasil penyesuaian stok harus antara 0 dan 2.147.483.647.', 422);
                }
                $start = $data['handoff_starts_at'] === null ? null : new \DateTimeImmutable($data['handoff_starts_at']);
                $end = $data['handoff_ends_at'] === null ? null : new \DateTimeImmutable($data['handoff_ends_at']);
                $cutoff = $data['order_cutoff_at'] === null ? null : new \DateTimeImmutable($data['order_cutoff_at']);
                if ($end !== null && ($start === null || $end <= $start)) {
                    throw new DomainException('Jam akhir serah terima harus setelah jam mulai.', 422);
                }
                if ($before['batch_type'] === 'PRE_ORDER') {
                    if ($start === null || $end === null || $cutoff === null || $cutoff > $start
                        || $start->format('Y-m-d') !== $end->format('Y-m-d')
                        || $cutoff->format('Y-m-d') < $data['sale_date']) {
                        throw new DomainException('Lengkapi jadwal pre-order: serah terima pada tanggal yang sama dan batas pesan paling lambat saat mulai.', 422);
                    }
                } elseif ($cutoff !== null) {
                    throw new DomainException('Batas pemesanan hanya berlaku untuk pre-order.', 422);
                }
                unset($data['stock_delta']);
                $data['remaining_stock'] = $stock;
            }
            if ($section === 'pesanan') {
                (new OrderModel())->applyAdmin($before, $input['action'] ?? '');
            } elseif ($section === 'pengaturan') {
                $this->db->query('INSERT INTO app_settings (id, delivery_fee, seller_response_minutes, updated_at)
                    VALUES (1, ?, ?, clock_timestamp()) ON CONFLICT (id) DO UPDATE SET
                    delivery_fee = EXCLUDED.delivery_fee, seller_response_minutes = EXCLUDED.seller_response_minutes,
                    updated_at = EXCLUDED.updated_at', [$data['delivery_fee'], $data['seller_response_minutes']]);
            } elseif ($id === 0 && $section === 'kategori') {
                if (! $this->db->table($table)->insert($data)) {
                    throw new RuntimeException('Kategori belum tersimpan.');
                }
                $id = (int) $this->db->insertID();
            } else {
                if ($data === [] || $id === 0 || $section === 'aktivitas') {
                    throw new DomainException('Tindakan tidak tersedia.', 422);
                }
                if ($section !== 'kategori') {
                    $data['updated_at'] = date(DATE_ATOM);
                }
                if (! $this->db->table($table)->where('id', $id)->update($data)) {
                    throw new RuntimeException('Perubahan belum tersimpan.');
                }
                if ($section === 'batch' && $data['is_open']) {
                    $window = BatchSchedule::WINDOW_SQL;
                    $valid = $this->db->query("SELECT b.id FROM product_batches b WHERE b.id = :id: AND $window",
                        BatchSchedule::bindings(BatchSchedule::now()) + ['id' => $id])->getRowArray();
                    if ($valid === null) {
                        throw new DomainException('Batch di luar masa jual tidak dapat dibuka. Periksa tanggal dan batas pemesanan.', 422);
                    }
                }
            }
            $after = $this->record($section, $id);
            if (! $this->db->table('admin_activity')->insert([
                'admin_id' => $actor, 'entity' => $section, 'entity_id' => $id,
                'action' => $section === 'pesanan' ? $input['action'] : ($before === null ? 'tambah' : 'ubah'),
                'reason' => trim($reason), 'before_data' => json_encode($before, JSON_THROW_ON_ERROR),
                'after_data' => json_encode($after, JSON_THROW_ON_ERROR),
            ]) || ! $this->db->transStatus() || ! $this->db->transCommit()) {
                throw new RuntimeException('Perubahan beserta catatan aktivitas belum tersimpan.');
            }

            return $id;
        } catch (Throwable $error) {
            $this->db->transRollback();
            $this->db->resetTransStatus();
            throw $error;
        }
    }
}
