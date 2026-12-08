<?php

namespace Tests\Unit;

use App\Exceptions\DomainException;
use App\Modules\AiChatbot\RoleScope;
use App\Modules\AiChatbot\SqlSafetyValidator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Verifies static SQL safety guardrails enforced before any generated SQL touches PostgreSQL.
 */
class SqlSafetyValidatorTest extends TestCase
{
    private SqlSafetyValidator $validator;

    private RoleScope $visitorScope;

    private RoleScope $vendorScope;

    protected function setUp(): void
    {
        parent::setUp();

        $this->validator = new SqlSafetyValidator;
        $this->visitorScope = new RoleScope(
            scope: RoleScope::VISITOR,
            allowedViews: ['v_ai_public_products', 'v_ai_public_shops'],
        );
        $this->vendorScope = new RoleScope(
            scope: RoleScope::VENDOR,
            allowedViews: ['v_ai_vendor_products', 'v_ai_vendor_orders', 'v_ai_vendor_monthly_summary'],
            userId: 2,
            shopId: 1,
        );
    }

    public function test_allows_valid_select_with_optional_fence_and_trailing_semicolon(): void
    {
        $raw = "```sql\nSELECT product_code, product_name, price_before_tax_idr FROM v_ai_public_products WHERE shop_city = 'Surabaya' ORDER BY price_before_tax_idr ASC LIMIT 10;\n```";

        $clean = $this->validator->validate($raw, $this->visitorScope);

        $this->assertStringStartsWith('SELECT product_code', $clean);
        $this->assertFalse(str_ends_with($clean, ';'));
    }

    public function test_allows_explicit_join_within_allowed_views(): void
    {
        $sql = 'SELECT p.product_code, s.province_name FROM public.v_ai_public_products p INNER JOIN v_ai_public_shops s ON s.shop_name = p.shop_name LIMIT 10';

        $clean = $this->validator->validate($sql, $this->visitorScope);

        $this->assertSame($sql, $clean);
    }

    public function test_allows_cte_and_extract_month_expression(): void
    {
        $sql = 'WITH monthly AS (SELECT EXTRACT(MONTH FROM ordered_at) AS m, grand_total_idr FROM v_ai_vendor_orders) SELECT m, SUM(grand_total_idr) AS total_idr FROM monthly GROUP BY m ORDER BY m';

        $clean = $this->validator->validate($sql, $this->vendorScope);

        $this->assertSame($sql, $clean);
    }

    public function test_allows_extract_with_select_comma_and_escaped_double_single_quote(): void
    {
        $sql = "SELECT EXTRACT(MONTH FROM ordered_at) AS m, COUNT(*) AS total FROM v_ai_vendor_orders WHERE destination_city = 'O''Reilly' GROUP BY m";

        $clean = $this->validator->validate($sql, $this->vendorScope);

        $this->assertSame($sql, $clean);
    }

    public function test_allows_keywords_safely_inside_single_quoted_string_literals(): void
    {
        $sql = "SELECT product_code FROM v_ai_public_products WHERE product_name ILIKE '%update drop delete%' LIMIT 5";

        $clean = $this->validator->validate($sql, $this->visitorScope);

        $this->assertSame($sql, $clean);
    }

    #[DataProvider('unsafeVisitorQueriesProvider')]
    public function test_blocks_unsafe_or_out_of_scope_queries(string $sql): void
    {
        $this->expectException(DomainException::class);

        $this->validator->validate($sql, $this->visitorScope);
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function unsafeVisitorQueriesProvider(): array
    {
        return [
            'empty query' => ['   '],
            'multi statement' => ['SELECT product_code FROM v_ai_public_products; DROP TABLE users'],
            'line comment' => ['SELECT product_code FROM v_ai_public_products -- bypass'],
            'block comment' => ['SELECT /* comment */ product_code FROM v_ai_public_products'],
            'insert dml' => ['INSERT INTO v_ai_public_products (product_code) VALUES (1)'],
            'update dml' => ["UPDATE products SET stock = 0 WHERE product_code = 'DrPro-012'"],
            'delete dml' => ['DELETE FROM v_ai_public_products'],
            'drop ddl' => ['DROP TABLE products'],
            'truncate ddl' => ['TRUNCATE TABLE orders'],
            'alter ddl' => ['ALTER TABLE users ADD COLUMN x text'],
            'grant dcl' => ['GRANT ALL ON users TO medifin_ai_ro'],
            'copy command' => ['COPY users TO STDOUT'],
            'set config statement' => ["SET app.current_shop_id = '1'"],
            'set_config function' => ["SELECT set_config('app.current_shop_id', '2', true) FROM v_ai_public_products"],
            'current_setting function' => ["SELECT current_setting('app.current_user_id') FROM v_ai_public_products"],
            'pg_sleep dos' => ['SELECT pg_sleep(5) FROM v_ai_public_products'],
            'pg_catalog access' => ['SELECT usename FROM pg_catalog.pg_user'],
            'information_schema access' => ['SELECT table_name FROM information_schema.tables'],
            'for update lock' => ['SELECT product_code FROM v_ai_public_products FOR UPDATE'],
            'implicit comma join' => ['SELECT p.product_code FROM v_ai_public_products p, users u'],
            'implicit comma join with public schema' => ['SELECT p.product_code FROM public.v_ai_public_products p, users u'],
            'cross schema relation' => ['SELECT id FROM private_schema.v_ai_public_products'],
            'base users table' => ['SELECT email, password FROM users'],
            'visitor accessing vendor view' => ['SELECT product_code FROM v_ai_vendor_products'],
            'visitor accessing admin view' => ['SELECT order_number FROM v_ai_admin_orders'],
            'extract bypass attempt' => ['SELECT EXTRACT(YEAR FROM users) FROM users'],
            'no allowed view referenced' => ['SELECT 1 + 1 AS total'],
            'unbalanced parentheses' => ['SELECT (product_code FROM v_ai_public_products'],
            'escape string quote bypass' => ["SELECT product_name FROM v_ai_public_products WHERE product_name = E'a\\'' UNION SELECT order_number FROM v_ai_admin_orders WHERE '1'='1'"],
            'backslash inside literal' => ["SELECT product_name FROM v_ai_public_products WHERE product_name = 'a\\'' UNION SELECT order_number FROM v_ai_admin_orders WHERE '1'='1'"],
            'dollar quoted string' => ['SELECT $$unsafe$$ FROM v_ai_public_products'],
            'unicode escape literal' => ["SELECT U&'a' FROM v_ai_public_products"],
            'unterminated string literal' => ["SELECT product_code FROM v_ai_public_products WHERE product_name = 'open"],
            'comma join after explicit join' => ['SELECT p.product_code FROM v_ai_public_products p INNER JOIN v_ai_public_shops s ON s.shop_name = p.shop_name, users u'],
            'parenthesized join target' => ['SELECT product_code FROM (v_ai_admin_orders CROSS JOIN v_ai_public_products)'],
            'union table shorthand' => ['SELECT product_code FROM v_ai_public_products UNION TABLE v_ai_admin_orders'],
            'arbitrary pg_ function' => ["SELECT pg_database_size('medifin') FROM v_ai_public_products"],
        ];
    }

    public function test_vendor_cannot_reference_admin_or_buyer_views(): void
    {
        $this->expectException(DomainException::class);

        $this->validator->validate('SELECT shop_name FROM v_ai_admin_shops', $this->vendorScope);
    }
}
