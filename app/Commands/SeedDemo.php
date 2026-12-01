<?php

namespace App\Commands;

use App\Database\Seeds\DemoSeeder;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;
use Config\Database;
use Throwable;

class SeedDemo extends BaseCommand
{
    protected $group = 'Demo';
    protected $name = 'demo:seed';
    protected $description = 'Siapkan data fiktif untuk demo lokal atau pengujian.';

    public function run(array $params): int
    {
        try {
            Database::seeder()->call(DemoSeeder::class);
        } catch (Throwable $error) {
            CLI::error($error->getMessage());

            return EXIT_ERROR;
        }

        return EXIT_SUCCESS;
    }
}
