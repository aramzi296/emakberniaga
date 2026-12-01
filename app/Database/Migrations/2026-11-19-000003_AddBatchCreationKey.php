<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;
use RuntimeException;

class AddBatchCreationKey extends Migration
{
    public function up(): void
    {
        if ($this->db->query('ALTER TABLE product_batches
            ADD COLUMN creation_key varchar(32),
            ADD CONSTRAINT product_batches_creation_key_unique UNIQUE (product_id, creation_key)') === false) {
            throw new RuntimeException('Gagal menambahkan kunci pembuatan batch.');
        }
    }

    public function down(): void
    {
        if ($this->db->query('ALTER TABLE product_batches DROP COLUMN creation_key') === false) {
            throw new RuntimeException('Gagal menghapus kunci pembuatan batch.');
        }
    }
}
