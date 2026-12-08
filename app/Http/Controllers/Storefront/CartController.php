<?php

namespace App\Http\Controllers\Storefront;

use App\Exceptions\DomainException;
use App\Http\Controllers\Controller;
use App\Models\CartItem;
use App\Models\Product;
use App\Modules\Cart\CartService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * Persistent marketplace shopping cart grouped by vendor shop.
 * Locked for unauthenticated Visitors (per LSP Brief Section 3.1.1 & stakeholder decision).
 */
class CartController extends Controller
{
    public function __construct(
        private readonly CartService $cartService,
    ) {}

    /**
     * Display the buyer's persistent multi-vendor shopping cart grouped by shop.
     */
    public function index(Request $request): View
    {
        $buyer = $request->user();
        $summary = $this->cartService->buildSummary($buyer);

        return view('storefront.cart', [
            'summary' => $summary,
            'buyerCityName' => $buyer->city?->name,
        ]);
    }

    /**
     * Add a product to the buyer's cart, or redirect unauthenticated visitors to login.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'product_id' => ['required', 'integer', 'exists:products,id'],
            'quantity' => ['nullable', 'integer', 'min:1', 'max:999'],
        ]);

        $quantity = (int) ($validated['quantity'] ?? 1);

        // Redirect unauthenticated Visitors cleanly to /login and remember their intended item.
        if (! Auth::check()) {
            $request->session()->put('pending_cart_item', [
                'product_id' => (int) $validated['product_id'],
                'quantity' => $quantity,
            ]);
            $request->session()->put('url.intended', route('cart.index'));

            return redirect()->route('login')
                ->with('info', __('app.auth.login_required_to_buy'));
        }

        $user = $request->user();
        if (! $user->isBuyer()) {
            return back()->with('warning', __('app.cart.buyer_only'));
        }

        $product = Product::query()->findOrFail((int) $validated['product_id']);

        try {
            $this->cartService->addItem($user, $product, $quantity);
        } catch (DomainException $e) {
            return back()->with('danger', $e->getMessage());
        }

        return redirect()->route('cart.index')
            ->with('success', __('app.cart.added', ['product' => $product->name]));
    }

    /**
     * Update item quantity or checkout selection flag for a buyer-owned cart item.
     */
    public function update(Request $request, CartItem $cartItem): RedirectResponse
    {
        $validated = $request->validate([
            'quantity' => ['nullable', 'integer', 'min:1', 'max:999'],
            'is_selected' => ['nullable', 'boolean'],
        ]);

        try {
            $this->cartService->updateItem(
                buyer: $request->user(),
                item: $cartItem,
                quantity: array_key_exists('quantity', $validated) ? (int) $validated['quantity'] : null,
                isSelected: array_key_exists('is_selected', $validated) ? (bool) $validated['is_selected'] : null,
            );
        } catch (DomainException $e) {
            return redirect()->route('cart.index')->with('danger', $e->getMessage());
        }

        return redirect()->route('cart.index');
    }

    /**
     * Toggle checkout selection for all cart items belonging to a given vendor shop.
     */
    public function toggleShop(Request $request, int $shopId): RedirectResponse
    {
        $validated = $request->validate([
            'is_selected' => ['required', 'boolean'],
        ]);

        $this->cartService->toggleShopSelection($request->user(), $shopId, (bool) $validated['is_selected']);

        return redirect()->route('cart.index');
    }

    /**
     * Remove a cart item owned by the authenticated buyer.
     */
    public function destroy(Request $request, CartItem $cartItem): RedirectResponse
    {
        $this->cartService->removeItem($request->user(), $cartItem);

        return redirect()->route('cart.index')
            ->with('info', __('app.cart.removed'));
    }
}
