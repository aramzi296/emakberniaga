<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddPasswordRecovery extends Migration
{
    public function up(): void
    {
        $this->db->query(<<<'SQL'
            ALTER TABLE users ADD COLUMN auth_version integer NOT NULL DEFAULT 0;
            CREATE TABLE password_recoveries (
                id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
                user_id bigint NOT NULL REFERENCES users(id),
                status varchar(12) NOT NULL DEFAULT 'PENDING'
                    CHECK (status IN ('PENDING', 'ISSUED', 'COMPLETED', 'REJECTED')),
                token_hash varchar(64) UNIQUE,
                expires_at timestamptz,
                issued_by bigint REFERENCES users(id),
                created_at timestamptz NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at timestamptz,
                completed_at timestamptz
            );
            CREATE UNIQUE INDEX password_recoveries_active_user_idx ON password_recoveries(user_id)
                WHERE status IN ('PENDING', 'ISSUED');
            SQL);
    }

    public function down(): void
    {
        $this->db->query('DROP TABLE password_recoveries; ALTER TABLE users DROP COLUMN auth_version');
    }
}
