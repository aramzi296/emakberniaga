<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddAdminManagement extends Migration
{
    public function up(): void
    {
        $this->db->query(<<<'SQL'
            ALTER TABLE users ADD COLUMN is_active boolean NOT NULL DEFAULT true;
            ALTER TABLE shops ADD COLUMN is_suspended boolean NOT NULL DEFAULT false;
            ALTER TABLE products ADD COLUMN is_archived boolean NOT NULL DEFAULT false;
            ALTER TABLE categories ADD COLUMN is_archived boolean NOT NULL DEFAULT false;
            CREATE TABLE admin_activity (
                id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
                admin_id bigint NOT NULL REFERENCES users(id),
                entity varchar(30) NOT NULL,
                entity_id bigint NOT NULL,
                action varchar(40) NOT NULL,
                reason varchar(500) NOT NULL CHECK (btrim(reason) <> ''),
                before_data jsonb,
                after_data jsonb,
                created_at timestamptz NOT NULL DEFAULT CURRENT_TIMESTAMP
            );
            CREATE INDEX admin_activity_entity_idx ON admin_activity(entity, entity_id, id DESC);
            CREATE TABLE app_settings (
                id integer PRIMARY KEY CHECK (id = 1),
                delivery_fee bigint NOT NULL CHECK (delivery_fee BETWEEN 0 AND 100000000),
                seller_response_minutes integer NOT NULL CHECK (seller_response_minutes BETWEEN 1 AND 1440),
                updated_at timestamptz
            );
            SQL);
    }

    public function down(): void
    {
        $this->db->query('DROP TABLE admin_activity, app_settings;
            ALTER TABLE categories DROP COLUMN is_archived;
            ALTER TABLE products DROP COLUMN is_archived;
            ALTER TABLE shops DROP COLUMN is_suspended;
            ALTER TABLE users DROP COLUMN is_active');
    }
}
