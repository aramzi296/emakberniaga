<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;
use RuntimeException;

class AddUserPasswordHash extends Migration
{
    public function up(): void
    {
        if ($this->db->query('ALTER TABLE users ADD COLUMN password_hash varchar(255)') === false) {
            throw new RuntimeException('Gagal menambahkan kolom kata sandi.');
        }
    }

    public function down(): void
    {
        if ($this->db->query('ALTER TABLE users DROP COLUMN password_hash') === false) {
            throw new RuntimeException('Gagal menghapus kolom kata sandi.');
        }
    }
}
