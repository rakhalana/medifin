<?php

namespace App\Providers;

use App\Models\Order;
use App\Models\Product;
use App\Models\Shop;
use App\Modules\AiChatbot\RoleScopeResolver;
use App\Modules\Cart\CartService;
use App\Modules\Payment\Contracts\PaymentGatewayInterface;
use App\Modules\Payment\SimulatedPrepaidAdapter;
use App\Modules\Settings\StoreSettingsService;
use App\Policies\OrderPolicy;
use App\Policies\ProductPolicy;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Symfony\Component\Mailer\Bridge\Brevo\Transport\BrevoTransportFactory;
use Symfony\Component\Mailer\Transport\Dsn;
use Throwable;

/**
 * Core application service provider for medif.in.
 *
 * Registers the Brevo HTTPS API mail transport (bypassing outbound SMTP port
 * blocks on Render Free), payment gateway adapter, authorization policies,
 * view composers, and HTTPS enforcement in production.
 */
class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(PaymentGatewayInterface::class, SimulatedPrepaidAdapter::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        if ($this->app->environment('production')) {
            URL::forceScheme('https');
        }

        Paginator::defaultView('components.ui.pagination');
        Gate::policy(Order::class, OrderPolicy::class);
        Gate::policy(Product::class, ProductPolicy::class);

        Mail::extend('brevo', function (array $config = []) {
            $apiKey = (string) ($config['key'] ?? config('mail.mailers.brevo.key', ''));

            return (new BrevoTransportFactory)->create(
                new Dsn('brevo+api', 'default', $apiKey)
            );
        });

        View::composer(['layouts.storefront', 'layouts.portal'], function ($view): void {
            $cartCount = 0;
            $pendingShopsCount = 0;
            $idleConfig = null;
            $aiWidgetConfig = ['enabled' => false];

            try {
                $settings = app(StoreSettingsService::class);
                $user = Auth::user();

                if ($user !== null) {
                    if ($user->isBuyer()) {
                        $cartCount = app(CartService::class)->totalItemQuantity($user);
                    }
                    if ($user->isAdmin()) {
                        $pendingShopsCount = Shop::query()->where('status', Shop::STATUS_PENDING)->count();
                    }

                    $idleConfig = [
                        'timeoutSeconds' => $settings->idleTimeoutMinutes() * 60,
                        'warningLeadSeconds' => $settings->idleWarningLeadSeconds(),
                        'heartbeatUrl' => route('internal.session.heartbeat'),
                        'logoutUrl' => route('login'),
                    ];
                }

                if ($settings->isAiChatbotEnabled()) {
                    $scope = app(RoleScopeResolver::class)->resolve($user);
                    $aiWidgetConfig = [
                        'enabled' => true,
                        'endpoint' => route('internal.ai.chat'),
                        'scope' => $scope->scope,
                        'scopeLabel' => __('app.ai.scopes.'.$scope->scope),
                        'locale' => app()->getLocale(),
                        'starters' => __('app.ai.starters.'.$scope->scope),
                        'strings' => [
                            'welcome' => __('app.ai.welcome'),
                            'thinking' => __('app.ai.thinking'),
                            'errorGeneric' => __('app.ai.provider_unavailable'),
                            'errorRateLimit' => __('app.ai.rate_limited', ['limit' => $scope->hourlyRateLimit]),
                            'errorDisabled' => __('app.ai.disabled'),
                            'errorSession' => __('app.ai.session_expired'),
                            'emptyInput' => __('app.ai.empty_input'),
                            'demoBadge' => __('app.ai.provider_demo_badge'),
                        ],
                    ];
                }
            } catch (Throwable) {
                $cartCount = 0;
                $pendingShopsCount = 0;
                $aiWidgetConfig = ['enabled' => false];
            }

            $view->with([
                'sharedCartCount' => $cartCount,
                'sharedPendingShopsCount' => $pendingShopsCount,
                'sharedIdleConfig' => $idleConfig,
                'sharedAiWidgetConfig' => $aiWidgetConfig,
            ]);
        });
    }
}
