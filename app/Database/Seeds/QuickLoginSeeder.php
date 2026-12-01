<?php

namespace App\Database\Seeds;

use App\Libraries\DemoIdentity;
use CodeIgniter\Database\Seeder;
use RuntimeException;

class QuickLoginSeeder extends Seeder
{
    public function run(): void
    {
        if (ENVIRONMENT !== 'development') {
            throw new RuntimeException('Akun isi cepat hanya tersedia di development.');
        }

        $hash = password_hash(DemoIdentity::QUICK_PASSWORD, PASSWORD_BCRYPT);
        $result = $this->db->query(
            "INSERT INTO users (whatsapp_number, name, housing_complex, block_address, role, password_hash)
             VALUES (?, 'Admin Demo', 'Perumahan Taman Tempayan Demo', 'Blok T-01', 'ADMIN', ?),
                    (?, 'User Demo', 'Perumahan Taman Tempayan Demo', 'Blok T-02', 'USER', ?)
             ON CONFLICT (whatsapp_number) DO NOTHING",
            [DemoIdentity::QUICK_ADMIN, $hash, DemoIdentity::QUICK_USER, $hash],
        );

        if ($result === false) {
            throw new RuntimeException('Akun isi cepat belum tersimpan.');
        }
    }
}
