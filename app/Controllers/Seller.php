<?php

namespace App\Controllers;

use App\Libraries\BatchSchedule;
use App\Libraries\ProductImage;
use App\Models\MarketplaceModel;
use App\Models\UserModel;
use CodeIgniter\HTTP\ResponseInterface;
use InvalidArgumentException;
use Throwable;

class Seller extends BaseController
{
    private const BATCH_FORMS = [
        'jual-lagi' => ['DAILY_READY', 'Jual Lagi Hari Ini'],
        'lintas-hari' => ['MULTI_DAY', 'Tambah stok lintas hari'],
        'pre-order' => ['PRE_ORDER', 'Buka pre-order'],
    ];

    public function index(): ResponseInterface
    {
        $market = new MarketplaceModel();
        $shop = $market->shop(session()->get('user_id'));
        if ($shop !== null) {
            return $this->dashboard($market, $shop);
        }

        $user = model(UserModel::class)->signedInUser();
        if (($user['is_verified'] ?? null) !== 't') {
            return $this->page('account/area', [
                'title' => 'Lapak Saya',
                'message' => 'Akun perlu mendapat verifikasi warga dari admin sebelum dapat membuat lapak.',
            ], 403);
        }

        return $this->page('seller/onboarding', ['title' => 'Buat lapak', 'errors' => [], 'values' => []]);
    }

    public function shopLink(): ResponseInterface
    {
        return redirect()->to(site_url('penjual'));
    }

    public function createShop(): ResponseInterface
    {
        $market = new MarketplaceModel();
        $userId = session()->get('user_id');
        if ($market->shop($userId) !== null) {
            return redirect()->to(site_url('penjual'));
        }
        if ((model(UserModel::class)->signedInUser()['is_verified'] ?? null) !== 't') {
            return $this->index();
        }

        [$values, $errors] = $this->shopInput();
        if ($errors !== []) {
            return $this->page('seller/onboarding', ['title' => 'Buat lapak'] + compact('values', 'errors'), 422);
        }
        if (! $market->createShop($userId, $values)) {
            return $this->index();
        }

        return $this->saved('Lapak berhasil dibuat.');
    }

    public function updateShop(): ResponseInterface
    {
        $market = new MarketplaceModel();
        [$values, $errors] = $this->shopInput();
        if ($errors !== []) {
            $shop = $market->shop(session()->get('user_id'));

            return $shop === null ? $this->notFound() : $this->dashboard($market, $values + $shop, $errors);
        }
        $market->updateShop(session()->get('user_id'), $values);

        return $this->saved('Informasi lapak berhasil disimpan.');
    }

    public function shopStatus(): ResponseInterface
    {
        $open = $this->post('status') === 'buka';
        if (! in_array($this->post('status'), ['buka', 'tutup'], true)) {
            return $this->invalidStatus();
        }
        (new MarketplaceModel())->updateShop(session()->get('user_id'), ['is_open' => $open]);

        return $this->saved($open ? 'Lapak dibuka.' : 'Lapak ditutup.');
    }

    public function productForm(?string $id = null): ResponseInterface
    {
        $market = new MarketplaceModel();
        $shop = $market->shop(session()->get('user_id'));
        $product = $shop === null || $id === null ? null : $this->ownedProduct($market, $shop['id'], $id);
        if ($shop === null || ($id !== null && $product === null)) {
            return $this->notFound();
        }

        return $this->productPage($market, $product ?? []);
    }

    public function saveProduct(?string $id = null): ResponseInterface
    {
        $market = new MarketplaceModel();
        $shop = $market->shop(session()->get('user_id'));
        $product = $shop === null || $id === null ? null : $this->ownedProduct($market, $shop['id'], $id);
        if ($shop === null || ($id !== null && $product === null)) {
            return $this->notFound();
        }

        $errors = [];
        $name = $this->text('name', 'Nama produk', 120, $errors, true);
        $description = $this->text('description', 'Deskripsi', 1000, $errors);
        $category = $this->post('category_id');
        $categories = array_map(static fn (array $row): string => (string) $row['id'], $market->categories());
        if (! in_array($category, $categories, true)) {
            $errors[] = 'Pilih kategori yang tersedia.';
        }
        $price = $this->integer($this->post('price'), 0, PHP_INT_MAX);
        if ($price === null) {
            $errors[] = 'Masukkan harga dalam Rupiah bulat, minimal 0.';
        }
        $values = ['name' => $name, 'description' => $description, 'category_id' => $category, 'price' => $this->post('price')];
        $images = new ProductImage();
        $image = null;
        if ($errors === []) {
            try {
                $image = $images->save($this->request->getFile('photo'));
            } catch (InvalidArgumentException $error) {
                $errors[] = $error->getMessage();
            }
        }
        if ($errors !== []) {
            return $this->productPage($market, $values + ($product ?? []), $errors);
        }

        $values['price'] = $price;
        if ($image !== null) {
            $values['image_url'] = $image;
        }
        try {
            $previous = $market->saveProduct($shop['id'], $id === null ? null : (int) $id, $values);
        } catch (Throwable $error) {
            $images->remove($image);
            throw $error;
        }
        if ($image !== null) {
            $images->remove($previous);
        }

        return $this->saved($id === null ? 'Produk ditambahkan.' : 'Produk diperbarui.');
    }

    public function batchForm(string $id, string $kind): ResponseInterface
    {
        $market = new MarketplaceModel();
        $shop = $market->shop(session()->get('user_id'));
        $product = $shop === null ? null : $this->ownedProduct($market, $shop['id'], $id);
        if ($product === null) {
            return $this->notFound();
        }

        return $this->batchPage($product, $kind, [
            'creation_key' => bin2hex(random_bytes(16)),
            'pickup' => '1',
        ]);
    }

    public function createBatch(string $id, string $kind): ResponseInterface
    {
        $market = new MarketplaceModel();
        $shop = $market->shop(session()->get('user_id'));
        $product = $shop === null ? null : $this->ownedProduct($market, $shop['id'], $id);
        if ($product === null) {
            return $this->notFound();
        }

        $key = $this->post('creation_key');
        if (! preg_match('/\A[a-f0-9]{32}\z/', $key)) {
            return $this->page('account/area', [
                'title' => 'Formulir batch tidak valid',
                'message' => 'Buka kembali formulir batch dari halaman Lapak Saya.',
            ], 422);
        }
        if ($market->hasBatchKey($shop['id'], (int) $id, $key)) {
            return $this->saved('Batch ini sudah dibuat.');
        }

        $now = BatchSchedule::now();
        $today = $now->format('Y-m-d');
        $type = self::BATCH_FORMS[$kind][0];
        $values = ['creation_key' => $key];
        foreach (['stock', 'pickup', 'delivery', 'ready_time', 'handoff_date', 'start_time', 'end_time', 'cutoff'] as $field) {
            $values[$field] = $this->post($field);
        }
        $stock = $this->integer($values['stock'], 1, 2147483647);
        $pickup = $values['pickup'] === '1';
        $delivery = $values['delivery'] === '1';
        $errors = [];
        if ($stock === null) {
            $errors[] = 'Jumlah porsi harus berupa bilangan bulat antara 1 dan 2.147.483.647.';
        }
        if (! $pickup && ! $delivery) {
            $errors[] = 'Pilih minimal satu metode serah terima.';
        }

        $start = $end = $cutoff = null;
        if ($type === 'PRE_ORDER') {
            $date = $values['handoff_date'];
            $start = BatchSchedule::parse($date . 'T' . $values['start_time']);
            $end = BatchSchedule::parse($date . 'T' . $values['end_time']);
            $cutoff = BatchSchedule::parse($values['cutoff']);
            if (! in_array($date, [$today, $now->modify('+1 day')->format('Y-m-d')], true)
                || $start === null || $end === null || $end <= $start) {
                $errors[] = 'Pilih jadwal hari ini atau besok (WIB) dengan jam akhir setelah jam mulai.';
            }
            if ($cutoff === null || $cutoff <= $now || ($start !== null && $cutoff > $start)) {
                $errors[] = 'Batas pemesanan harus masih di depan dan paling lambat pada awal serah terima.';
            }
        } elseif ($values['ready_time'] !== '') {
            $start = BatchSchedule::parse($today . 'T' . $values['ready_time']);
            if ($start === null) {
                $errors[] = 'Jam siap harus berupa jam dalam WIB.';
            }
        }

        if ($errors !== []) {
            return $this->batchPage($product, $kind, $values, $errors);
        }
        $created = $market->createBatch($shop['id'], (int) $id, [
            'batch_type' => $type,
            'sale_date' => $today,
            'remaining_stock' => $stock,
            'pickup_available' => $pickup,
            'delivery_available' => $delivery,
            'handoff_starts_at' => $start?->format(DATE_ATOM),
            'handoff_ends_at' => $end?->format(DATE_ATOM),
            'order_cutoff_at' => $cutoff?->format(DATE_ATOM),
            'creation_key' => $key,
        ]);
        if (! $created && ! $market->hasBatchKey($shop['id'], (int) $id, $key)) {
            return $this->notFound();
        }

        return $this->saved($created ? 'Batch berhasil dibuat.' : 'Batch ini sudah dibuat.');
    }

    public function batchStatus(string $id): ResponseInterface
    {
        $market = new MarketplaceModel();
        $shop = $market->shop(session()->get('user_id'));
        $batchId = $this->integer($id, 1, PHP_INT_MAX);
        if ($shop === null || $batchId === null || $market->batch($shop['id'], $batchId) === null) {
            return $this->notFound();
        }
        $status = $this->post('status');
        if (! in_array($status, ['buka', 'tutup'], true)) {
            return $this->invalidStatus();
        }
        if (! $market->setBatchOpen($shop['id'], $batchId, $status === 'buka', BatchSchedule::now())) {
            return $this->saved('Batch hanya dapat dibuka kembali selama masih berlaku.');
        }

        return $this->saved($status === 'buka' ? 'Batch dibuka.' : 'Batch ditutup.');
    }

    private function ownedProduct(MarketplaceModel $market, string|int $shopId, string $id): ?array
    {
        $productId = $this->integer($id, 1, PHP_INT_MAX);

        return $productId === null ? null : $market->product($shopId, $productId);
    }

    private function dashboard(MarketplaceModel $market, array $shop, array $errors = []): ResponseInterface
    {
        $products = $market->products($shop['id']);
        $batches = [];
        foreach ($market->batches($shop['id'], BatchSchedule::now()) as $batch) {
            $batches[$batch['product_id']][] = $batch;
        }

        return $this->page('seller/dashboard', ['title' => 'Lapak Saya'] + compact('shop', 'products', 'batches', 'errors'),
            $errors === [] ? 200 : 422);
    }

    private function productPage(MarketplaceModel $market, array $values, array $errors = []): ResponseInterface
    {
        return $this->page('seller/product', [
            'title' => isset($values['id']) ? 'Edit produk' : 'Tambah produk',
            'categories' => $market->categories(),
        ] + compact('values', 'errors'), $errors === [] ? 200 : 422);
    }

    private function batchPage(array $product, string $kind, array $values, array $errors = []): ResponseInterface
    {
        $now = BatchSchedule::now();
        $title = self::BATCH_FORMS[$kind][1];

        return $this->page('seller/batch', compact('title', 'product', 'kind', 'values', 'errors', 'now'),
            $errors === [] ? 200 : 422);
    }

    private function shopInput(): array
    {
        $errors = [];
        $name = $this->text('shop_name', 'Nama lapak', 100, $errors, true);
        $description = $this->text('description', 'Deskripsi', 1000, $errors);

        return [['shop_name' => $name, 'description' => $description], $errors];
    }

    private function text(string $field, string $label, int $length, array &$errors, bool $required = false): ?string
    {
        $raw = $this->request->getPost($field) ?? '';
        $value = is_string($raw) ? preg_replace('/\A\s+|\s+\z/u', '', $raw) : null;
        if ($value === null || mb_strlen($value) > $length || preg_match('/[\x00-\x08\x0b\x0c\x0e-\x1f\x7f]/', $value)) {
            $errors[] = "$label harus berupa teks maksimal $length karakter.";

            return null;
        }
        if ($required && $value === '') {
            $errors[] = "$label wajib diisi.";
        }

        return $value === '' ? null : $value;
    }

    private function post(string $field): string
    {
        $value = $this->request->getPost($field);

        return is_string($value) && mb_check_encoding($value, 'UTF-8') ? $value : '';
    }

    private function integer(string $value, int $min, int $max): ?int
    {
        $number = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => $min, 'max_range' => $max]]);

        return $number === false ? null : $number;
    }

    private function invalidStatus(): ResponseInterface
    {
        return $this->page('account/area', ['title' => 'Status tidak valid', 'message' => 'Pilih buka atau tutup.'], 422);
    }

    private function notFound(): ResponseInterface
    {
        return $this->page('account/area', ['title' => 'Data tidak ditemukan',
            'message' => 'Produk atau batch ini tidak tersedia di lapak Anda.'], 404);
    }

    private function page(string $view, array $data, int $status = 200): ResponseInterface
    {
        return $this->response->noCache()->setStatusCode($status)->setBody(view($view, $data));
    }

    private function saved(string $message): ResponseInterface
    {
        return redirect()->to(site_url('penjual'))->with('notice', $message);
    }
}
