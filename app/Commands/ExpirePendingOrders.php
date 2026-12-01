<?php

namespace App\Commands;

use App\Models\OrderModel;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;
use Throwable;

class ExpirePendingOrders extends BaseCommand
{
    protected $group = 'Pesanan';
    protected $name = 'orders:expire';
    protected $description = 'Kedaluwarsakan pesanan yang mencapai tenggat dan kembalikan stok batch asal.';

    public function run(array $params): int
    {
        $model = new OrderModel();
        $after = $expired = $failed = 0;
        while ($ids = $model->dueIds($after, 100)) {
            foreach ($ids as $id) {
                $after = (int) $id;
                try {
                    if ($model->transition($after, 'expire') !== null) {
                        $expired++;
                    }
                } catch (Throwable $error) {
                    $failed++;
                    CLI::error("Pesanan #$id belum diproses.");
                    log_message('error', 'Gagal memproses kedaluwarsa pesanan #{id}: {error}',
                        ['id' => $id, 'error' => $error->getMessage()]);
                }
            }
        }
        CLI::write("Pesanan dikedaluwarsakan: $expired. Gagal: $failed.");

        return $failed === 0 ? EXIT_SUCCESS : EXIT_ERROR;
    }
}
