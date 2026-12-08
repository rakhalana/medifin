<?php

namespace App\Http\Controllers\Auth;

use App\Exceptions\DomainException;
use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\User;
use App\Modules\Audit\AuditLogger;
use App\Modules\Cart\CartService;
use App\Support\DemoMode;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Single unified login endpoint authenticating buyers, vendors, and admins
 * with automatic role-based redirect and brute-force rate limiting.
 */
class LoginController extends Controller
{
    /**
     * Strict allowlist of seeded accounts permitted for 1-click login when `APP_DEMO_MODE=true`.
     *
     * @var list<string>
     */
    public const DEMO_USERNAMES = [
        'admin',
        'vendor_sby',
        'vendor_bdg',
        'vendor_pending',
        'buyer_sby',
        'buyer_jogja',
    ];

    public function __construct(
        private readonly AuditLogger $audit,
        private readonly CartService $cartService,
    ) {}

    /**
     * Display the unified login page or redirect already authenticated users to their dashboard.
     */
    public function show(): View|RedirectResponse
    {
        if (Auth::check()) {
            return redirect(Auth::user()->defaultDashboardPath());
        }

        return view('auth.login', [
            'demoMode' => DemoMode::isEnabled(),
            'demoUsernames' => self::DEMO_USERNAMES,
        ]);
    }

    /**
     * Authenticate a user by username or email with rate limiting and audit logging.
     */
    public function store(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'user_id' => ['required', 'string', 'max:160'],
            'password' => ['required', 'string', 'max:255'],
            'remember' => ['nullable', 'boolean'],
        ]);

        $identifier = Str::lower(trim($credentials['user_id']));
        $throttleKey = 'login:'.sha1($identifier.'|'.$request->ip());

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            return back()
                ->withInput($request->only('user_id', 'remember'))
                ->withErrors(['user_id' => __('app.auth.throttle', ['seconds' => $seconds])]);
        }

        $user = User::query()
            ->whereRaw('LOWER(username) = ?', [$identifier])
            ->orWhereRaw('LOWER(email) = ?', [$identifier])
            ->with('shop')
            ->first();

        if ($user === null || ! Hash::check($credentials['password'], $user->password)) {
            RateLimiter::hit($throttleKey, 60);

            $this->audit->record(
                action: 'login_failed',
                actorUserId: $user?->id,
                entityType: 'user',
                entityId: $user?->id,
                newValues: ['identifier' => $identifier],
                request: $request,
            );

            return back()
                ->withInput($request->only('user_id', 'remember'))
                ->withErrors(['user_id' => __('app.auth.invalid_credentials')]);
        }

        if (! $user->is_active) {
            return back()
                ->withInput($request->only('user_id', 'remember'))
                ->withErrors(['user_id' => __('app.auth.account_inactive')]);
        }

        RateLimiter::clear($throttleKey);

        return $this->completeLogin(
            request: $request,
            user: $user,
            remember: (bool) ($credentials['remember'] ?? false),
            auditAction: 'login_succeeded',
        );
    }

    /**
     * One-click server-side sign-in strictly for allowlisted demo accounts while `APP_DEMO_MODE=true`.
     */
    public function storeDemo(Request $request): RedirectResponse
    {
        abort_unless(DemoMode::isEnabled(), 404);

        $validated = $request->validate([
            'username' => ['required', 'string', Rule::in(self::DEMO_USERNAMES)],
        ]);

        $user = User::query()
            ->whereRaw('LOWER(username) = ?', [Str::lower($validated['username'])])
            ->with('shop')
            ->first();

        if ($user === null) {
            return redirect()->route('login')
                ->withErrors(['user_id' => __('app.auth.invalid_credentials')]);
        }

        if (! $user->is_active) {
            return redirect()->route('login')
                ->withErrors(['user_id' => __('app.auth.account_inactive')]);
        }

        return $this->completeLogin(
            request: $request,
            user: $user,
            remember: false,
            auditAction: 'demo_login_succeeded',
        );
    }

    private function completeLogin(Request $request, User $user, bool $remember, string $auditAction): RedirectResponse
    {
        $pendingCart = $request->session()->pull('pending_cart_item');

        Auth::login($user, $remember);
        $request->session()->regenerate();
        $request->session()->put('medifin_last_activity_at', time());

        if (in_array($user->preferred_locale, config('medifin.supported_locales', ['id', 'en']), true)) {
            $request->session()->put('locale', $user->preferred_locale);
        }

        $this->audit->record(
            action: $auditAction,
            actorUserId: $user->id,
            entityType: 'user',
            entityId: $user->id,
            newValues: ['role' => $user->role],
            request: $request,
        );

        // If a guest clicked Buy before signing in as a buyer, complete the pending cart add.
        if ($user->isBuyer() && is_array($pendingCart) && isset($pendingCart['product_id'])) {
            $product = Product::query()->find((int) $pendingCart['product_id']);
            if ($product !== null) {
                try {
                    $this->cartService->addItem($user, $product, max(1, (int) ($pendingCart['quantity'] ?? 1)));

                    return redirect()->route('cart.index')
                        ->with('success', __('app.cart.added', ['product' => $product->name]));
                } catch (DomainException $e) {
                    return redirect()->route('catalog.show', $product->product_code)
                        ->with('warning', $e->getMessage());
                }
            }
        }

        if ($user->isBuyer()) {
            return redirect()->intended($user->defaultDashboardPath());
        }

        // Vendors and admins always go straight to their dedicated role portals.
        $request->session()->forget('url.intended');

        return redirect($user->defaultDashboardPath());
    }

    /**
     * Terminate the active user session and invalidate CSRF tokens.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $userId = Auth::id();

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        if ($userId !== null) {
            $this->audit->record(
                action: 'logout',
                actorUserId: $userId,
                entityType: 'user',
                entityId: $userId,
                request: $request,
            );
        }

        return redirect()->route('catalog.index')
            ->with('info', __('app.auth.logged_out'));
    }
}
