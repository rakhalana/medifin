<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Create read-only, PII-free PostgreSQL security-barrier views for the AI Text-to-SQL chatbot.
     *
     * Tenant-scoped views enforce row isolation using transaction-local session parameters:
     *   - app.current_user_id (for buyer views)
     *   - app.current_shop_id (for vendor views)
     * When unset or empty, comparisons evaluate against NULL and return 0 rows.
     */
    public function up(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        // 1. Public catalog views (Visitor & Buyer)
        DB::statement(<<<'SQL'
            CREATE OR REPLACE VIEW v_ai_public_shops WITH (security_barrier = true) AS
            SELECT
                s.id AS shop_id,
                s.name AS shop_name,
                c.name AS city_name,
                p.name AS province_name,
                s.approved_at
            FROM shops s
            INNER JOIN cities c ON c.id = s.city_id
            INNER JOIN provinces p ON p.id = c.province_id
            WHERE s.status = 'approved'
              AND s.deleted_at IS NULL
        SQL);

        DB::statement(<<<'SQL'
            CREATE OR REPLACE VIEW v_ai_public_products WITH (security_barrier = true) AS
            SELECT
                pr.product_code,
                pr.name AS product_name,
                cat.name AS category_name,
                b.name AS brand_name,
                u.name AS unit_name,
                u.symbol AS unit_symbol,
                pr.unit_price AS price_before_tax_idr,
                pr.stock,
                s.name AS shop_name,
                c.name AS shop_city,
                prov.name AS shop_province
            FROM products pr
            INNER JOIN shops s ON s.id = pr.shop_id
            INNER JOIN categories cat ON cat.id = pr.category_id
            INNER JOIN brands b ON b.id = pr.brand_id
            INNER JOIN units u ON u.id = pr.unit_id
            INNER JOIN cities c ON c.id = s.city_id
            INNER JOIN provinces prov ON prov.id = c.province_id
            WHERE pr.is_active = true
              AND pr.deleted_at IS NULL
              AND s.status = 'approved'
              AND s.deleted_at IS NULL
              AND cat.is_active = true
        SQL);

        // 2. Buyer own-order views (strictly isolated by app.current_user_id, zero PII)
        DB::statement(<<<'SQL'
            CREATE OR REPLACE VIEW v_ai_buyer_orders WITH (security_barrier = true) AS
            SELECT
                o.order_number,
                o.snapshot_shop_name AS shop_name,
                o.snapshot_shop_city AS shop_city,
                o.payment_type,
                o.status,
                o.tax_rate_percent,
                o.subtotal_amount AS subtotal_idr,
                o.tax_amount AS tax_idr,
                o.grand_total AS grand_total_idr,
                o.courier_name,
                o.tracking_number,
                o.created_at AS ordered_at,
                o.shipped_at,
                o.delivered_at,
                o.cancelled_at
            FROM orders o
            WHERE o.user_id = NULLIF(current_setting('app.current_user_id', true), '')::bigint
        SQL);

        DB::statement(<<<'SQL'
            CREATE OR REPLACE VIEW v_ai_buyer_order_items WITH (security_barrier = true) AS
            SELECT
                o.order_number,
                oi.snapshot_product_code AS product_code,
                oi.snapshot_product_name AS product_name,
                oi.snapshot_brand_name AS brand_name,
                oi.snapshot_unit_name AS unit_name,
                oi.snapshot_unit_price AS unit_price_before_tax_idr,
                oi.quantity,
                oi.line_total AS line_subtotal_idr
            FROM order_items oi
            INNER JOIN orders o ON o.id = oi.order_id
            WHERE o.user_id = NULLIF(current_setting('app.current_user_id', true), '')::bigint
        SQL);

        // 3. Vendor own-shop views (strictly isolated by app.current_shop_id, zero buyer PII)
        DB::statement(<<<'SQL'
            CREATE OR REPLACE VIEW v_ai_vendor_products WITH (security_barrier = true) AS
            SELECT
                pr.product_code,
                pr.name AS product_name,
                cat.name AS category_name,
                b.name AS brand_name,
                u.name AS unit_name,
                pr.unit_price AS price_before_tax_idr,
                pr.stock,
                pr.is_active,
                pr.created_at
            FROM products pr
            INNER JOIN categories cat ON cat.id = pr.category_id
            INNER JOIN brands b ON b.id = pr.brand_id
            INNER JOIN units u ON u.id = pr.unit_id
            WHERE pr.deleted_at IS NULL
              AND pr.shop_id = NULLIF(current_setting('app.current_shop_id', true), '')::bigint
        SQL);

        DB::statement(<<<'SQL'
            CREATE OR REPLACE VIEW v_ai_vendor_orders WITH (security_barrier = true) AS
            SELECT
                o.order_number,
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
            WHERE o.shop_id = NULLIF(current_setting('app.current_shop_id', true), '')::bigint
        SQL);

        DB::statement(<<<'SQL'
            CREATE OR REPLACE VIEW v_ai_vendor_monthly_summary WITH (security_barrier = true) AS
            SELECT
                to_char(o.created_at, 'YYYY-MM') AS report_month,
                COUNT(*) FILTER (WHERE o.status <> 'cancelled') AS active_orders,
                COUNT(*) FILTER (WHERE o.status = 'cancelled') AS cancelled_orders,
                COUNT(*) FILTER (WHERE o.payment_type = 'prepaid' AND o.status <> 'cancelled') AS prepaid_orders,
                COUNT(*) FILTER (WHERE o.payment_type = 'postpaid' AND o.status <> 'cancelled') AS postpaid_orders,
                COALESCE(SUM(o.subtotal_amount) FILTER (WHERE o.status <> 'cancelled'), 0) AS subtotal_idr,
                COALESCE(SUM(o.tax_amount) FILTER (WHERE o.status <> 'cancelled'), 0) AS tax_idr,
                COALESCE(SUM(o.grand_total) FILTER (WHERE o.status <> 'cancelled'), 0) AS grand_total_idr
            FROM orders o
            WHERE o.shop_id = NULLIF(current_setting('app.current_shop_id', true), '')::bigint
            GROUP BY to_char(o.created_at, 'YYYY-MM')
        SQL);

        // 4. Admin cross-vendor analytics views (zero passwords/emails/phones/addresses)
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

        // Grant SELECT strictly on v_ai_* views if the read-only AI role already exists.
        $roleName = (string) config('database.connections.pgsql_ai_ro.username', 'medifin_ai_ro');
        if (preg_match('/^[a-z_][a-z0-9_]*$/', $roleName)) {
            $exists = DB::selectOne('SELECT 1 AS found FROM pg_roles WHERE rolname = ?', [$roleName]);
            if ($exists !== null) {
                $views = [
                    'v_ai_public_shops',
                    'v_ai_public_products',
                    'v_ai_buyer_orders',
                    'v_ai_buyer_order_items',
                    'v_ai_vendor_products',
                    'v_ai_vendor_orders',
                    'v_ai_vendor_monthly_summary',
                    'v_ai_admin_shops',
                    'v_ai_admin_products',
                    'v_ai_admin_orders',
                    'v_ai_admin_monthly_summary',
                    'v_ai_admin_master_counts',
                ];

                DB::statement("REVOKE ALL ON ALL TABLES IN SCHEMA public FROM \"{$roleName}\"");
                DB::statement("GRANT USAGE ON SCHEMA public TO \"{$roleName}\"");
                foreach ($views as $view) {
                    DB::statement("GRANT SELECT ON \"{$view}\" TO \"{$roleName}\"");
                }
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        foreach ([
            'v_ai_admin_master_counts',
            'v_ai_admin_monthly_summary',
            'v_ai_admin_orders',
            'v_ai_admin_products',
            'v_ai_admin_shops',
            'v_ai_vendor_monthly_summary',
            'v_ai_vendor_orders',
            'v_ai_vendor_products',
            'v_ai_buyer_order_items',
            'v_ai_buyer_orders',
            'v_ai_public_products',
            'v_ai_public_shops',
        ] as $view) {
            DB::statement("DROP VIEW IF EXISTS \"{$view}\"");
        }
    }
};
