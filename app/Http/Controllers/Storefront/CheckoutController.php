<?php

namespace App\Http\Controllers\Storefront;

use App\Exceptions\DomainException;
use App\Http\Controllers\Controller;
use App\Models\CheckoutGroup;
use App\Models\City;
use App\Models\PaymentMethod;
use App\Modules\Cart\CartService;
use App\Modules\Checkout\CodEligibilityService;
use App\Modules\Checkout\SplitOrderCheckoutService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Handles multi-vendor split checkout, dynamic COD eligibility checks, and order confirmation.
 */
class CheckoutController extends Controller
{
    public function __construct(
        private readonly CartService $cartService,
        private readonly CodEligibilityService $codEligibility,
        private readonly SplitOrderCheckoutService $checkoutService,
    ) {}

    /**
     * Render the multi-vendor split checkout page for currently selected cart items.
     */
    public function show(Request $request): View|RedirectResponse
    {
        $buyer = $request->user();
        $selectedCityId = (int) $request->old('shipping_city_id', $buyer->city_id ?? 0);
        $summary = $this->cartService->buildSummary($buyer, $selectedCityId > 0 ? $selectedCityId : null, selectedOnly: true);

        if ($summary['selected_items_count'] === 0) {
            return redirect()->route('cart.index')
                ->with('warning', __('app.errors.no_selected_items'));
        }

        if ($summary['has_unavailable_selected']) {
            return redirect()->route('cart.index')
                ->with('danger', __('app.cart.fix_unavailable'));
        }

        $cities = City::query()
            ->where('is_active', true)
            ->with('province:id,name')
            ->orderBy('name')
            ->get();

        $prepaidMethods = PaymentMethod::query()
            ->where('is_active', true)
            ->whereIn('type', [PaymentMethod::TYPE_PREPAID_CARD, PaymentMethod::TYPE_PREPAID_PAYPAL])
            ->orderBy('type')
            ->orderBy('name')
            ->get();

        return view('storefront.checkout', [
            'buyer' => $buyer,
            'summary' => $summary,
            'cities' => $cities,
            'prepaidMethods' => $prepaidMethods,
            'selectedCityId' => $selectedCityId,
            'idempotencyKey' => (string) ($request->old('idempotency_key') ?: Str::uuid()),
        ]);
    }

    /**
     * Validate checkout payload and atomically place split vendor orders.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'idempotency_key' => ['required', 'string', 'min:8', 'max:80'],
            'recipient_name' => ['required', 'string', 'min:2', 'max:120'],
            'shipping_address' => ['required', 'string', 'min:5', 'max:500'],
            'shipping_city_id' => ['required', 'integer', Rule::exists('cities', 'id')->where('is_active', true)],
            'contact_no' => ['required', 'string', 'min:8', 'max:32', 'regex:/^[0-9+\-\s()]+$/'],
            'shop_payments' => ['required', 'array', 'min:1'],
            'shop_payments.*.payment_type' => ['required', Rule::in(['prepaid', 'postpaid'])],
            'shop_payments.*.payment_method_id' => ['nullable', 'integer'],
            'shop_payments.*.paypal_id' => ['nullable', 'string', 'max:160'],
            'shop_payments.*.card_last4' => ['nullable', 'string', 'max:19'],
            'shop_payments.*.simulate_outcome' => ['nullable', Rule::in(['success', 'failed'])],
        ]);

        try {
            $result = $this->checkoutService->execute($request->user(), $validated);
        } catch (DomainException $e) {
            return back()
                ->withInput($request->all())
                ->with('danger', $e->getMessage());
        }

        $flashType = $result['email_sent'] ? 'success' : 'warning';
        $flashMessage = $result['email_sent']
            ? __('app.checkout.success_email_sent')
            : __('app.checkout.success_email_pending');

        return redirect()
            ->route('checkout.success', $result['group']->group_code)
            ->with($flashType, $flashMessage);
    }

    /**
     * Display the checkout confirmation page listing all split vendor orders and PDF actions.
     */
    public function success(Request $request, string $groupCode): View
    {
        $group = CheckoutGroup::query()
            ->where('group_code', $groupCode)
            ->where('user_id', $request->user()->id)
            ->with(['orders.items', 'orders.payment', 'orders.report'])
            ->firstOrFail();

        return view('storefront.checkout-success', [
            'group' => $group,
        ]);
    }

    /**
     * Evaluate per-shop COD eligibility via JSON when the buyer changes shipping city.
     */
    public function checkCodEligibility(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'shipping_city_id' => ['required', 'integer', Rule::exists('cities', 'id')->where('is_active', true)],
        ]);

        $shippingCity = City::query()->findOrFail((int) $validated['shipping_city_id']);
        $summary = $this->cartService->buildSummary($request->user(), $shippingCity->id, selectedOnly: true);
        $codEnabled = $this->codEligibility->isCodMethodEnabled();

        $eligibility = [];
        foreach ($summary['groups'] as $group) {
            $shop = $group['shop'];
            $eligibility[(string) $shop->id] = [
                'shop_id' => $shop->id,
                'shop_name' => $shop->name,
                'shop_city' => $shop->city->name,
                'shipping_city' => $shippingCity->name,
                'cod_eligible' => $codEnabled && $this->codEligibility->isEligible($shop->city_id, $shippingCity->id),
            ];
        }

        return response()->json([
            'success' => true,
            'data' => [
                'shipping_city' => $shippingCity->name,
                'shops' => $eligibility,
            ],
            'request_id' => $request->attributes->get('request_id'),
        ]);
    }
}
