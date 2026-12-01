<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;
use RuntimeException;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        if ($this->db->query(<<<'SQL'
            INSERT INTO categories (name, slug) VALUES
                ('Lauk Matang', 'lauk-matang'),
                ('Cemilan & Kue', 'cemilan-kue'),
                ('Minuman', 'minuman'),
                ('Frozen Food', 'frozen-food'),
                ('Jasa', 'jasa')
            ON CONFLICT (slug) DO NOTHING
            SQL) === false) {
            throw new RuntimeException('Gagal mengisi kategori awal.');
        }
    }
}
