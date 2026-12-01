<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;
use RuntimeException;

class AddCheckoutFingerprint extends Migration
{
    public function up(): void
    {
        if ($this->db->query("ALTER TABLE orders ADD COLUMN checkout_fingerprint varchar(64)
            CHECK (checkout_fingerprint ~ '^[0-9a-f]{64}$')") === false) {
            throw new RuntimeException('Gagal menambahkan sidik ringkasan checkout.');
        }
    }

    public function down(): void
    {
        if ($this->db->query('ALTER TABLE orders DROP COLUMN checkout_fingerprint') === false) {
            throw new RuntimeException('Gagal menghapus sidik ringkasan checkout.');
        }
    }
}
