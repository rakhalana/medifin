<?php

namespace App\Modules\Cart;

use App\Exceptions\DomainException;
use App\Exceptions\InsufficientStockException;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Product;
use App\Models\User;
use App\Modules\Checkout\CodEligibilityService;
use App\Modules\Settings\StoreSettingsService;
use App\Support\Money;
use Illuminate\Support\Collection;

/**
 * Manages persistent buyer shopping carts grouped by vendor shop with tax-exclusive VAT totals.
 */
class CartService
{
    public function __construct(
        private readonly StoreSettingsService $settings,
        private readonly CodEligibilityService $codEligibility,
    ) {}

    /**
     * Retrieve or lazily create the buyer's persistent cart.
     */
    public function getOrCreateCart(User $buyer): Cart
    {
        return Cart::query()->firstOrCreate(['user_id' => $buyer->id]);
    }

    /**
     * Total unit quantity across all items currently in the buyer's cart.
     */
    public function totalItemQuantity(?User $user): int
    {
        if ($user === null || ! $user->isBuyer()) {
            return 0;
        }

        $cartId = Cart::query()->where('user_id', $user->id)->value('id');
        if ($cartId === null) {
            return 0;
        }

        return (int) CartItem::query()->where('cart_id', $cartId)->sum('quantity');
    }

    /**
     * Add a publicly visible product to the buyer's cart, clamping against live stock.
     */
    public function addItem(User $buyer, Product $product, int $quantity = 1): CartItem
    {
        $product->loadMissing(['shop', 'category']);

        if (! $product->is_active || ! $product->shop?->isApproved() || ! $product->category?->is_active) {
            throw new DomainException(__('app.errors.product_unavailable'), 'PRODUCT_UNAVAILABLE', 422);
        }

        if ($product->stock <= 0) {
            throw new InsufficientStockException($product->name, 0);
        }

        $qtyToAdd = max(1, $quantity);
        $cart = $this->getOrCreateCart($buyer);

        $existing = CartItem::query()
            ->where('cart_id', $cart->id)
            ->where('product_id', $product->id)
            ->first();

        $targetQty = ($existing?->quantity ?? 0) + $qtyToAdd;
        if ($targetQty > $product->stock) {
            throw new InsufficientStockException($product->name, $product->stock);
        }

        if ($existing !== null) {
            $existing->forceFill([
                'quantity' => $targetQty,
                'is_selected' => true,
            ])->save();

            return $existing;
        }

        return CartItem::query()->create([
            'cart_id' => $cart->id,
            'product_id' => $product->id,
            'quantity' => $targetQty,
            'is_selected' => true,
        ]);
    }

    /**
     * Update quantity and/or selection flag on an existing buyer-owned cart item.
     */
    public function updateItem(User $buyer, CartItem $item, ?int $quantity = null, ?bool $isSelected = null): CartItem
    {
        $this->assertOwnership($buyer, $item);
        $item->loadMissing('product');

        if ($quantity !== null) {
            if ($quantity < 1) {
                throw new DomainException(__('app.errors.invalid_quantity'), 'INVALID_QUANTITY', 422);
            }

            if ($item->product === null || ! $item->product->is_active) {
                throw new DomainException(__('app.errors.product_unavailable'), 'PRODUCT_UNAVAILABLE', 422);
            }

            if ($quantity > $item->product->stock) {
                throw new InsufficientStockException($item->product->name, $item->product->stock);
            }

            $item->quantity = $quantity;
        }

        if ($isSelected !== null) {
            $item->is_selected = $isSelected;
        }

        $item->save();

        return $item;
    }

    /**
     * Toggle selection for all items belonging to a specific vendor shop inside the buyer's cart.
     */
    public function toggleShopSelection(User $buyer, int $shopId, bool $selected): void
    {
        $cart = $this->getOrCreateCart($buyer);

        CartItem::query()
            ->where('cart_id', $cart->id)
            ->whereHas('product', fn ($q) => $q->where('shop_id', $shopId))
            ->update(['is_selected' => $selected]);
    }

    /**
     * Remove a cart item owned by the buyer.
     */
    public function removeItem(User $buyer, CartItem $item): void
    {
        $this->assertOwnership($buyer, $item);
        $item->delete();
    }

    /**
     * Build a structured marketplace summary grouped by vendor shop.
     *
     * @return array{
     *   groups: list<array<string, mixed>>,
     *   tax_rate_percent: float,
     *   total_items_count: int,
     *   selected_items_count: int,
     *   selected_units_count: int,
     *   selected_shops_count: int,
     *   subtotal: int,
     *   tax_amount: int,
     *   grand_total: int,
     *   has_unavailable_selected: bool
     * }
     */
    public function buildSummary(User $buyer, ?int $shippingCityId = null, bool $selectedOnly = false): array
    {
        $cart = $this->getOrCreateCart($buyer);
        $effectiveCityId = $shippingCityId ?? $buyer->city_id;
        $taxRate = $this->settings->taxRatePercent();
        $codEnabled = $this->codEligibility->isCodMethodEnabled();

        /** @var Collection<int, CartItem> $items */
        $items = CartItem::query()
            ->where('cart_id', $cart->id)
            ->when($selectedOnly, fn ($q) => $q->where('is_selected', true))
            ->with([
                'product' => fn ($q) => $q->withTrashed()->with(['shop.city', 'brand', 'unit', 'category']),
            ])
            ->orderBy('created_at')
            ->get();

        // Remove orphaned rows if a product was hard-deleted
        $items = $items->filter(fn (CartItem $ci): bool => $ci->product !== null && $ci->product->shop !== null);

        $groups = [];
        $totalSubtotal = 0;
        $totalTax = 0;
        $totalGrand = 0;
        $selectedItemsCount = 0;
        $selectedUnitsCount = 0;
        $selectedShopsCount = 0;
        $hasUnavailableSelected = false;

        foreach ($items->groupBy(fn (CartItem $ci): int => (int) $ci->product->shop_id) as $shopId => $shopItems) {
            /** @var CartItem $first */
            $first = $shopItems->first();
            $shop = $first->product->shop;

            $groupSubtotal = 0;
            $groupSelectedUnits = 0;
            $allSelected = true;
            $lineEntries = [];

            foreach ($shopItems as $cartItem) {
                $product = $cartItem->product;
                $isAvailable = ! $product->trashed()
                    && $product->is_active
                    && $shop->isApproved()
                    && $product->category?->is_active === true
                    && $product->stock >= $cartItem->quantity;

                $lineTotal = $product->unit_price * $cartItem->quantity;

                if ($cartItem->is_selected) {
                    $selectedItemsCount++;
                    $selectedUnitsCount += $cartItem->quantity;
                    $groupSelectedUnits += $cartItem->quantity;
                    $groupSubtotal += $lineTotal;

                    if (! $isAvailable) {
                        $hasUnavailableSelected = true;
                    }
                } else {
                    $allSelected = false;
                }

                $lineEntries[] = [
                    'item' => $cartItem,
                    'product' => $product,
                    'line_total' => $lineTotal,
                    'is_available' => $isAvailable,
                ];
            }

            // Calculate VAT strictly per vendor order (consistent with split checkout)
            $groupTax = Money::calculateTax($groupSubtotal, $taxRate);
            $groupGrand = $groupSubtotal + $groupTax;

            if ($groupSelectedUnits > 0) {
                $selectedShopsCount++;
                $totalSubtotal += $groupSubtotal;
                $totalTax += $groupTax;
                $totalGrand += $groupGrand;
            }

            $groups[] = [
                'shop_id' => (int) $shopId,
                'shop' => $shop,
                'cod_eligible' => $codEnabled && $this->codEligibility->isEligible($shop->city_id, $effectiveCityId),
                'all_selected' => $allSelected,
                'selected_units' => $groupSelectedUnits,
                'items' => $lineEntries,
                'subtotal' => $groupSubtotal,
                'tax_amount' => $groupTax,
                'grand_total' => $groupGrand,
            ];
        }

        return [
            'groups' => $groups,
            'tax_rate_percent' => $taxRate,
            'total_items_count' => $items->count(),
            'selected_items_count' => $selectedItemsCount,
            'selected_units_count' => $selectedUnitsCount,
            'selected_shops_count' => $selectedShopsCount,
            'subtotal' => $totalSubtotal,
            'tax_amount' => $totalTax,
            'grand_total' => $totalGrand,
            'has_unavailable_selected' => $hasUnavailableSelected,
        ];
    }

    private function assertOwnership(User $buyer, CartItem $item): void
    {
        $item->loadMissing('cart');
        if ($item->cart === null || $item->cart->user_id !== $buyer->id) {
            abort(403, __('app.errors.forbidden'));
        }
    }
}
