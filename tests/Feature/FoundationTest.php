<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\Shop;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FoundationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_health_endpoint_reports_ok_and_connected_database(): void
    {
        $response = $this->getJson('/health');

        $response->assertOk()
            ->assertJson([
                'status' => 'ok',
                'app' => 'medif.in',
                'database' => 'connected',
            ]);
    }

    public function test_seeder_provisions_six_demo_accounts_and_nine_sample_products(): void
    {
        $this->assertSame(6, User::query()->count());
        $this->assertSame(1, User::query()->where('role', User::ROLE_ADMIN)->count());
        $this->assertSame(3, User::query()->where('role', User::ROLE_VENDOR)->count());
        $this->assertSame(2, User::query()->where('role', User::ROLE_BUYER)->count());

        $this->assertSame(2, Shop::query()->where('status', Shop::STATUS_APPROVED)->count());
        $this->assertSame(1, Shop::query()->where('status', Shop::STATUS_PENDING)->count());
        $this->assertSame(9, Product::query()->publiclyVisible()->count());
    }

    public function test_public_catalog_is_accessible_to_visitors_and_supports_filters(): void
    {
        $response = $this->get('/');

        $response->assertOk()
            ->assertSee('medif.in', false)
            ->assertSee('DrPro-012')
            ->assertSee('DrPro-007')
            ->assertSee('Travel-016')
            ->assertSee('Katalog Produk')
            ->assertDontSee('Medika Nusantara Jakarta'); // Pending shop stays hidden

        $filtered = $this->get('/?category=alat-mobilitas');
        $filtered->assertOk()
            ->assertSee('Travel-016')
            ->assertDontSee('DrPro-012');

        $search = $this->get('/?q=drpro-007');
        $search->assertOk()
            ->assertSee('Thermometer Digital')
            ->assertDontSee('Travel-016');
    }

    public function test_locale_switcher_toggles_between_indonesian_and_english(): void
    {
        $this->get('/locale/en')->assertRedirect('/');

        $this->get('/')
            ->assertOk()
            ->assertSee('Product Catalog')
            ->assertSee('+ VAT 11%');

        $this->get('/locale/id')->assertRedirect('/');

        $this->get('/')
            ->assertOk()
            ->assertSee('Katalog Produk')
            ->assertSee('+ PPN 11%');
    }

    public function test_security_headers_and_request_id_are_attached(): void
    {
        $response = $this->get('/');

        $response->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'DENY')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');

        $csp = (string) $response->headers->get('Content-Security-Policy');
        $this->assertStringContainsString("default-src 'self'", $csp);
        $this->assertStringContainsString("frame-ancestors 'none'", $csp);
        $this->assertStringContainsString("object-src 'none'", $csp);
        $this->assertDoesNotMatchRegularExpression("/script-src[^;]*'unsafe-inline'/", $csp);
        $this->assertNotEmpty($response->headers->get('X-Request-Id'));
    }

    public function test_all_error_views_render_cleanly(): void
    {
        $this->view('errors.403')->assertSee(__('app.errors.unauthorized_title'));
        $this->view('errors.404')->assertSee(__('app.errors.not_found_title'));
        $this->view('errors.419')->assertSee(__('app.errors.session_expired_title'));
        $this->view('errors.500')->assertSee(__('app.errors.server_error_title'));
        $this->view('errors.503')->assertSee('503 - medif.in');
    }
}
