<?php

namespace App\Modules\Checkout;

use App\Exceptions\CodCityMismatchException;
use App\Exceptions\DomainException;
use App\Exceptions\InsufficientStockException;
use App\Exceptions\PaymentSimulationFailedException;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\CheckoutGroup;
use App\Models\City;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\PaymentMethod;
use App\Models\Product;
use App\Models\User;
use App\Modules\Audit\AuditLogger;
use App\Modules\Payment\Contracts\PaymentGatewayInterface;
use App\Modules\Report\OrderCheckoutMailService;
use App\Modules\Settings\StoreSettingsService;
use App\Support\DemoMode;
use App\Support\Money;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

/**
 * Executes atomic multi-vendor split checkout inside a PostgreSQL transaction.
 *
 * Guarantees:
 * - Idempotency via `idempotency_key` (prevents duplicate orders on double-submit).
 * - Deadlock-free pessimistic stock locking (`SELECT ... FOR UPDATE ORDER BY id`).
 * - Authoritative server-side COD city check per vendor shop.
 * - Independent tax-exclusive VAT (+11% default) calculation and immutable snapshots.
 * - PDF generation & email delivery occur AFTER commit so email outages never rollback orders.
 */
class SplitOrderCheckoutService
{
    public function __construct(
        private readonly StoreSettingsService $settings,
        private readonly CodEligibilityService $codEligibility,
        private readonly PaymentGatewayInterface $paymentGateway,
        private readonly OrderCheckoutMailService $mailService,
        private readonly AuditLogger $audit,
    ) {}

    /**
     * Execute split checkout and trigger post-commit PDF report generation + email.
     *
     * @param  array{
     *   idempotency_key: string,
     *   recipient_name: string,
     *   shipping_address: string,
     *   shipping_city_id: int,
     *   contact_no: string,
     *   shop_payments: array<int|string, array<string, mixed>>
     * }  $payload
     * @return array{group: CheckoutGroup, email_sent: bool, duplicate: bool}
     */
    public function execute(User $buyer, array $payload): array
    {
        $idempotencyKey = trim($payload['idempotency_key']);

        $existingResult = $this->findExistingIdempotentResult($idempotencyKey, $buyer->id);
        if ($existingResult !== null) {
            return $existingResult;
        }

        $shippingCity = City::query()
            ->where('id', (int) $payload['shipping_city_id'])
            ->where('is_active', true)
            ->first();

        if ($shippingCity === null) {
            throw new DomainException(__('app.errors.invalid_city'), 'INVALID_CITY', 422);
        }

        $taxRate = $this->settings->taxRatePercent();
        $locale = in_array(app()->getLocale(), ['id', 'en'], true) ? app()->getLocale() : 'id';

        try {
            /** @var CheckoutGroup $group */
            $group = DB::transaction(function () use ($buyer, $payload, $shippingCity, $idempotencyKey, $taxRate, $locale): CheckoutGroup {
                $cart = Cart::query()->where('user_id', $buyer->id)->first();
                if ($cart === null) {
                    throw new DomainException(__('app.errors.cart_empty'), 'CART_EMPTY', 422);
                }

                /** @var Collection<int, CartItem> $selectedItems */
                $selectedItems = CartItem::query()
                    ->where('cart_id', $cart->id)
                    ->where('is_selected', true)
                    ->orderBy('product_id')
                    ->get();

                if ($selectedItems->isEmpty()) {
                    throw new DomainException(__('app.errors.no_selected_items'), 'NO_SELECTED_ITEMS', 422);
                }

                // Lock products in deterministic ID order to avoid deadlocks under concurrency
                $productIds = $selectedItems->pluck('product_id')->unique()->sort()->values()->all();
                /** @var Collection<int, Product> $lockedProducts */
                $lockedProducts = Product::query()
                    ->whereIn('id', $productIds)
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->with(['shop.city', 'brand', 'unit', 'category'])
                    ->get()
                    ->keyBy('id');

                foreach ($selectedItems as $cartItem) {
                    $product = $lockedProducts->get($cartItem->product_id);
                    if (
                        $product === null
                        || ! $product->is_active
                        || ! $product->shop?->isApproved()
                        || ! $product->category?->is_active
                    ) {
                        throw new DomainException(__('app.errors.product_unavailable'), 'PRODUCT_UNAVAILABLE', 422);
                    }

                    if ($product->stock < $cartItem->quantity) {
                        throw new InsufficientStockException($product->name, $product->stock);
                    }
                }

                $groupedByShop = $selectedItems->groupBy(
                    fn (CartItem $ci): int => (int) $lockedProducts->get($ci->product_id)->shop_id
                );

                $paymentMethods = PaymentMethod::query()->where('is_active', true)->get()->keyBy('id');
                $codMethod = $paymentMethods->firstWhere('type', PaymentMethod::TYPE_POSTPAID_COD);

                $groupCode = 'CHK-'.now()->format('Ymd').'-'.strtoupper(Str::random(6));
                $checkoutGroup = CheckoutGroup::query()->create([
                    'group_code' => $groupCode,
                    'user_id' => $buyer->id,
                    'idempotency_key' => $idempotencyKey,
                    'total_subtotal' => 0,
                    'total_tax' => 0,
                    'total_grand' => 0,
                ]);

                $combinedSubtotal = 0;
                $combinedTax = 0;
                $combinedGrand = 0;
                $seq = 1;

                foreach ($groupedByShop as $shopId => $shopCartItems) {
                    $shop = $lockedProducts->get($shopCartItems->first()->product_id)->shop;
                    $shopPayInput = $payload['shop_payments'][$shopId]
                        ?? $payload['shop_payments'][(string) $shopId]
                        ?? null;

                    if (! is_array($shopPayInput)) {
                        throw new DomainException(
                            __('app.errors.payment_method_required', ['shop' => $shop->name]),
                            'PAYMENT_METHOD_REQUIRED',
                            422
                        );
                    }

                    $paymentType = (string) ($shopPayInput['payment_type'] ?? '');
                    if (! in_array($paymentType, [Order::PAYMENT_PREPAID, Order::PAYMENT_POSTPAID], true)) {
                        throw new DomainException(
                            __('app.errors.payment_method_required', ['shop' => $shop->name]),
                            'INVALID_PAYMENT_TYPE',
                            422
                        );
                    }

                    if ($paymentType === Order::PAYMENT_POSTPAID) {
                        if ($codMethod === null) {
                            throw new DomainException(__('app.errors.cod_disabled'), 'COD_DISABLED', 422);
                        }

                        if (! $this->codEligibility->isEligible($shop->city_id, $shippingCity->id)) {
                            throw new CodCityMismatchException($shop->name, $shop->city->name, $shippingCity->name);
                        }
                    }

                    $shopSubtotal = 0;
                    foreach ($shopCartItems as $ci) {
                        $product = $lockedProducts->get($ci->product_id);
                        $shopSubtotal += $product->unit_price * $ci->quantity;
                    }

                    $shopTax = Money::calculateTax($shopSubtotal, $taxRate);
                    $shopGrand = $shopSubtotal + $shopTax;
                    $orderNumber = sprintf('ORD-%s-%s-%02d', now()->format('Ymd'), strtoupper(Str::random(5)), $seq++);

                    $orderStatus = Order::STATUS_COD_CONFIRMED;
                    $paymentStatus = 'pending_cod';
                    $paymentMethodId = $codMethod?->id;
                    $bankName = null;
                    $paypalId = null;
                    $cardLast4 = null;
                    $referenceCode = 'COD-'.strtoupper(Str::random(8));
                    $paidAt = null;
                    $provider = 'cod';

                    if ($paymentType === Order::PAYMENT_PREPAID) {
                        $methodId = (int) ($shopPayInput['payment_method_id'] ?? 0);
                        /** @var PaymentMethod|null $method */
                        $method = $paymentMethods->get($methodId);

                        if ($method === null || ! in_array($method->type, [PaymentMethod::TYPE_PREPAID_CARD, PaymentMethod::TYPE_PREPAID_PAYPAL], true)) {
                            throw new DomainException(
                                __('app.errors.payment_method_required', ['shop' => $shop->name]),
                                'INVALID_PREPAID_METHOD',
                                422
                            );
                        }

                        $resolvedPaypal = trim((string) ($shopPayInput['paypal_id'] ?? $buyer->paypal_id ?? ''));
                        if ($method->type === PaymentMethod::TYPE_PREPAID_PAYPAL && $resolvedPaypal === '') {
                            throw new DomainException(
                                __('app.errors.paypal_required', ['shop' => $shop->name]),
                                'PAYPAL_ID_REQUIRED',
                                422
                            );
                        }

                        $simulateOutcome = DemoMode::isEnabled()
                            ? (string) ($shopPayInput['simulate_outcome'] ?? 'success')
                            : 'success';

                        $chargeResult = $this->paymentGateway->charge($shopGrand, $orderNumber, [
                            'bank_name' => $method->bank_name ?: $method->name,
                            'paypal_id' => $method->type === PaymentMethod::TYPE_PREPAID_PAYPAL ? $resolvedPaypal : ($buyer->paypal_id ?: null),
                            'card_last4' => $shopPayInput['card_last4'] ?? null,
                            'simulate_outcome' => $simulateOutcome,
                        ]);

                        if (! $chargeResult->successful) {
                            throw new PaymentSimulationFailedException($shop->name);
                        }

                        $orderStatus = Order::STATUS_PAID;
                        $paymentStatus = 'paid';
                        $paymentMethodId = $method->id;
                        $bankName = $chargeResult->bankName;
                        $paypalId = $chargeResult->paypalId;
                        $cardLast4 = $chargeResult->cardLast4;
                        $referenceCode = $chargeResult->referenceCode;
                        $paidAt = now();
                        $provider = $chargeResult->provider;
                    }

                    $order = Order::query()->create([
                        'checkout_group_id' => $checkoutGroup->id,
                        'order_number' => $orderNumber,
                        'user_id' => $buyer->id,
                        'shop_id' => $shop->id,
                        'payment_type' => $paymentType,
                        'status' => $orderStatus,
                        'tax_rate_percent' => $taxRate,
                        'subtotal_amount' => $shopSubtotal,
                        'tax_amount' => $shopTax,
                        'grand_total' => $shopGrand,
                        'locale' => $locale,
                        'snapshot_user_code' => $buyer->user_code,
                        'snapshot_name' => trim($payload['recipient_name']),
                        'snapshot_address' => trim($payload['shipping_address']),
                        'snapshot_city_id' => $shippingCity->id,
                        'snapshot_city_name' => $shippingCity->name,
                        'snapshot_phone' => trim($payload['contact_no']),
                        'snapshot_shop_name' => $shop->name,
                        'snapshot_shop_city' => $shop->city->name,
                    ]);

                    foreach ($shopCartItems as $ci) {
                        $product = $lockedProducts->get($ci->product_id);
                        OrderItem::query()->create([
                            'order_id' => $order->id,
                            'product_id' => $product->id,
                            'snapshot_product_code' => $product->product_code,
                            'snapshot_product_name' => $product->name,
                            'snapshot_brand_name' => $product->brand->name,
                            'snapshot_unit_name' => $product->unit->name,
                            'snapshot_unit_price' => $product->unit_price,
                            'quantity' => $ci->quantity,
                            'line_total' => $product->unit_price * $ci->quantity,
                        ]);

                        $product->decrement('stock', $ci->quantity);
                    }

                    Payment::query()->create([
                        'order_id' => $order->id,
                        'payment_method_id' => $paymentMethodId,
                        'provider' => $provider,
                        'status' => $paymentStatus,
                        'amount' => $shopGrand,
                        'bank_name' => $bankName,
                        'paypal_id' => $paypalId,
                        'card_last4' => $cardLast4,
                        'reference_code' => $referenceCode,
                        'paid_at' => $paidAt,
                    ]);

                    $combinedSubtotal += $shopSubtotal;
                    $combinedTax += $shopTax;
                    $combinedGrand += $shopGrand;
                }

                $checkoutGroup->forceFill([
                    'total_subtotal' => $combinedSubtotal,
                    'total_tax' => $combinedTax,
                    'total_grand' => $combinedGrand,
                ])->save();

                CartItem::query()->whereIn('id', $selectedItems->pluck('id')->all())->delete();

                return $checkoutGroup;
            });
        } catch (UniqueConstraintViolationException $e) {
            $raceResult = $this->findExistingIdempotentResult($idempotencyKey, $buyer->id);
            if ($raceResult !== null) {
                return $raceResult;
            }

            throw $e;
        }

        $emailSent = false;
        try {
            $emailSent = $this->mailService->generateAndSendForGroup($group, $buyer, $locale);
        } catch (Throwable $e) {
            Log::warning('Post-commit PDF generation or email dispatch failed', [
                'checkout_group' => $group->group_code,
                'error' => Str::limit($e->getMessage(), 200),
            ]);
        }

        $group->load(['orders.items', 'orders.payment', 'orders.report']);

        $this->audit->record(
            action: 'checkout_completed',
            actorUserId: $buyer->id,
            entityType: 'checkout_group',
            entityId: $group->id,
            newValues: [
                'group_code' => $group->group_code,
                'order_count' => $group->orders->count(),
                'total_grand' => $group->total_grand,
                'email_sent' => $emailSent,
            ],
        );

        return [
            'group' => $group,
            'email_sent' => $emailSent,
            'duplicate' => false,
        ];
    }

    /**
     * Resolve an already-committed checkout group matching the idempotency key for this buyer.
     *
     * @return array{group: CheckoutGroup, email_sent: bool, duplicate: bool}|null
     */
    private function findExistingIdempotentResult(string $idempotencyKey, int $buyerId): ?array
    {
        $existingGroup = CheckoutGroup::query()
            ->where('idempotency_key', $idempotencyKey)
            ->where('user_id', $buyerId)
            ->with('orders.report')
            ->first();

        if ($existingGroup === null) {
            return null;
        }

        $allSent = $existingGroup->orders->every(fn (Order $o): bool => $o->report?->email_status === 'sent');

        return [
            'group' => $existingGroup,
            'email_sent' => $allSent,
            'duplicate' => true,
        ];
    }
}
