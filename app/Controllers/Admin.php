<?php

namespace App\Controllers;

use App\Libraries\BatchSchedule;
use App\Libraries\OrderWorkflow;
use App\Libraries\ProductImage;
use App\Models\AdminModel;
use CodeIgniter\HTTP\ResponseInterface;
use DomainException;
use InvalidArgumentException;
use Throwable;

class Admin extends BaseController
{
    public function index(): ResponseInterface
    {
        $model = new AdminModel();

        return $this->page('dashboard', ['title' => 'Ringkasan', 'section' => '', 'stats' => $model->dashboard(),
            'recent' => $model->listing('pesanan', '', '', 1)['rows']]);
    }

    public function listing(string $section): ResponseInterface
    {
        if (! isset(AdminModel::SECTIONS[$section])) {
            return $this->missing();
        }
        if ($section === 'pengaturan') {
            return $this->edit($section, '1');
        }
        $q = mb_substr($this->query('q'), 0, 100);
        $status = $this->query('status');
        $page = max(1, min(1000000, (int) $this->query('page')));
        $result = (new AdminModel())->listing($section, $q, $status, $page);

        return $this->page('listing', $result + compact('section', 'q', 'status', 'page')
            + ['title' => AdminModel::SECTIONS[$section][1]]);
    }

    public function edit(string $section, string $id = '0'): ResponseInterface
    {
        if (! isset(AdminModel::SECTIONS[$section]) || ! ctype_digit($id) || strlen($id) > 18
            || ($id === '0' && $section !== 'kategori') || ($section === 'pengaturan' && $id !== '1')) {
            return $this->missing();
        }
        $model = new AdminModel();
        $record = $id === '0' ? [] : ($section === 'pengaturan' ? $model->settings() : $model->record($section, (int) $id));
        if ($record === null) {
            return $this->missing();
        }

        return $this->editor($section, (int) $id, $record);
    }

    public function save(string $section, string $id): ResponseInterface
    {
        if (! isset(AdminModel::SECTIONS[$section]) || $section === 'aktivitas' || ! ctype_digit($id)
            || strlen($id) > 18 || ($id === '0' && $section !== 'kategori')
            || ($section === 'pengaturan' && $id !== '1')) {
            return $this->missing();
        }
        $model = new AdminModel();
        $input = $this->request->getPost();
        $image = null;
        $images = new ProductImage();
        try {
            if ($section === 'produk') {
                $image = $images->save($this->request->getFile('photo'));
            }
            if ($image !== null) {
                $input['image_url'] = $image;
            }
            $savedId = $model->save($section, (int) $id, $input, (int) session()->get('user_id'));
        } catch (DomainException|InvalidArgumentException $error) {
            $images->remove($image);
            $record = $id === '0' ? [] : ($section === 'pengaturan' ? $model->settings() : $model->record($section, (int) $id));
            if ($record === null) {
                return $this->missing();
            }
            // Fresh canonical values avoid repeating stale stock adjustments or order actions.
            return $this->editor($section, (int) $id, $record, $error->getMessage(),
                in_array($error->getCode(), [403, 404, 409, 422], true) ? $error->getCode() : 422);
        } catch (Throwable $error) {
            $images->remove($image);
            log_message('error', 'Admin save failed: {error}', ['error' => $error->getMessage()]);

            return redirect()->to(site_url('admin/' . $section))->with('notice', 'Perubahan belum tersimpan. Silakan coba lagi.');
        }

        return redirect()->to(site_url('admin/' . $section . '/' . $savedId))->with('notice', 'Perubahan dan catatan aktivitas berhasil disimpan.');
    }

    public function report(): ResponseInterface
    {
        [$from, $to] = $this->dates();
        $rows = $this->reportQuery($from, $to)->select('status, count(*) AS quantity, sum(total_amount) AS amount')
            ->groupBy('status')->orderBy('status')->get()->getResultArray();

        return $this->page('report', ['title' => 'Laporan transaksi', 'section' => 'laporan'] + compact('from', 'to', 'rows'));
    }

    public function export(): ResponseInterface
    {
        [$from, $to] = $this->dates();
        $rows = $this->reportQuery($from, $to)->select('order_code, created_at, status, payment_status, total_amount, delivery_fee')
            ->orderBy('id')->get()->getResultArray();
        $stream = fopen('php://temp', 'w+');
        fwrite($stream, "\xEF\xBB\xBF");
        fputcsv($stream, ['Kode pesanan', 'Dibuat (WIB)', 'Status', 'Pembayaran COD', 'Total (Rp)', 'Ongkos antar (Rp)']);
        foreach ($rows as $row) {
            $code = preg_match('/\A[=+@\-\t\r\n]/', $row['order_code']) ? "'" . $row['order_code'] : $row['order_code'];
            fputcsv($stream, [$code, BatchSchedule::display($row['created_at']),
                OrderWorkflow::STATUS[$row['status']], $row['payment_status'], $row['total_amount'], $row['delivery_fee']]);
        }
        rewind($stream);
        $csv = stream_get_contents($stream);
        fclose($stream);

        return $this->response->noCache()->setContentType('text/csv', 'UTF-8')
            ->setHeader('Content-Disposition', 'attachment; filename="pesanan-' . $from . '-' . $to . '.csv"')->setBody($csv);
    }

    private function dates(): array
    {
        $today = BatchSchedule::now()->format('Y-m-d');
        $from = $this->query('from') ?: BatchSchedule::now()->format('Y-m-01');
        $to = $this->query('to') ?: $today;
        if (BatchSchedule::parse($from . 'T00:00') === null || BatchSchedule::parse($to . 'T00:00') === null || $from > $to) {
            return [$today, $today];
        }

        return [$from, $to];
    }

    private function reportQuery(string $from, string $to): \CodeIgniter\Database\BaseBuilder
    {
        return db_connect()->table('orders')->where('created_at >=', $from . ' 00:00:00+07')
            ->where('created_at <', (new \DateTimeImmutable($to, new \DateTimeZone('Asia/Jakarta')))->modify('+1 day')->format('Y-m-d') . ' 00:00:00+07');
    }

    private function editor(string $section, int $id, array $record, ?string $error = null, int $status = 200): ResponseInterface
    {
        $db = db_connect();
        $items = $section === 'pesanan' ? $db->table('order_items')->where('order_id', $id)->orderBy('id')->get()->getResultArray() : [];
        $categories = $section === 'produk' ? $db->table('categories')->orderBy('name')->get()->getResultArray() : [];
        $history = $section !== 'aktivitas' ? $db->table('admin_activity a')->select('a.*, u.name AS admin_name')
            ->join('users u', 'u.id = a.admin_id')->where('entity', $section)->where('entity_id', $id)
            ->orderBy('a.id', 'DESC')->get(15)->getResultArray() : [];
        $actions = [];
        if ($section === 'pesanan') {
            $record['effective_due_at'] = $record['seller_response_due_at'];
            if ($record['order_type'] === 'PRE_ORDER') {
                $cutoff = $db->table('order_items i')->selectMin('b.order_cutoff_at', 'cutoff')
                    ->join('product_batches b', 'b.id = i.product_batch_id')->where('i.order_id', $id)->get()->getRowArray()['cutoff'];
                if ($cutoff !== null && new \DateTimeImmutable($cutoff) < new \DateTimeImmutable($record['effective_due_at'])) {
                    $record['effective_due_at'] = $cutoff;
                }
            }
            $actions = OrderWorkflow::actions($record, true, BatchSchedule::now());
            // Expired pending orders can still be closed by the existing workflow.
            if ($record['status'] === 'PENDING') {
                $actions['batal'] = ['label' => 'Batalkan pesanan'];
            }
            unset($record['effective_due_at']);
            if ($record['status'] === 'COMPLETED' && $record['payment_status'] === 'UNPAID') {
                $actions['bayar'] = ['label' => 'Konfirmasi COD dibayar'];
            }
        }

        return $this->page('edit', compact('section', 'id', 'record', 'error', 'items', 'categories', 'history', 'actions')
            + ['title' => ($id === 0 ? 'Tambah ' : 'Kelola ') . AdminModel::SECTIONS[$section][1],
                'fields' => AdminModel::fields($section)], $status);
    }

    private function query(string $key): string
    {
        $value = $this->request->getGet($key);

        return is_string($value) && mb_check_encoding($value, 'UTF-8') ? trim($value) : '';
    }

    private function page(string $view, array $data, int $status = 200): ResponseInterface
    {
        helper('marketplace');

        return $this->response->noCache()->setStatusCode($status)->setBody(view('admin/' . $view, $data));
    }

    private function missing(): ResponseInterface
    {
        return $this->response->noCache()->setStatusCode(404)->setBody(view('account/area',
            ['title' => 'Data tidak ditemukan', 'message' => 'Data admin yang diminta tidak tersedia.']));
    }
}
