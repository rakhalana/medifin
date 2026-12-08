<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Category;
use App\Models\City;
use App\Models\Order;
use App\Models\PaymentMethod;
use App\Models\Product;
use App\Models\Shop;
use App\Models\Unit;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Mockery;
use Tests\TestCase;

class VendorPortalTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_pending_vendor_cannot_access_approved_portal_routes(): void
    {
        $pending = User::query()->where('username', 'vendor_pending')->firstOrFail();

        foreach (['/vendor/dashboard', '/vendor/products', '/vendor/orders', '/vendor/reports', '/vendor/profile'] as $url) {
            $this->actingAs($pending)->get($url)->assertRedirect('/vendor/status');
        }

        $this->actingAs($pending)->get('/vendor/status')->assertOk()->assertSee('Medika Nusantara Jakarta');
    }

    public function test_approved_vendor_can_crud_own_products_with_image_upload_and_cannot_touch_other_vendor(): void
    {
        Storage::fake('public');

        $vendorSby = User::query()->where('username', 'vendor_sby')->firstOrFail();
        $otherProduct = Product::query()->where('product_code', 'Travel-016')->firstOrFail(); // Owned by vendor_bdg
        $cat = Category::query()->firstOrFail();
        $brand = Brand::query()->firstOrFail();
        $unit = Unit::query()->firstOrFail();

        // Cross-vendor anti-IDOR
        $this->actingAs($vendorSby)->get(route('vendor.products.edit', $otherProduct))->assertForbidden();
        $this->actingAs($vendorSby)->patch(route('vendor.products.update', $otherProduct), ['name' => 'Hack'])->assertForbidden();
        $this->actingAs($vendorSby)->delete(route('vendor.products.destroy', $otherProduct))->assertForbidden();

        // Create own product with valid PNG upload
        $fakePng = UploadedFile::fake()->image('device.png', 200, 150);

        $this->actingAs($vendorSby)->post(route('vendor.products.store'), [
            'product_code' => 'DrPro-999',
            'name' => 'Timbangan Digital Medis',
            'category_id' => $cat->id,
            'brand_id' => $brand->id,
            'unit_id' => $unit->id,
            'unit_price' => 250000,
            'stock' => 15,
            'description' => 'Timbangan akurat untuk klinik.',
            'image' => $fakePng,
            'is_active' => '1',
        ])->assertRedirect(route('vendor.products.index'));

        $created = Product::query()->where('product_code', 'DrPro-999')->firstOrFail();
        $this->assertSame('public', $created->image_disk);
        $this->assertStringStartsWith('products/', $created->image_path);
        Storage::disk('public')->assertExists($created->image_path);

        // Update product
        $this->actingAs($vendorSby)->patch(route('vendor.products.update', $created), [
            'product_code' => 'DrPro-999',
            'name' => 'Timbangan Digital Pro',
            'category_id' => $cat->id,
            'brand_id' => $brand->id,
            'unit_id' => $unit->id,
            'unit_price' => 275000,
            'stock' => 10,
            'is_active' => '1',
        ])->assertRedirect(route('vendor.products.index'));

        $this->assertSame(275000, $created->fresh()->unit_price);

        // Delete (soft delete)
        $this->actingAs($vendorSby)->delete(route('vendor.products.destroy', $created))
            ->assertRedirect(route('vendor.products.index'));
        $this->assertSoftDeleted('products', ['id' => $created->id]);
    }

    public function test_vendor_shipping_transitions_lock_cancel_settle_cod_and_isolate_orders(): void
    {
        Storage::fake('local');
        Mail::fake();

        $buyer = User::query()->where('username', 'buyer_sby')->firstOrFail();
        $vendorSby = User::query()->where('username', 'vendor_sby')->firstOrFail();
        $vendorBdg = User::query()->where('username', 'vendor_bdg')->firstOrFail();
        $surabaya = City::query()->where('name', 'Surabaya')->firstOrFail();
        $shopSby = Shop::query()->where('slug', 'prima-medika-surabaya')->firstOrFail();
        $shopBdg = Shop::query()->where('slug', 'sehat-sentosa-bandung')->firstOrFail();
        $bca = PaymentMethod::query()->where('code', 'card_bca')->firstOrFail();

        $tensi = Product::query()->where('product_code', 'DrPro-012')->firstOrFail();
        $wheel = Product::query()->where('product_code', 'Travel-016')->firstOrFail();

        $this->actingAs($buyer)->post('/cart/items', ['product_id' => $tensi->id, 'quantity' => 1]);
        $this->actingAs($buyer)->post('/cart/items', ['product_id' => $wheel->id, 'quantity' => 1]);
        $this->actingAs($buyer)->post('/checkout', [
            'idempotency_key' => (string) Str::uuid(),
            'recipient_name' => 'Dimas Santoso',
            'shipping_address' => 'Jl. Darmo No. 1',
            'shipping_city_id' => $surabaya->id,
            'contact_no' => '081355001122',
            'shop_payments' => [
                $shopSby->id => ['payment_type' => 'postpaid'],
                $shopBdg->id => [
                    'payment_type' => 'prepaid',
                    'payment_method_id' => $bca->id,
                    'simulate_outcome' => 'success',
                ],
            ],
        ]);

        $orderSby = Order::query()->where('shop_id', $shopSby->id)->firstOrFail();
        $orderBdg = Order::query()->where('shop_id', $shopBdg->id)->firstOrFail();

        // Vendor SBY cannot view or update Vendor BDG's order
        $this->actingAs($vendorSby)->get(route('vendor.orders.show', $orderBdg->order_number))->assertForbidden();
        $this->actingAs($vendorSby)->patch(route('vendor.orders.status', $orderBdg->order_number), ['status' => 'processing'])->assertForbidden();

        // Vendor SBY advances COD order: cod_confirmed -> processing -> shipped -> delivered
        $this->actingAs($vendorSby)->patch(route('vendor.orders.status', $orderSby->order_number), [
            'status' => Order::STATUS_PROCESSING,
        ])->assertRedirect(route('vendor.orders.show', $orderSby->order_number));
        $this->assertSame(Order::STATUS_PROCESSING, $orderSby->fresh()->status);

        $this->actingAs($vendorSby)->patch(route('vendor.orders.status', $orderSby->order_number), [
            'status' => Order::STATUS_SHIPPED,
            'courier_name' => 'Kurir Prima',
            'tracking_number' => 'PRM-123456',
        ])->assertRedirect(route('vendor.orders.show', $orderSby->order_number));

        $orderSby->refresh();
        $this->assertSame(Order::STATUS_SHIPPED, $orderSby->status);
        $this->assertNotNull($orderSby->shipped_at);
        $this->assertSame('PRM-123456', $orderSby->tracking_number);

        // Buyer can no longer cancel after shipped
        $this->actingAs($buyer)->postJson(route('orders.cancel', $orderSby->order_number), ['cancel_reason' => 'Telat'])->assertStatus(409);

        // Delivered automatically settles COD payment to paid
        $this->actingAs($vendorSby)->patch(route('vendor.orders.status', $orderSby->order_number), [
            'status' => Order::STATUS_DELIVERED,
        ])->assertRedirect(route('vendor.orders.show', $orderSby->order_number));

        $orderSby->refresh();
        $this->assertSame(Order::STATUS_DELIVERED, $orderSby->status);
        $this->assertSame('paid', $orderSby->payment->status);
        $this->assertNotNull($orderSby->payment->paid_at);

        // Backward transition rejected
        $this->actingAs($vendorSby)->from(route('vendor.orders.show', $orderSby->order_number))
            ->patch(route('vendor.orders.status', $orderSby->order_number), ['status' => Order::STATUS_PROCESSING])
            ->assertSessionHas('danger');

        // Vendor monthly report & CSV export work and include only own order
        $month = now()->format('Y-m');
        $this->actingAs($vendorSby)->get(route('vendor.reports.index', ['month' => $month]))
            ->assertOk()
            ->assertSee($orderSby->order_number)
            ->assertDontSee($orderBdg->order_number);

        $csv = $this->actingAs($vendorSby)->get(route('vendor.reports.csv', ['month' => $month]));
        $csv->assertOk()->assertHeader('Content-Type', 'text/csv; charset=UTF-8');
        $this->assertStringContainsString($orderSby->order_number, $csv->getContent());
        $this->assertStringNotContainsString($orderBdg->order_number, $csv->getContent());

        // Vendor BDG can update own shop profile
        $this->actingAs($vendorBdg)->patch(route('vendor.profile.update'), [
            'name' => 'Sehat Sentosa Bandung Pro',
            'city_id' => $shopBdg->city_id,
            'address' => $shopBdg->address,
            'description' => 'Distributor resmi alat mobilitas pasien dan terapi pernapasan.',
            'bank_name' => 'Bank Mandiri',
            'bank_account_no' => '0987654321',
        ])->assertRedirect(route('vendor.profile.edit'));

        $this->assertSame('Sehat Sentosa Bandung Pro', $shopBdg->fresh()->name);
    }

    public function test_vendor_product_upload_fails_cleanly_when_storage_write_fails(): void
    {
        $failingDisk = Mockery::mock(FilesystemAdapter::class);
        $failingDisk->shouldReceive('put')->once()->andReturn(false);
        Storage::shouldReceive('disk')->with('public')->andReturn($failingDisk);

        $vendorSby = User::query()->where('username', 'vendor_sby')->firstOrFail();
        $cat = Category::query()->firstOrFail();
        $brand = Brand::query()->firstOrFail();
        $unit = Unit::query()->firstOrFail();

        $this->actingAs($vendorSby)
            ->from(route('vendor.products.create'))
            ->post(route('vendor.products.store'), [
                'product_code' => 'DrPro-FAIL',
                'name' => 'Produk Gagal Simpan Gambar',
                'category_id' => $cat->id,
                'brand_id' => $brand->id,
                'unit_id' => $unit->id,
                'unit_price' => 150000,
                'stock' => 5,
                'image' => UploadedFile::fake()->image('device.png', 100, 100),
                'is_active' => '1',
            ])
            ->assertRedirect(route('vendor.products.create'))
            ->assertSessionHasErrors('image');

        $this->assertDatabaseMissing('products', ['product_code' => 'DrPro-FAIL']);
    }
}
