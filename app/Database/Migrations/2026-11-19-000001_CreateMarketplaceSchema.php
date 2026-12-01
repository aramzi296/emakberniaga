<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;
use RuntimeException;

class CreateMarketplaceSchema extends Migration
{
    public function up(): void
    {
        // PostgreSQL executes this group of DDL statements atomically.
        if ($this->db->query(<<<'SQL'
            CREATE TABLE users (
                id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
                whatsapp_number varchar(20) NOT NULL UNIQUE
                    CHECK (whatsapp_number ~ '^628[0-9]+$'),
                name varchar(100) NOT NULL CHECK (btrim(name) <> ''),
                housing_complex varchar(100) NOT NULL CHECK (btrim(housing_complex) <> ''),
                block_address varchar(100) NOT NULL CHECK (btrim(block_address) <> ''),
                rt_rw varchar(20),
                role varchar(10) NOT NULL DEFAULT 'USER' CHECK (role IN ('USER', 'ADMIN')),
                is_verified boolean NOT NULL DEFAULT false,
                created_at timestamptz NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at timestamptz
            );

            CREATE TABLE shops (
                id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
                user_id bigint NOT NULL UNIQUE REFERENCES users (id),
                shop_name varchar(100) NOT NULL CHECK (btrim(shop_name) <> ''),
                description text,
                is_open boolean NOT NULL DEFAULT false,
                created_at timestamptz NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at timestamptz
            );

            CREATE TABLE categories (
                id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
                name varchar(50) NOT NULL CHECK (btrim(name) <> ''),
                slug varchar(50) NOT NULL UNIQUE CHECK (slug ~ '^[a-z0-9]+(-[a-z0-9]+)*$')
            );

            CREATE TABLE products (
                id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
                shop_id bigint NOT NULL REFERENCES shops (id),
                category_id bigint NOT NULL REFERENCES categories (id),
                name varchar(120) NOT NULL CHECK (btrim(name) <> ''),
                description text,
                price bigint NOT NULL CHECK (price >= 0),
                image_url varchar(255),
                created_at timestamptz NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at timestamptz,
                UNIQUE (shop_id, id)
            );

            CREATE INDEX products_category_idx ON products (category_id);

            CREATE TABLE product_batches (
                id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
                product_id bigint NOT NULL REFERENCES products (id),
                batch_type varchar(12) NOT NULL
                    CHECK (batch_type IN ('DAILY_READY', 'MULTI_DAY', 'PRE_ORDER')),
                sale_date date NOT NULL,
                remaining_stock integer NOT NULL CHECK (remaining_stock >= 0),
                is_open boolean NOT NULL DEFAULT false,
                pickup_available boolean NOT NULL,
                delivery_available boolean NOT NULL,
                handoff_starts_at timestamptz,
                handoff_ends_at timestamptz,
                order_cutoff_at timestamptz,
                created_at timestamptz NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at timestamptz,
                UNIQUE (product_id, id),
                CONSTRAINT batches_handoff_method_check CHECK (pickup_available OR delivery_available),
                CONSTRAINT batches_handoff_window_check CHECK (
                    handoff_ends_at IS NULL
                    OR (handoff_starts_at IS NOT NULL AND handoff_ends_at > handoff_starts_at)
                ),
                CONSTRAINT batches_schedule_check CHECK (
                    (
                        batch_type = 'PRE_ORDER'
                        AND handoff_starts_at IS NOT NULL
                        AND handoff_ends_at IS NOT NULL
                        AND order_cutoff_at IS NOT NULL
                        AND order_cutoff_at <= handoff_starts_at
                        AND (order_cutoff_at AT TIME ZONE 'Asia/Jakarta')::date >= sale_date
                        AND (handoff_starts_at AT TIME ZONE 'Asia/Jakarta')::date =
                            (handoff_ends_at AT TIME ZONE 'Asia/Jakarta')::date
                    )
                    OR (batch_type IN ('DAILY_READY', 'MULTI_DAY') AND order_cutoff_at IS NULL)
                )
            );

            CREATE INDEX product_batches_open_catalog_idx
                ON product_batches (product_id, batch_type, sale_date)
                WHERE is_open;

            CREATE TABLE orders (
                id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
                order_code varchar(25) NOT NULL UNIQUE CHECK (btrim(order_code) <> ''),
                buyer_id bigint NOT NULL REFERENCES users (id),
                shop_id bigint NOT NULL REFERENCES shops (id),
                checkout_idempotency_key varchar(128) NOT NULL CHECK (btrim(checkout_idempotency_key) <> ''),
                order_type varchar(10) NOT NULL CHECK (order_type IN ('READY', 'PRE_ORDER')),
                delivery_method varchar(10) NOT NULL CHECK (delivery_method IN ('PICKUP', 'DELIVERY')),
                pickup_address text,
                delivery_address text,
                handoff_starts_at timestamptz,
                handoff_ends_at timestamptz,
                seller_response_due_at timestamptz NOT NULL,
                cancellation_reason text,
                delivery_fee bigint NOT NULL DEFAULT 0 CHECK (delivery_fee >= 0),
                total_amount bigint NOT NULL CHECK (total_amount >= delivery_fee),
                payment_method varchar(3) NOT NULL DEFAULT 'COD' CHECK (payment_method = 'COD'),
                payment_status varchar(10) NOT NULL DEFAULT 'UNPAID' CHECK (payment_status IN ('UNPAID', 'PAID')),
                notes text,
                status varchar(20) NOT NULL DEFAULT 'PENDING'
                    CHECK (status IN ('PENDING', 'SCHEDULED', 'PREPARING', 'READY_FOR_PICKUP',
                                      'DELIVERING', 'COMPLETED', 'CANCELLED')),
                created_at timestamptz NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at timestamptz,
                UNIQUE (buyer_id, checkout_idempotency_key),
                UNIQUE (shop_id, id),
                CONSTRAINT orders_address_check CHECK (
                    (delivery_method = 'PICKUP' AND pickup_address IS NOT NULL AND btrim(pickup_address) <> ''
                        AND delivery_address IS NULL AND delivery_fee = 0)
                    OR (delivery_method = 'DELIVERY' AND delivery_address IS NOT NULL
                        AND btrim(delivery_address) <> '' AND pickup_address IS NULL)
                ),
                CONSTRAINT orders_handoff_window_check CHECK (
                    handoff_ends_at IS NULL
                    OR (handoff_starts_at IS NOT NULL AND handoff_ends_at > handoff_starts_at)
                ),
                CONSTRAINT orders_pre_order_schedule_check CHECK (
                    order_type <> 'PRE_ORDER' OR (
                        handoff_starts_at IS NOT NULL AND handoff_ends_at IS NOT NULL
                        AND seller_response_due_at <= handoff_starts_at
                        AND (handoff_starts_at AT TIME ZONE 'Asia/Jakarta')::date
                            BETWEEN (created_at AT TIME ZONE 'Asia/Jakarta')::date
                                AND (created_at AT TIME ZONE 'Asia/Jakarta')::date + 1
                        AND (handoff_starts_at AT TIME ZONE 'Asia/Jakarta')::date =
                            (handoff_ends_at AT TIME ZONE 'Asia/Jakarta')::date
                    )
                ),
                CONSTRAINT orders_response_due_check CHECK (seller_response_due_at > created_at),
                CONSTRAINT orders_status_method_check CHECK (
                    (status <> 'SCHEDULED' OR order_type = 'PRE_ORDER')
                    AND (status <> 'READY_FOR_PICKUP' OR delivery_method = 'PICKUP')
                    AND (status <> 'DELIVERING' OR delivery_method = 'DELIVERY')
                ),
                CONSTRAINT orders_cancellation_reason_check CHECK (
                    (status = 'CANCELLED' AND cancellation_reason IS NOT NULL AND btrim(cancellation_reason) <> '')
                    OR (status <> 'CANCELLED' AND cancellation_reason IS NULL)
                )
            );

            CREATE INDEX orders_buyer_created_idx ON orders (buyer_id, created_at DESC);
            CREATE INDEX orders_shop_status_created_idx ON orders (shop_id, status, created_at DESC);
            CREATE INDEX orders_pending_response_due_idx ON orders (seller_response_due_at)
                WHERE status = 'PENDING';

            CREATE TABLE order_items (
                id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
                order_id bigint NOT NULL,
                shop_id bigint NOT NULL,
                product_id bigint NOT NULL,
                product_batch_id bigint NOT NULL,
                product_name varchar(120) NOT NULL CHECK (btrim(product_name) <> ''),
                quantity integer NOT NULL CHECK (quantity > 0),
                unit_price bigint NOT NULL CHECK (unit_price >= 0),
                subtotal bigint GENERATED ALWAYS AS (quantity * unit_price) STORED,
                FOREIGN KEY (shop_id, order_id) REFERENCES orders (shop_id, id) ON DELETE CASCADE,
                FOREIGN KEY (shop_id, product_id) REFERENCES products (shop_id, id),
                FOREIGN KEY (product_id, product_batch_id) REFERENCES product_batches (product_id, id)
            );

            CREATE INDEX order_items_order_idx ON order_items (order_id);
            CREATE INDEX order_items_product_batch_idx ON order_items (product_id, product_batch_id);
            SQL) === false) {
            throw new RuntimeException('Gagal membuat skema marketplace.');
        }
    }

    public function down(): void
    {
        if ($this->db->query(
            'DROP TABLE order_items, orders, product_batches, products, categories, shops, users'
        ) === false) {
            throw new RuntimeException('Gagal menghapus skema marketplace.');
        }
    }
}
