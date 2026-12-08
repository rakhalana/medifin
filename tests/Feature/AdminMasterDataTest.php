<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Category;
use App\Models\City;
use App\Models\FeedbackEntry;
use App\Models\PaymentMethod;
use App\Models\Province;
use App\Models\Shop;
use App\Models\Unit;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminMasterDataTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_all_twelve_admin_modules_render_for_admin_and_block_non_admins(): void
    {
        $admin = User::query()->where('username', 'admin')->firstOrFail();
        $buyer = User::query()->where('username', 'buyer_sby')->firstOrFail();
        $vendor = User::query()->where('username', 'vendor_sby')->firstOrFail();

        $urls = [
            '/admin/dashboard',
            '/admin/reports/monthly',
            '/admin/users',
            '/admin/vendors',
            '/admin/categories',
            '/admin/brands',
            '/admin/units',
            '/admin/products',
            '/admin/regions',
            '/admin/regions?tab=provinces',
            '/admin/orders',
            '/admin/payment-methods',
            '/admin/feedback',
            '/admin/settings',
            '/admin/audit-logs',
            '/admin/audit-logs?tab=ai',
            '/admin/backups',
        ];

        foreach ($urls as $url) {
            $this->actingAs($admin)->get($url)->assertOk();
        }

        $this->actingAs($buyer)->get('/admin/settings')->assertForbidden();
        $this->actingAs($vendor)->get('/admin/vendors')->assertForbidden();
        $this->actingAs($vendor)->get('/admin/backups')->assertForbidden();
    }

    public function test_admin_can_reject_approve_and_suspend_vendor_shops(): void
    {
        $admin = User::query()->where('username', 'admin')->firstOrFail();
        $pendingUser = User::query()->where('username', 'vendor_pending')->firstOrFail();
        $pendingShop = Shop::query()->where('slug', 'medika-nusantara-jakarta')->firstOrFail();

        // Reject requires reason
        $this->actingAs($admin)
            ->from(route('admin.vendors.show', $pendingShop))
            ->patch(route('admin.vendors.reject', $pendingShop), ['rejection_reason' => ''])
            ->assertSessionHasErrors('rejection_reason');

        // Reject with valid reason
        $this->actingAs($admin)
            ->patch(route('admin.vendors.reject', $pendingShop), ['rejection_reason' => 'Alamat toko belum lengkap.']);
        $this->assertSame(Shop::STATUS_REJECTED, $pendingShop->fresh()->status);
        $this->assertSame('Alamat toko belum lengkap.', $pendingShop->fresh()->rejection_reason);

        // Approve unlocks vendor dashboard
        $this->actingAs($admin)->patch(route('admin.vendors.approve', $pendingShop));
        $this->assertSame(Shop::STATUS_APPROVED, $pendingShop->fresh()->status);
        $this->assertNull($pendingShop->fresh()->rejection_reason);
        $this->actingAs($pendingUser)->get('/vendor/dashboard')->assertOk();

        // Suspend hides shop's products from public storefront
        $shopBdg = Shop::query()->where('slug', 'sehat-sentosa-bandung')->firstOrFail();
        $this->actingAs($admin)->patch(route('admin.vendors.suspend', $shopBdg));
        $this->get('/')->assertOk()->assertDontSee('Travel-016');
    }

    public function test_admin_master_crud_and_in_use_deletion_guards(): void
    {
        $admin = User::query()->where('username', 'admin')->firstOrFail();

        // In-use category, brand, unit, city, and COD cannot be deleted
        $usedCategory = Category::query()->where('slug', 'alat-diagnostik')->firstOrFail();
        $this->actingAs($admin)->delete(route('admin.categories.destroy', $usedCategory))->assertSessionHas('danger');
        $this->assertDatabaseHas('categories', ['id' => $usedCategory->id]);

        $usedBrand = Brand::query()->where('slug', 'drpro')->firstOrFail();
        $this->actingAs($admin)->delete(route('admin.brands.destroy', $usedBrand))->assertSessionHas('danger');
        $this->assertDatabaseHas('brands', ['id' => $usedBrand->id]);

        $usedUnit = Unit::query()->where('symbol', 'unit')->firstOrFail();
        $this->actingAs($admin)->delete(route('admin.units.destroy', $usedUnit))->assertSessionHas('danger');
        $this->assertDatabaseHas('units', ['id' => $usedUnit->id]);

        $usedCity = City::query()->where('name', 'Surabaya')->firstOrFail();
        $this->actingAs($admin)->delete(route('admin.regions.cities.destroy', $usedCity))->assertSessionHas('danger');
        $this->assertDatabaseHas('cities', ['id' => $usedCity->id]);

        $cod = PaymentMethod::query()->where('code', 'cod')->firstOrFail();
        $this->actingAs($admin)->delete(route('admin.payment_methods.destroy', $cod))->assertSessionHas('danger');
        $this->assertDatabaseHas('payment_methods', ['id' => $cod->id]);

        // Create, update, and delete unused Brand
        $this->actingAs($admin)->post(route('admin.brands.store'), [
            'name' => 'Beurer',
            'country' => 'Germany',
            'is_active' => '1',
        ])->assertRedirect(route('admin.brands.index'));
        $brand = Brand::query()->where('name', 'Beurer')->firstOrFail();
        $this->actingAs($admin)->delete(route('admin.brands.destroy', $brand))->assertSessionHas('info');
        $this->assertDatabaseMissing('brands', ['id' => $brand->id]);

        // Create and delete unused Unit (Satuan Alat)
        $this->actingAs($admin)->post(route('admin.units.store'), [
            'name' => 'Strip',
            'symbol' => 'strip',
            'is_active' => '1',
        ])->assertRedirect(route('admin.units.index'));
        $unit = Unit::query()->where('symbol', 'strip')->firstOrFail();
        $this->actingAs($admin)->delete(route('admin.units.destroy', $unit))->assertSessionHas('info');
        $this->assertDatabaseMissing('units', ['id' => $unit->id]);

        // Create and delete unused Province & City
        $this->actingAs($admin)->post(route('admin.regions.provinces.store'), [
            'code' => '64',
            'name' => 'Kalimantan Timur',
            'is_active' => '1',
        ]);
        $prov = Province::query()->where('code', '64')->firstOrFail();
        $this->actingAs($admin)->post(route('admin.regions.cities.store'), [
            'province_id' => $prov->id,
            'name' => 'Balikpapan',
            'type' => 'kota',
            'is_active' => '1',
        ]);
        $city = City::query()->where('name', 'Balikpapan')->firstOrFail();
        // Province with child city cannot be deleted
        $this->actingAs($admin)->delete(route('admin.regions.provinces.destroy', $prov))->assertSessionHas('danger');
        $this->actingAs($admin)->delete(route('admin.regions.cities.destroy', $city))->assertSessionHas('info');
        $this->actingAs($admin)->delete(route('admin.regions.provinces.destroy', $prov))->assertSessionHas('info');
    }

    public function test_admin_cannot_delete_or_deactivate_self_and_can_moderate_feedback(): void
    {
        $admin = User::query()->where('username', 'admin')->firstOrFail();

        $this->actingAs($admin)->patch(route('admin.users.toggle', $admin))->assertSessionHas('danger');
        $this->actingAs($admin)->delete(route('admin.users.destroy', $admin))->assertSessionHas('danger');
        $this->assertTrue($admin->fresh()->is_active);

        $entry = FeedbackEntry::query()->firstOrFail();
        $this->actingAs($admin)->delete(route('admin.feedback.destroy', $entry))
            ->assertRedirect(route('admin.feedback.index'));
        $this->assertDatabaseMissing('feedback_entries', ['id' => $entry->id]);
    }

    public function test_admin_settings_update_tax_rate_dynamically_on_storefront(): void
    {
        $admin = User::query()->where('username', 'admin')->firstOrFail();

        $this->actingAs($admin)->patch(route('admin.settings.update'), [
            'tax_rate_percent' => 12,
            'session_idle_minutes' => 15,
            'session_idle_warning_minutes' => 2,
            'default_locale' => 'id',
            'ai_chatbot_enabled' => '1',
            'support_email' => 'help@medif.in',
        ])->assertRedirect(route('admin.settings.edit'));

        $this->get('/')->assertOk()->assertSee('+ PPN 12%');
    }

    public function test_admin_monthly_pdf_and_redacted_backup_exports_work(): void
    {
        $admin = User::query()->where('username', 'admin')->firstOrFail();
        $month = now()->format('Y-m');

        $pdf = $this->actingAs($admin)->get(route('admin.reports.pdf', ['month' => $month]));
        $pdf->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-', $pdf->getContent());

        // Full JSON snapshot must exclude password & remember_token
        $backup = $this->actingAs($admin)->post(route('admin.backups.json'));
        $backup->assertOk()->assertHeader('Content-Type', 'application/json; charset=UTF-8');
        $decoded = json_decode($backup->getContent(), true);
        $this->assertIsArray($decoded);
        $this->assertArrayHasKey('users', $decoded['tables']);
        $this->assertNotEmpty($decoded['tables']['users']);
        $this->assertArrayNotHasKey('password', $decoded['tables']['users'][0]);
        $this->assertArrayNotHasKey('remember_token', $decoded['tables']['users'][0]);

        // CSV export for allowlisted table succeeds; unallowlisted table (`sessions`) returns 404
        Brand::query()->create([
            'name' => '=CMD|calc',
            'slug' => 'cmd-calc',
            'country' => '+1+1',
            'is_active' => true,
        ]);

        $csvRes = $this->actingAs($admin)->post(route('admin.backups.csv', 'brands'));
        $csvRes->assertOk()
            ->assertHeader('Content-Type', 'text/csv; charset=UTF-8');
        $this->assertStringContainsString("'=CMD|calc", $csvRes->getContent());
        $this->assertStringContainsString("'+1+1", $csvRes->getContent());

        $this->actingAs($admin)->post('/admin/backups/table/sessions.csv')->assertNotFound();
    }
}
