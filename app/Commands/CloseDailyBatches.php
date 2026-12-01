<?php

namespace App\Commands;

use App\Models\MarketplaceModel;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;
use Throwable;

class CloseDailyBatches extends BaseCommand
{
    protected $group = 'Katalog';
    protected $name = 'batches:close-daily';
    protected $description = 'Tutup batch harian yang telah melewati tanggal jual WIB.';

    public function run(array $params): int
    {
        try {
            $closed = (new MarketplaceModel())->closePastDailyBatches();
        } catch (Throwable $error) {
            log_message('error', 'Gagal menutup batch harian: {error}', ['error' => $error->getMessage()]);
            CLI::error('Batch harian belum berhasil ditutup. Periksa log aplikasi.');

            return EXIT_ERROR;
        }
        CLI::write("Batch harian ditutup: $closed.");

        return EXIT_SUCCESS;
    }
}
