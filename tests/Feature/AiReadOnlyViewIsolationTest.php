<?php

namespace Tests\Feature;

use App\Models\Shop;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Verifies real cross-connection PostgreSQL read-only role isolation using committed rows
 * so the separate `pgsql_ai_ro` connection reads under standard READ COMMITTED isolation.
 */
class AiReadOnlyViewIsolationTest extends TestCase
{
    use DatabaseTruncation;

    public function test_postgresql_ai_readonly_role_blocks_base_tables_and_isolates_tenants(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            $this->markTestSkipped('AI read-only view isolation requires PostgreSQL.');
        }

        $this->seed(DatabaseSeeder::class);
        $this->artisan('medifin:setup-ai-role')->assertExitCode(0);

        $ro = DB::connection('pgsql_ai_ro');

        // 1. Public view exposes all 9 active products belonging to approved shops
        $publicCount = $ro->selectOne('SELECT COUNT(*)::int AS total FROM v_ai_public_products');
        $this->assertSame(9, (int) $publicCount->total);

        // 2. Direct access to sensitive base tables (users, sessions, payments) is DENIED
        foreach (['users', 'sessions', 'payments', 'products'] as $table) {
            try {
                $ro->select("SELECT * FROM \"{$table}\" LIMIT 1");
                $this->fail("medifin_ai_ro must NOT have direct SELECT access to base table '{$table}'.");
            } catch (QueryException $e) {
                $this->assertStringContainsStringIgnoringCase('permission denied', $e->getMessage());
            }
        }

        // 3. Write statements are blocked by default_transaction_read_only = on
        try {
            $ro->statement('DELETE FROM v_ai_public_products');
            $this->fail('medifin_ai_ro must NOT be able to execute DELETE statements.');
        } catch (QueryException $e) {
            $this->assertMatchesRegularExpression('/read-only|cannot delete|permission denied/i', $e->getMessage());
        }

        // 4. Unset tenant context returns 0 rows on vendor & buyer views
        $this->assertCount(0, $ro->select('SELECT product_code FROM v_ai_vendor_products'));
        $this->assertCount(0, $ro->select('SELECT order_number FROM v_ai_buyer_orders'));

        // 5. Setting app.current_shop_id isolates strictly to that vendor's products
        $shopSby = Shop::query()->where('slug', 'prima-medika-surabaya')->firstOrFail();
        $shopBdg = Shop::query()->where('slug', 'sehat-sentosa-bandung')->firstOrFail();

        $sbyCodes = $ro->transaction(function ($conn) use ($shopSby): array {
            $conn->statement("SELECT set_config('app.current_shop_id', ?, true)", [(string) $shopSby->id]);

            return collect($conn->select('SELECT product_code FROM v_ai_vendor_products ORDER BY product_code'))
                ->pluck('product_code')
                ->all();
        });

        $this->assertCount(5, $sbyCodes);
        $this->assertContains('DrPro-012', $sbyCodes);
        $this->assertContains('DrPro-007', $sbyCodes);
        $this->assertNotContains('Travel-016', $sbyCodes);

        // 6. Transaction-local setting resets automatically after commit; Vendor Bandung sees only its 4 products
        $this->assertCount(0, $ro->select('SELECT product_code FROM v_ai_vendor_products'));

        $bdgCodes = $ro->transaction(function ($conn) use ($shopBdg): array {
            $conn->statement("SELECT set_config('app.current_shop_id', ?, true)", [(string) $shopBdg->id]);

            return collect($conn->select('SELECT product_code FROM v_ai_vendor_products ORDER BY product_code'))
                ->pluck('product_code')
                ->all();
        });

        $this->assertCount(4, $bdgCodes);
        $this->assertContains('Travel-016', $bdgCodes);
        $this->assertNotContains('DrPro-012', $bdgCodes);

        // 7. Admin views return 0 rows unless app.current_role is explicitly set to 'admin'
        $this->assertCount(0, $ro->select('SELECT shop_name FROM v_ai_admin_shops'));
        $this->assertCount(0, $ro->select('SELECT product_code FROM v_ai_admin_products'));
        $this->assertCount(0, $ro->select('SELECT total_buyers FROM v_ai_admin_master_counts'));

        $nonAdminCount = $ro->transaction(function ($conn): array {
            $conn->statement("SELECT set_config('app.current_role', 'vendor', true)");

            return $conn->select('SELECT shop_name FROM v_ai_admin_shops');
        });
        $this->assertCount(0, $nonAdminCount);

        $adminShops = $ro->transaction(function ($conn): array {
            $conn->statement("SELECT set_config('app.current_role', 'admin', true)");

            return $conn->select('SELECT shop_name FROM v_ai_admin_shops');
        });
        $this->assertCount(3, $adminShops);
    }
}
