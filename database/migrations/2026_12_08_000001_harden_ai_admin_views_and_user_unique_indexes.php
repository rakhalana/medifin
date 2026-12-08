<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Harden AI admin read-only views with `app.current_role = 'admin'` session guards,
     * enforce case-insensitive uniqueness on `users.username` and `users.email`,
     * and allow `cancelled` status in `payments.status`.
     */
    public function up(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        DB::statement(<<<'SQL'
            CREATE OR REPLACE VIEW v_ai_admin_shops WITH (security_barrier = true) AS
            SELECT
                s.id AS shop_id,
                s.name AS shop_name,
                c.name AS city_name,
                prov.name AS province_name,
                s.status,
                s.approved_at,
                s.created_at,
                (SELECT COUNT(*) FROM products pr WHERE pr.shop_id = s.id AND pr.deleted_at IS NULL) AS product_count
            FROM shops s
            INNER JOIN cities c ON c.id = s.city_id
            INNER JOIN provinces prov ON prov.id = c.province_id
            WHERE s.deleted_at IS NULL
              AND current_setting('app.current_role', true) = 'admin'
        SQL);

        DB::statement(<<<'SQL'
            CREATE OR REPLACE VIEW v_ai_admin_products WITH (security_barrier = true) AS
            SELECT
                pr.product_code,
                pr.name AS product_name,
                s.name AS shop_name,
                c.name AS shop_city,
                cat.name AS category_name,
                b.name AS brand_name,
                u.name AS unit_name,
                pr.unit_price AS price_before_tax_idr,
                pr.stock,
                pr.is_active
            FROM products pr
            INNER JOIN shops s ON s.id = pr.shop_id
            INNER JOIN cities c ON c.id = s.city_id
            INNER JOIN categories cat ON cat.id = pr.category_id
            INNER JOIN brands b ON b.id = pr.brand_id
            INNER JOIN units u ON u.id = pr.unit_id
            WHERE pr.deleted_at IS NULL
              AND s.deleted_at IS NULL
              AND current_setting('app.current_role', true) = 'admin'
        SQL);

        DB::statement(<<<'SQL'
            CREATE OR REPLACE VIEW v_ai_admin_orders WITH (security_barrier = true) AS
            SELECT
                o.order_number,
                o.snapshot_shop_name AS shop_name,
                o.snapshot_shop_city AS shop_city,
                o.snapshot_city_name AS destination_city,
                o.payment_type,
                o.status,
                o.tax_rate_percent,
                o.subtotal_amount AS subtotal_idr,
                o.tax_amount AS tax_idr,
                o.grand_total AS grand_total_idr,
                o.created_at AS ordered_at,
                o.shipped_at,
                o.delivered_at,
                o.cancelled_at
            FROM orders o
            WHERE current_setting('app.current_role', true) = 'admin'
        SQL);

        DB::statement(<<<'SQL'
            CREATE OR REPLACE VIEW v_ai_admin_monthly_summary WITH (security_barrier = true) AS
            SELECT
                to_char(o.created_at, 'YYYY-MM') AS report_month,
                o.snapshot_shop_name AS shop_name,
                COUNT(*) FILTER (WHERE o.status <> 'cancelled') AS active_orders,
                COUNT(*) FILTER (WHERE o.status = 'cancelled') AS cancelled_orders,
                COUNT(*) FILTER (WHERE o.payment_type = 'prepaid' AND o.status <> 'cancelled') AS prepaid_orders,
                COUNT(*) FILTER (WHERE o.payment_type = 'postpaid' AND o.status <> 'cancelled') AS postpaid_orders,
                COALESCE(SUM(o.subtotal_amount) FILTER (WHERE o.status <> 'cancelled'), 0) AS subtotal_idr,
                COALESCE(SUM(o.tax_amount) FILTER (WHERE o.status <> 'cancelled'), 0) AS tax_idr,
                COALESCE(SUM(o.grand_total) FILTER (WHERE o.status <> 'cancelled'), 0) AS grand_total_idr
            FROM orders o
            WHERE current_setting('app.current_role', true) = 'admin'
            GROUP BY to_char(o.created_at, 'YYYY-MM'), o.snapshot_shop_name
        SQL);

        DB::statement(<<<'SQL'
            CREATE OR REPLACE VIEW v_ai_admin_master_counts WITH (security_barrier = true) AS
            SELECT
                (SELECT COUNT(*) FROM users WHERE deleted_at IS NULL AND role = 'buyer') AS total_buyers,
                (SELECT COUNT(*) FROM users WHERE deleted_at IS NULL AND role = 'vendor') AS total_vendor_accounts,
                (SELECT COUNT(*) FROM shops WHERE deleted_at IS NULL AND status = 'approved') AS approved_shops,
                (SELECT COUNT(*) FROM shops WHERE deleted_at IS NULL AND status = 'pending') AS pending_shops,
                (SELECT COUNT(*) FROM categories WHERE is_active = true) AS active_categories,
                (SELECT COUNT(*) FROM brands WHERE is_active = true) AS active_brands,
                (SELECT COUNT(*) FROM units WHERE is_active = true) AS active_units,
                (SELECT COUNT(*) FROM products WHERE deleted_at IS NULL AND is_active = true) AS active_products,
                (SELECT COUNT(*) FROM cities WHERE is_active = true) AS active_cities,
                (SELECT COUNT(*) FROM feedback_entries) AS total_feedback_entries
            WHERE current_setting('app.current_role', true) = 'admin'
        SQL);

        $roleName = (string) config('database.connections.pgsql_ai_ro.username', 'medifin_ai_ro');
        if (preg_match('/^[a-z_][a-z0-9_]*$/', $roleName) === 1) {
            $exists = DB::selectOne('SELECT 1 AS found FROM pg_roles WHERE rolname = ?', [$roleName]);
            if ($exists !== null) {
                foreach ([
                    'v_ai_admin_shops',
                    'v_ai_admin_products',
                    'v_ai_admin_orders',
                    'v_ai_admin_monthly_summary',
                    'v_ai_admin_master_counts',
                ] as $view) {
                    DB::statement("GRANT SELECT ON \"{$view}\" TO \"{$roleName}\"");
                }
            }
        }

        // Case-insensitive unique indexes prevent duplicate accounts across mixed casing in PostgreSQL
        DB::statement('CREATE UNIQUE INDEX IF NOT EXISTS users_username_lower_unique ON users (LOWER(username))');
        DB::statement('CREATE UNIQUE INDEX IF NOT EXISTS users_email_lower_unique ON users (LOWER(email))');

        // Expand payment status constraint to represent cancelled unpaid/COD orders cleanly
        DB::statement('ALTER TABLE payments DROP CONSTRAINT IF EXISTS payments_status_check');
        DB::statement("ALTER TABLE payments ADD CONSTRAINT payments_status_check CHECK (status IN ('pending', 'pending_cod', 'paid', 'failed', 'refunded', 'cancelled'))");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        DB::statement('ALTER TABLE payments DROP CONSTRAINT IF EXISTS payments_status_check');
        DB::statement("UPDATE payments SET status = 'pending_cod' WHERE status = 'cancelled'");
        DB::statement("ALTER TABLE payments ADD CONSTRAINT payments_status_check CHECK (status IN ('pending', 'pending_cod', 'paid', 'failed', 'refunded'))");

        DB::statement('DROP INDEX IF EXISTS users_email_lower_unique');
        DB::statement('DROP INDEX IF EXISTS users_username_lower_unique');

        DB::statement(<<<'SQL'
            CREATE OR REPLACE VIEW v_ai_admin_shops WITH (security_barrier = true) AS
            SELECT
                s.id AS shop_id,
                s.name AS shop_name,
                c.name AS city_name,
                prov.name AS province_name,
                s.status,
                s.approved_at,
                s.created_at,
                (SELECT COUNT(*) FROM products pr WHERE pr.shop_id = s.id AND pr.deleted_at IS NULL) AS product_count
            FROM shops s
            INNER JOIN cities c ON c.id = s.city_id
            INNER JOIN provinces prov ON prov.id = c.province_id
            WHERE s.deleted_at IS NULL
        SQL);

        DB::statement(<<<'SQL'
            CREATE OR REPLACE VIEW v_ai_admin_products WITH (security_barrier = true) AS
            SELECT
                pr.product_code,
                pr.name AS product_name,
                s.name AS shop_name,
                c.name AS shop_city,
                cat.name AS category_name,
                b.name AS brand_name,
                u.name AS unit_name,
                pr.unit_price AS price_before_tax_idr,
                pr.stock,
                pr.is_active
            FROM products pr
            INNER JOIN shops s ON s.id = pr.shop_id
            INNER JOIN cities c ON c.id = s.city_id
            INNER JOIN categories cat ON cat.id = pr.category_id
            INNER JOIN brands b ON b.id = pr.brand_id
            INNER JOIN units u ON u.id = pr.unit_id
            WHERE pr.deleted_at IS NULL
              AND s.deleted_at IS NULL
        SQL);

        DB::statement(<<<'SQL'
            CREATE OR REPLACE VIEW v_ai_admin_orders WITH (security_barrier = true) AS
            SELECT
                o.order_number,
                o.snapshot_shop_name AS shop_name,
                o.snapshot_shop_city AS shop_city,
                o.snapshot_city_name AS destination_city,
                o.payment_type,
                o.status,
                o.tax_rate_percent,
                o.subtotal_amount AS subtotal_idr,
                o.tax_amount AS tax_idr,
                o.grand_total AS grand_total_idr,
                o.created_at AS ordered_at,
                o.shipped_at,
                o.delivered_at,
                o.cancelled_at
            FROM orders o
        SQL);

        DB::statement(<<<'SQL'
            CREATE OR REPLACE VIEW v_ai_admin_monthly_summary WITH (security_barrier = true) AS
            SELECT
                to_char(o.created_at, 'YYYY-MM') AS report_month,
                o.snapshot_shop_name AS shop_name,
                COUNT(*) FILTER (WHERE o.status <> 'cancelled') AS active_orders,
                COUNT(*) FILTER (WHERE o.status = 'cancelled') AS cancelled_orders,
                COUNT(*) FILTER (WHERE o.payment_type = 'prepaid' AND o.status <> 'cancelled') AS prepaid_orders,
                COUNT(*) FILTER (WHERE o.payment_type = 'postpaid' AND o.status <> 'cancelled') AS postpaid_orders,
                COALESCE(SUM(o.subtotal_amount) FILTER (WHERE o.status <> 'cancelled'), 0) AS subtotal_idr,
                COALESCE(SUM(o.tax_amount) FILTER (WHERE o.status <> 'cancelled'), 0) AS tax_idr,
                COALESCE(SUM(o.grand_total) FILTER (WHERE o.status <> 'cancelled'), 0) AS grand_total_idr
            FROM orders o
            GROUP BY to_char(o.created_at, 'YYYY-MM'), o.snapshot_shop_name
        SQL);

        DB::statement(<<<'SQL'
            CREATE OR REPLACE VIEW v_ai_admin_master_counts WITH (security_barrier = true) AS
            SELECT
                (SELECT COUNT(*) FROM users WHERE deleted_at IS NULL AND role = 'buyer') AS total_buyers,
                (SELECT COUNT(*) FROM users WHERE deleted_at IS NULL AND role = 'vendor') AS total_vendor_accounts,
                (SELECT COUNT(*) FROM shops WHERE deleted_at IS NULL AND status = 'approved') AS approved_shops,
                (SELECT COUNT(*) FROM shops WHERE deleted_at IS NULL AND status = 'pending') AS pending_shops,
                (SELECT COUNT(*) FROM categories WHERE is_active = true) AS active_categories,
                (SELECT COUNT(*) FROM brands WHERE is_active = true) AS active_brands,
                (SELECT COUNT(*) FROM units WHERE is_active = true) AS active_units,
                (SELECT COUNT(*) FROM products WHERE deleted_at IS NULL AND is_active = true) AS active_products,
                (SELECT COUNT(*) FROM cities WHERE is_active = true) AS active_cities,
                (SELECT COUNT(*) FROM feedback_entries) AS total_feedback_entries
        SQL);
    }
};
