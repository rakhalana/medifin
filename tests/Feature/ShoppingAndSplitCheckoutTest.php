<?php

namespace Tests\Feature;

use App\Mail\OrderReportsMailable;
use App\Models\CheckoutGroup;
use App\Models\City;
use App\Models\Order;
use App\Models\PaymentMethod;
use App\Models\Product;
use App\Models\Shop;
use App\Models\User;
use App\Modules\Report\PdfReportService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Mockery;
use RuntimeException;
use Tests\TestCase;

class ShoppingAndSplitCheckoutTest extends TestCase
{
    use RefreshDatabase;

    private string $demoPassword;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->demoPassword = (string) config('medifin.demo_default_password', 'MedifinDemo!2026');
    }

    public function test_visitor_can_view_product_detail_but_is_redirected_on_cart_and_buy(): void
    {
        $tensi = Product::query()->where('product_code', 'DrPro-012')->firstOrFail();

        $this->get('/products/DrPro-012')
            ->assertOk()
            ->assertSee('Tensimeter Digital')
            ->assertSee('Rp 180.000')
            ->assertSee('Rp 19.800') // 11% VAT of 180.000
            ->assertSee('Rp 199.800');

        // Locked cart redirects guest to login
        $this->get('/cart')->assertRedirect('/login');

        // Clicking Buy as guest saves pending item and auto-adds after buyer login
        $this->post('/cart/items', ['product_id' => $tensi->id, 'quantity' => 2])
            ->assertRedirect('/login');

        $this->post('/login', [
            'user_id' => 'buyer_sby',
            'password' => $this->demoPassword,
        ])->assertRedirect('/cart');

        $this->get('/cart')
            ->assertOk()
            ->assertSee('DrPro-012')
            ->assertSee('Rp 360.000');
    }

    public function test_multi_vendor_cart_totals_and_split_checkout_with_pdf_and_email(): void
    {
        Storage::fake('local');
        Mail::fake();

        $buyer = User::query()->where('username', 'buyer_sby')->firstOrFail();
        $surabaya = City::query()->where('name', 'Surabaya')->firstOrFail();
        $shopSby = Shop::query()->where('slug', 'prima-medika-surabaya')->firstOrFail();
        $shopBdg = Shop::query()->where('slug', 'sehat-sentosa-bandung')->firstOrFail();
        $bca = PaymentMethod::query()->where('code', 'card_bca')->firstOrFail();

        $tensi = Product::query()->where('product_code', 'DrPro-012')->firstOrFail(); // 180.000 (SBY)
        $thermo = Product::query()->where('product_code', 'DrPro-007')->firstOrFail(); // 20.000 (SBY)
        $wheel = Product::query()->where('product_code', 'Travel-016')->firstOrFail(); // 1.300.000 (BDG)

        $tensiInitial = $tensi->stock;
        $thermoInitial = $thermo->stock;
        $wheelInitial = $wheel->stock;

        $this->actingAs($buyer)->post('/cart/items', ['product_id' => $tensi->id, 'quantity' => 1])->assertRedirect('/cart');
        $this->actingAs($buyer)->post('/cart/items', ['product_id' => $thermo->id, 'quantity' => 2])->assertRedirect('/cart');
        $this->actingAs($buyer)->post('/cart/items', ['product_id' => $wheel->id, 'quantity' => 1])->assertRedirect('/cart');

        // Exact brief figures + 11% exclusive VAT:
        // SBY = 220.000 + 24.200 = 244.200
        // BDG = 1.300.000 + 143.000 = 1.443.000
        // Total = 1.520.000 + 167.200 = 1.687.200
        $this->actingAs($buyer)->get('/cart')
            ->assertOk()
            ->assertSee('Prima Medika Surabaya')
            ->assertSee('Sehat Sentosa Bandung')
            ->assertSee('Rp 1.520.000')
            ->assertSee('Rp 167.200')
            ->assertSee('Rp 1.687.200');

        $idempotencyKey = (string) Str::uuid();
        $payload = [
            'idempotency_key' => $idempotencyKey,
            'recipient_name' => 'Dimas Santoso',
            'shipping_address' => 'Jl. Raya Darmo Permai No. 19',
            'shipping_city_id' => $surabaya->id,
            'contact_no' => '081355001122',
            'shop_payments' => [
                $shopSby->id => [
                    'payment_type' => 'postpaid', // Surabaya == Surabaya -> COD eligible
                ],
                $shopBdg->id => [
                    'payment_type' => 'prepaid',
                    'payment_method_id' => $bca->id,
                    'card_last4' => '4242',
                    'simulate_outcome' => 'success',
                ],
            ],
        ];

        $response = $this->actingAs($buyer)->post('/checkout', $payload);
        $group = CheckoutGroup::query()->where('idempotency_key', $idempotencyKey)->firstOrFail();

        $response->assertRedirect(route('checkout.success', $group->group_code));

        $this->assertSame(1520000, $group->total_subtotal);
        $this->assertSame(167200, $group->total_tax);
        $this->assertSame(1687200, $group->total_grand);

        $orders = $group->orders()->with(['items', 'payment', 'report'])->get()->keyBy('shop_id');
        $this->assertCount(2, $orders);

        /** @var Order $orderSby */
        $orderSby = $orders->get($shopSby->id);
        $this->assertSame(Order::PAYMENT_POSTPAID, $orderSby->payment_type);
        $this->assertSame(Order::STATUS_COD_CONFIRMED, $orderSby->status);
        $this->assertSame(220000, $orderSby->subtotal_amount);
        $this->assertSame(24200, $orderSby->tax_amount);
        $this->assertSame(244200, $orderSby->grand_total);
        $this->assertSame('sent', $orderSby->report->email_status);
        Storage::disk('local')->assertExists($orderSby->report->pdf_path);

        /** @var Order $orderBdg */
        $orderBdg = $orders->get($shopBdg->id);
        $this->assertSame(Order::PAYMENT_PREPAID, $orderBdg->payment_type);
        $this->assertSame(Order::STATUS_PAID, $orderBdg->status);
        $this->assertSame(1300000, $orderBdg->subtotal_amount);
        $this->assertSame(143000, $orderBdg->tax_amount);
        $this->assertSame(1443000, $orderBdg->grand_total);
        $this->assertSame('4242', $orderBdg->payment->card_last4);
        $this->assertSame('sent', $orderBdg->report->email_status);
        Storage::disk('local')->assertExists($orderBdg->report->pdf_path);

        // Stocks decremented atomically
        $this->assertSame($tensiInitial - 1, $tensi->fresh()->stock);
        $this->assertSame($thermoInitial - 2, $thermo->fresh()->stock);
        $this->assertSame($wheelInitial - 1, $wheel->fresh()->stock);

        // Cart cleared
        $this->assertDatabaseCount('cart_items', 0);

        // 1 combined email with 2 PDF attachments
        Mail::assertSent(OrderReportsMailable::class, function (OrderReportsMailable $mail) use ($buyer): bool {
            return $mail->hasTo($buyer->email) && count($mail->pdfAttachments) === 2;
        });

        // Re-submitting identical idempotency key does NOT create duplicate orders or deduct stock again
        $this->actingAs($buyer)->post('/checkout', $payload)
            ->assertRedirect(route('checkout.success', $group->group_code));
        $this->assertSame(2, Order::query()->count());
        $this->assertSame($tensiInitial - 1, $tensi->fresh()->stock);

        // Owner can download valid PDF bytes
        $pdfRes = $this->actingAs($buyer)->get(route('orders.report.download', $orderSby->order_number));
        $pdfRes->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-', $pdfRes->getContent());

        // Another buyer CANNOT view, download PDF, cancel, or resend (anti-IDOR)
        $otherBuyer = User::query()->where('username', 'buyer_jogja')->firstOrFail();
        $this->actingAs($otherBuyer)->get(route('orders.show', $orderSby->order_number))->assertForbidden();
        $this->actingAs($otherBuyer)->get(route('orders.report.download', $orderSby->order_number))->assertForbidden();
        $this->actingAs($otherBuyer)->post(route('orders.cancel', $orderSby->order_number), ['cancel_reason' => 'Test'])->assertForbidden();
        $this->actingAs($otherBuyer)->post(route('orders.report.resend', $orderSby->order_number))->assertForbidden();
    }

    public function test_forced_cod_across_different_cities_is_rejected_by_server(): void
    {
        $buyer = User::query()->where('username', 'buyer_sby')->firstOrFail();
        $surabaya = City::query()->where('name', 'Surabaya')->firstOrFail();
        $bandung = City::query()->where('name', 'Bandung')->firstOrFail();
        $shopBdg = Shop::query()->where('slug', 'sehat-sentosa-bandung')->firstOrFail();
        $wheel = Product::query()->where('product_code', 'Travel-016')->firstOrFail();
        $initialStock = $wheel->stock;

        $this->actingAs($buyer)->post('/cart/items', ['product_id' => $wheel->id, 'quantity' => 1]);

        // Dynamic COD check JSON returns false for Surabaya, true for Bandung
        $this->actingAs($buyer)
            ->postJson('/internal/checkout/cod-check', ['shipping_city_id' => $surabaya->id])
            ->assertOk()
            ->assertJsonPath("data.shops.{$shopBdg->id}.cod_eligible", false);

        $this->actingAs($buyer)
            ->postJson('/internal/checkout/cod-check', ['shipping_city_id' => $bandung->id])
            ->assertOk()
            ->assertJsonPath("data.shops.{$shopBdg->id}.cod_eligible", true);

        // Forced POST with postpaid for Bandung shop while shipping to Surabaya must fail
        $this->actingAs($buyer)->from('/checkout')->post('/checkout', [
            'idempotency_key' => (string) Str::uuid(),
            'recipient_name' => 'Dimas Santoso',
            'shipping_address' => 'Jl. Darmo No. 1',
            'shipping_city_id' => $surabaya->id,
            'contact_no' => '081355001122',
            'shop_payments' => [
                $shopBdg->id => ['payment_type' => 'postpaid'],
            ],
        ])->assertRedirect('/checkout')->assertSessionHas('danger');

        $this->assertSame(0, Order::query()->count());
        $this->assertSame($initialStock, $wheel->fresh()->stock);
    }

    public function test_simulated_prepaid_failure_rolls_back_entire_split_checkout(): void
    {
        $buyer = User::query()->where('username', 'buyer_sby')->firstOrFail();
        $surabaya = City::query()->where('name', 'Surabaya')->firstOrFail();
        $shopSby = Shop::query()->where('slug', 'prima-medika-surabaya')->firstOrFail();
        $shopBdg = Shop::query()->where('slug', 'sehat-sentosa-bandung')->firstOrFail();
        $bca = PaymentMethod::query()->where('code', 'card_bca')->firstOrFail();

        $tensi = Product::query()->where('product_code', 'DrPro-012')->firstOrFail();
        $wheel = Product::query()->where('product_code', 'Travel-016')->firstOrFail();
        $tensiInitial = $tensi->stock;
        $wheelInitial = $wheel->stock;

        $this->actingAs($buyer)->post('/cart/items', ['product_id' => $tensi->id, 'quantity' => 1]);
        $this->actingAs($buyer)->post('/cart/items', ['product_id' => $wheel->id, 'quantity' => 1]);

        $this->actingAs($buyer)->from('/checkout')->post('/checkout', [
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
                    'simulate_outcome' => 'failed',
                ],
            ],
        ])->assertRedirect('/checkout')->assertSessionHas('danger');

        $this->assertSame(0, CheckoutGroup::query()->count());
        $this->assertSame(0, Order::query()->count());
        $this->assertSame($tensiInitial, $tensi->fresh()->stock);
        $this->assertSame($wheelInitial, $wheel->fresh()->stock);
        $this->assertDatabaseCount('cart_items', 2);
    }

    public function test_buyer_can_cancel_before_shipment_and_is_blocked_after_shipped(): void
    {
        Storage::fake('local');
        Mail::fake();

        $buyer = User::query()->where('username', 'buyer_sby')->firstOrFail();
        $surabaya = City::query()->where('name', 'Surabaya')->firstOrFail();
        $shopSby = Shop::query()->where('slug', 'prima-medika-surabaya')->firstOrFail();
        $tensi = Product::query()->where('product_code', 'DrPro-012')->firstOrFail();
        $initialStock = $tensi->stock;

        $this->actingAs($buyer)->post('/cart/items', ['product_id' => $tensi->id, 'quantity' => 3]);
        $this->actingAs($buyer)->post('/checkout', [
            'idempotency_key' => (string) Str::uuid(),
            'recipient_name' => 'Dimas Santoso',
            'shipping_address' => 'Jl. Darmo No. 1',
            'shipping_city_id' => $surabaya->id,
            'contact_no' => '081355001122',
            'shop_payments' => [
                $shopSby->id => ['payment_type' => 'postpaid'],
            ],
        ]);

        $order = Order::query()->firstOrFail();
        $this->assertSame($initialStock - 3, $tensi->fresh()->stock);

        // Cancel before shipment restores stock
        $this->actingAs($buyer)
            ->post(route('orders.cancel', $order->order_number), ['cancel_reason' => 'Ingin ubah alamat kirim'])
            ->assertRedirect(route('orders.show', $order->order_number));

        $this->assertSame(Order::STATUS_CANCELLED, $order->fresh()->status);
        $this->assertSame('cancelled', $order->fresh()->payment->status);
        $this->assertSame($initialStock, $tensi->fresh()->stock);

        // Second order marked shipped cannot be cancelled
        $this->actingAs($buyer)->post('/cart/items', ['product_id' => $tensi->id, 'quantity' => 1]);
        $this->actingAs($buyer)->post('/checkout', [
            'idempotency_key' => (string) Str::uuid(),
            'recipient_name' => 'Dimas Santoso',
            'shipping_address' => 'Jl. Darmo No. 1',
            'shipping_city_id' => $surabaya->id,
            'contact_no' => '081355001122',
            'shop_payments' => [
                $shopSby->id => ['payment_type' => 'postpaid'],
            ],
        ]);

        $shippedOrder = Order::query()->latest('id')->firstOrFail();
        $shippedOrder->forceFill(['status' => Order::STATUS_SHIPPED, 'shipped_at' => now()])->save();

        $this->actingAs($buyer)
            ->postJson(route('orders.cancel', $shippedOrder->order_number), ['cancel_reason' => 'Terlambat'])
            ->assertStatus(409);

        $this->assertSame(Order::STATUS_SHIPPED, $shippedOrder->fresh()->status);
        $this->assertSame($initialStock - 1, $tensi->fresh()->stock);
    }

    public function test_email_delivery_failure_does_not_cancel_order_and_pdf_remains_downloadable(): void
    {
        Storage::fake('local');
        Mail::shouldReceive('to')->once()->andThrow(new RuntimeException('Simulated Brevo API outage'));

        $buyer = User::query()->where('username', 'buyer_sby')->firstOrFail();
        $surabaya = City::query()->where('name', 'Surabaya')->firstOrFail();
        $shopSby = Shop::query()->where('slug', 'prima-medika-surabaya')->firstOrFail();
        $tensi = Product::query()->where('product_code', 'DrPro-012')->firstOrFail();

        $this->actingAs($buyer)->post('/cart/items', ['product_id' => $tensi->id, 'quantity' => 1]);
        $this->actingAs($buyer)->post('/checkout', [
            'idempotency_key' => (string) Str::uuid(),
            'recipient_name' => 'Dimas Santoso',
            'shipping_address' => 'Jl. Darmo No. 1',
            'shipping_city_id' => $surabaya->id,
            'contact_no' => '081355001122',
            'shop_payments' => [
                $shopSby->id => ['payment_type' => 'postpaid'],
            ],
        ])->assertSessionHas('warning');

        $order = Order::query()->with('report')->firstOrFail();
        $this->assertSame('failed', $order->report->email_status);
        $this->assertSame(1, $order->report->email_attempts);

        $pdfRes = $this->actingAs($buyer)->get(route('orders.report.download', $order->order_number));
        $pdfRes->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-', $pdfRes->getContent());
    }

    public function test_disabled_cod_payment_method_blocks_postpaid_eligibility_and_checkout(): void
    {
        $buyer = User::query()->where('username', 'buyer_sby')->firstOrFail();
        $surabaya = City::query()->where('name', 'Surabaya')->firstOrFail();
        $shopSby = Shop::query()->where('slug', 'prima-medika-surabaya')->firstOrFail();
        $tensi = Product::query()->where('product_code', 'DrPro-012')->firstOrFail();

        PaymentMethod::query()->where('type', PaymentMethod::TYPE_POSTPAID_COD)->update(['is_active' => false]);

        $this->actingAs($buyer)->post('/cart/items', ['product_id' => $tensi->id, 'quantity' => 1]);

        $this->actingAs($buyer)
            ->postJson('/internal/checkout/cod-check', ['shipping_city_id' => $surabaya->id])
            ->assertOk()
            ->assertJsonPath("data.shops.{$shopSby->id}.cod_eligible", false);

        $this->actingAs($buyer)->from('/checkout')->post('/checkout', [
            'idempotency_key' => (string) Str::uuid(),
            'recipient_name' => 'Dimas Santoso',
            'shipping_address' => 'Jl. Darmo No. 1',
            'shipping_city_id' => $surabaya->id,
            'contact_no' => '081355001122',
            'shop_payments' => [
                $shopSby->id => ['payment_type' => 'postpaid'],
            ],
        ])->assertRedirect('/checkout')->assertSessionHas('danger');

        $this->assertSame(0, Order::query()->count());
    }

    public function test_pdf_service_returns_valid_pdf_bytes_even_when_storage_put_fails(): void
    {
        Mail::fake();

        $failingDisk = Mockery::mock(FilesystemAdapter::class);
        $failingDisk->shouldReceive('put')->andReturn(false);
        $failingDisk->shouldReceive('exists')->andReturn(false);
        Storage::shouldReceive('disk')->with('local')->andReturn($failingDisk);

        $buyer = User::query()->where('username', 'buyer_sby')->firstOrFail();
        $surabaya = City::query()->where('name', 'Surabaya')->firstOrFail();
        $shopSby = Shop::query()->where('slug', 'prima-medika-surabaya')->firstOrFail();
        $tensi = Product::query()->where('product_code', 'DrPro-012')->firstOrFail();

        $this->actingAs($buyer)->post('/cart/items', ['product_id' => $tensi->id, 'quantity' => 1]);
        $this->actingAs($buyer)->post('/checkout', [
            'idempotency_key' => (string) Str::uuid(),
            'recipient_name' => 'Dimas Santoso',
            'shipping_address' => 'Jl. Darmo No. 1',
            'shipping_city_id' => $surabaya->id,
            'contact_no' => '081355001122',
            'shop_payments' => [
                $shopSby->id => ['payment_type' => 'postpaid'],
            ],
        ]);

        $order = Order::query()->with('report')->firstOrFail();
        $bytes = app(PdfReportService::class)->getPdfBytes($order);

        $this->assertStringStartsWith('%PDF-', $bytes);
    }
}
