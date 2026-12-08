<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\City;
use App\Models\Shop;
use App\Models\User;
use App\Modules\Settings\StoreSettingsService;
use App\Support\DemoMode;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthAndIdleTimeoutTest extends TestCase
{
    use RefreshDatabase;

    private string $demoPassword;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->demoPassword = (string) config('medifin.demo_default_password', 'MedifinDemo!2026');
    }

    public function test_visitor_can_register_as_buyer_with_optional_paypal(): void
    {
        $surabaya = City::query()->where('name', 'Surabaya')->firstOrFail();

        $response = $this->post('/register/buyer', [
            '_form_type' => 'buyer',
            'username' => 'andi_pembeli',
            'name' => 'Andi Wijaya',
            'email' => 'Andi@Example.com',
            'password' => 'StrongPass123!',
            'password_confirmation' => 'StrongPass123!',
            'date_of_birth' => '1999-08-17',
            'gender' => 'male',
            'address' => 'Jl. Ahmad Yani No. 55',
            'city_id' => $surabaya->id,
            'contact_no' => '081299887766',
            'paypal_id' => '',
        ]);

        $response->assertRedirect('/login');

        $user = User::query()->where('username', 'andi_pembeli')->firstOrFail();
        $this->assertSame('andi@example.com', $user->email);
        $this->assertSame(User::ROLE_BUYER, $user->role);
        $this->assertNull($user->paypal_id);
        $this->assertTrue(Hash::check('StrongPass123!', $user->password));
        $this->assertStringStartsWith('USR-', $user->user_code);
    }

    public function test_buyer_registration_rejects_mismatched_password(): void
    {
        $surabaya = City::query()->where('name', 'Surabaya')->firstOrFail();

        $response = $this->from('/register')->post('/register/buyer', [
            '_form_type' => 'buyer',
            'username' => 'budi_test',
            'email' => 'budi@example.com',
            'password' => 'StrongPass123!',
            'password_confirmation' => 'DifferentPass!',
            'date_of_birth' => '1999-08-17',
            'gender' => 'male',
            'address' => 'Jl. Pemuda No. 1',
            'city_id' => $surabaya->id,
            'contact_no' => '081299887700',
        ]);

        $response->assertRedirect('/register')->assertSessionHasErrors('password');
        $this->assertDatabaseMissing('users', ['username' => 'budi_test']);
    }

    public function test_visitor_can_submit_vendor_application_with_pending_status(): void
    {
        $bandung = City::query()->where('name', 'Bandung')->firstOrFail();

        $response = $this->post('/register/vendor', [
            '_form_type' => 'vendor',
            'username' => 'apotek_harapan',
            'owner_name' => 'Rina Sari',
            'email' => 'rina@harapan.test',
            'contact_no' => '081322446688',
            'password' => 'VendorPass123!',
            'password_confirmation' => 'VendorPass123!',
            'shop_name' => 'Apotek Harapan Medika',
            'city_id' => $bandung->id,
            'shop_address' => 'Jl. Asia Afrika No. 88',
            'shop_description' => 'Menjual peralatan diagnostik dan perlengkapan P3K resmi.',
            'bank_name' => 'BCA',
            'bank_account_no' => '8880011223',
        ]);

        $response->assertRedirect('/login');

        $user = User::query()->where('username', 'apotek_harapan')->firstOrFail();
        $this->assertSame(User::ROLE_VENDOR, $user->role);

        $shop = Shop::query()->where('owner_user_id', $user->id)->firstOrFail();
        $this->assertSame(Shop::STATUS_PENDING, $shop->status);
        $this->assertSame('Apotek Harapan Medika', $shop->name);
    }

    public function test_single_login_redirects_automatically_by_role(): void
    {
        // Admin (by email, case-insensitive)
        $this->post('/login', ['user_id' => 'ADMIN@MEDIF.IN', 'password' => $this->demoPassword])
            ->assertRedirect('/admin/dashboard');
        $this->post('/logout')->assertRedirect('/');

        // Approved vendor
        $this->post('/login', ['user_id' => 'vendor_sby', 'password' => $this->demoPassword])
            ->assertRedirect('/vendor/dashboard');
        $this->get('/vendor/dashboard')->assertOk()->assertSee('Prima Medika Surabaya');
        $this->post('/logout')->assertRedirect('/');

        // Pending vendor redirected to status page and blocked from full vendor dashboard
        $this->post('/login', ['user_id' => 'vendor_pending', 'password' => $this->demoPassword])
            ->assertRedirect('/vendor/status');
        $this->get('/vendor/dashboard')->assertRedirect('/vendor/status');
        $this->get('/vendor/status')->assertOk()->assertSee('Medika Nusantara Jakarta');
        $this->post('/logout')->assertRedirect('/');

        // Buyer
        $this->post('/login', ['user_id' => 'buyer_sby', 'password' => $this->demoPassword])
            ->assertRedirect('/');
    }

    public function test_login_records_failed_attempt_and_applies_rate_limit(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->from('/login')->post('/login', [
                'user_id' => 'buyer_sby',
                'password' => 'wrong-password',
            ])->assertRedirect('/login')->assertSessionHasErrors('user_id');
        }

        $this->assertGreaterThanOrEqual(5, AuditLog::query()->where('action', 'login_failed')->count());

        $sixth = $this->from('/login')->post('/login', [
            'user_id' => 'buyer_sby',
            'password' => $this->demoPassword,
        ]);
        $sixth->assertRedirect('/login')->assertSessionHasErrors('user_id');
        $this->assertGuest();
    }

    public function test_rbac_blocks_cross_role_access(): void
    {
        $buyer = User::query()->where('username', 'buyer_sby')->firstOrFail();
        $this->actingAs($buyer)->get('/admin/dashboard')->assertForbidden();
        $this->actingAs($buyer)->get('/vendor/dashboard')->assertForbidden();

        $vendor = User::query()->where('username', 'vendor_sby')->firstOrFail();
        $this->actingAs($vendor)->get('/admin/dashboard')->assertForbidden();
        $this->actingAs($vendor)->get('/cart')->assertForbidden();
    }

    public function test_idle_timeout_middleware_logs_out_expired_session_and_heartbeat_refreshes(): void
    {
        app(StoreSettingsService::class)->set('session_idle_minutes', 2, 'integer');
        $buyer = User::query()->where('username', 'buyer_sby')->firstOrFail();

        // Active heartbeat refreshes session
        $this->actingAs($buyer)
            ->withSession(['medifin_last_activity_at' => time() - 30])
            ->postJson('/internal/session/heartbeat')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.timeout_seconds', 120);

        // Expired session (> 120s) forces auto-logout on web route
        $this->actingAs($buyer)
            ->withSession(['medifin_last_activity_at' => time() - 180])
            ->get('/account')
            ->assertRedirect('/login');
        $this->assertGuest();

        // Expired session returns 401 SESSION_IDLE_EXPIRED on internal JSON route
        $this->actingAs($buyer)
            ->withSession(['medifin_last_activity_at' => time() - 180])
            ->postJson('/internal/session/heartbeat')
            ->assertStatus(401)
            ->assertJsonPath('error.code', 'SESSION_IDLE_EXPIRED');
    }

    public function test_demo_one_click_login_signs_in_allowlisted_accounts_when_demo_mode_enabled(): void
    {
        config()->set('medifin.demo_mode', true);

        $this->get('/login')
            ->assertOk()
            ->assertSee(route('login.demo'), false)
            ->assertDontSee($this->demoPassword);

        foreach ([
            'admin' => '/admin/dashboard',
            'vendor_sby' => '/vendor/dashboard',
            'vendor_pending' => '/vendor/status',
            'buyer_sby' => '/',
        ] as $username => $expectedPath) {
            $this->post('/login/demo', ['username' => $username])
                ->assertRedirect($expectedPath);
            $this->assertAuthenticated();
            $this->assertSame($username, auth()->user()->username);
            $this->post('/logout')->assertRedirect('/');
        }

        $this->assertGreaterThanOrEqual(4, AuditLog::query()->where('action', 'demo_login_succeeded')->count());

        // Non-allowlisted registered account is strictly rejected
        $custom = User::query()->create([
            'user_code' => 'USR-9999',
            'username' => 'custom_user',
            'name' => 'Custom User',
            'email' => 'custom@example.test',
            'password' => Hash::make('StrongPass123!'),
            'role' => User::ROLE_BUYER,
            'is_active' => true,
            'preferred_locale' => 'id',
        ]);

        $this->from('/login')
            ->post('/login/demo', ['username' => $custom->username])
            ->assertRedirect('/login')
            ->assertSessionHasErrors('username');
        $this->assertGuest();

        // Deactivated demo account cannot sign in
        User::query()->where('username', 'buyer_jogja')->update(['is_active' => false]);
        $this->from('/login')
            ->post('/login/demo', ['username' => 'buyer_jogja'])
            ->assertRedirect('/login')
            ->assertSessionHasErrors('user_id');
        $this->assertGuest();
    }

    public function test_demo_one_click_login_returns_404_when_demo_mode_disabled(): void
    {
        config()->set('medifin.demo_mode', false);

        $this->get('/login')
            ->assertOk()
            ->assertDontSee(route('login.demo'), false);

        $this->post('/login/demo', ['username' => 'admin'])
            ->assertNotFound();
        $this->assertGuest();
    }

    public function test_demo_login_stays_disabled_in_production_unless_explicitly_permitted(): void
    {
        config()->set('medifin.demo_mode', true);
        config()->set('medifin.allow_demo_in_production', false);
        app()->detectEnvironment(fn (): string => 'production');

        try {
            $this->get('/login')
                ->assertOk()
                ->assertDontSee(route('login.demo'), false);

            $this->withSession(['_token' => 'prod-csrf-token'])
                ->post('/login/demo', [
                    '_token' => 'prod-csrf-token',
                    'username' => 'admin',
                ])
                ->assertNotFound();
            $this->assertGuest();

            config()->set('medifin.allow_demo_in_production', true);
            $this->assertTrue(DemoMode::isEnabled());
        } finally {
            app()->detectEnvironment(fn (): string => 'testing');
        }
    }

    public function test_registration_and_admin_user_creation_enforce_case_insensitive_uniqueness(): void
    {
        $surabaya = City::query()->where('name', 'Surabaya')->firstOrFail();

        $this->from('/register')->post('/register/buyer', [
            '_form_type' => 'buyer',
            'username' => 'Admin',
            'email' => 'ADMIN@MEDIF.IN',
            'password' => 'StrongPass123!',
            'password_confirmation' => 'StrongPass123!',
            'date_of_birth' => '1999-08-17',
            'gender' => 'male',
            'address' => 'Jl. Ahmad Yani No. 55',
            'city_id' => $surabaya->id,
            'contact_no' => '081299887766',
        ])->assertRedirect('/register')->assertSessionHasErrors(['username', 'email']);

        $this->from('/register?type=vendor')->post('/register/vendor', [
            '_form_type' => 'vendor',
            'username' => 'Vendor_SBY',
            'owner_name' => 'Test Owner',
            'email' => 'SBY@MEDIF.IN',
            'contact_no' => '081322446688',
            'password' => 'VendorPass123!',
            'password_confirmation' => 'VendorPass123!',
            'shop_name' => 'Toko Test Duplikat',
            'city_id' => $surabaya->id,
            'shop_address' => 'Jl. Asia Afrika No. 88',
            'shop_description' => 'Menjual peralatan diagnostik medis.',
        ])->assertRedirect('/register?type=vendor')->assertSessionHasErrors(['username', 'email']);

        $admin = User::query()->where('username', 'admin')->firstOrFail();
        $this->actingAs($admin)->from('/admin/users/create')->post('/admin/users', [
            'username' => 'BUYER_SBY',
            'name' => 'Duplikat',
            'email' => 'Buyer@Medif.in',
            'password' => 'StrongPass123!',
            'role' => User::ROLE_BUYER,
            'preferred_locale' => 'id',
        ])->assertRedirect('/admin/users/create')->assertSessionHasErrors(['username', 'email']);
    }

    public function test_deactivated_user_is_immediately_logged_out_on_shared_and_internal_routes(): void
    {
        $buyer = User::query()->where('username', 'buyer_sby')->firstOrFail();
        $buyer->forceFill(['is_active' => false])->save();

        $this->actingAs($buyer)
            ->postJson('/internal/session/heartbeat')
            ->assertStatus(401)
            ->assertJsonPath('error.code', 'ACCOUNT_INACTIVE');
        $this->assertGuest();

        $this->actingAs($buyer)
            ->get('/account')
            ->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_create_admin_command_creates_administrator_and_rejects_duplicates(): void
    {
        $this->artisan('medifin:create-admin', [
            '--username' => 'sec_admin',
            '--email' => 'SecAdmin@medif.in',
            '--name' => 'Security Admin',
            '--password' => 'VeryStrongAdminPass123!',
        ])->assertExitCode(0);

        $created = User::query()->where('username', 'sec_admin')->firstOrFail();
        $this->assertSame('secadmin@medif.in', $created->email);
        $this->assertSame(User::ROLE_ADMIN, $created->role);
        $this->assertTrue($created->is_active);

        $this->artisan('medifin:create-admin', [
            '--username' => 'SEC_ADMIN',
            '--email' => 'other@medif.in',
            '--password' => 'VeryStrongAdminPass123!',
        ])->assertExitCode(1);
    }
}
