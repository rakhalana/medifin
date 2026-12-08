<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="is-theme-init">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@hasSection('title')@yield('title') - @endif{{ __('app.brand') }}</title>

    <script @if (\Illuminate\Support\Facades\Vite::cspNonce()) nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}" @endif>
        (function () {
            try {
                var saved = localStorage.getItem('medifin_theme');
                var prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
                document.documentElement.dataset.theme = (saved === 'light' || saved === 'dark') ? saved : (prefersDark ? 'dark' : 'light');
            } catch (e) {
                document.documentElement.dataset.theme = 'light';
            }
        })();
    </script>

    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Mono:wght@500&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">

    @vite(['resources/scss/app.scss', 'resources/js/app.js'])
</head>
<body x-data="responsiveDrawer(1024)" @keydown.window="handleKeydown($event)">
    @php
        $isAuthRoute = request()->routeIs('login', 'register');
        $userInitial = auth()->check() ? strtoupper(mb_substr(auth()->user()->name ?: auth()->user()->username, 0, 1)) : '';
    @endphp

    <a href="#main-content" class="skip-link">{{ __('app.skip_to_content') }}</a>

    <header class="mf-header">
        <div class="mf-container mf-header__inner">
            <button
                type="button"
                class="btn btn--ghost btn--icon mf-header__menu-btn"
                @click="openDrawer()"
                :aria-expanded="open.toString()"
                aria-controls="storefront-mobile-drawer"
                aria-label="{{ __('app.nav.open_menu') }}"
            >
                <x-ui.icon name="menu" :size="20" />
            </button>

            <a href="{{ route('catalog.index') }}" class="mf-header__brand" aria-label="{{ __('app.brand') }}">
                <x-ui.brand-logo variant="lockup" :height="26" :decorative="true" />
            </a>

            <nav class="mf-header__nav" aria-label="{{ __('app.nav.main_navigation') }}">
                <a
                    href="{{ route('catalog.index') }}"
                    class="mf-header__link {{ request()->routeIs('catalog.*') ? 'is-active' : '' }}"
                    @if (request()->routeIs('catalog.*')) aria-current="page" @endif
                >
                    {{ __('app.nav.catalog') }}
                </a>
                @guest
                    <a
                        href="{{ route('register', ['type' => 'vendor']) }}"
                        class="mf-header__link {{ request()->routeIs('register') && request('type') === 'vendor' ? 'is-active' : '' }}"
                        @if (request()->routeIs('register') && request('type') === 'vendor') aria-current="page" @endif
                    >
                        {{ __('app.nav.open_shop') }}
                    </a>
                @endguest
                <a
                    href="{{ route('guestbook.index') }}"
                    class="mf-header__link {{ request()->routeIs('guestbook.*') ? 'is-active' : '' }}"
                    @if (request()->routeIs('guestbook.*')) aria-current="page" @endif
                >
                    {{ __('app.nav.guestbook') }}
                </a>
            </nav>

            @if (! $isAuthRoute)
                <form action="{{ route('catalog.index') }}" method="GET" class="mf-header__search" role="search">
                    <label for="header-search" class="sr-only">{{ __('app.nav.search_placeholder') }}</label>
                    <input
                        id="header-search"
                        type="search"
                        name="q"
                        value="{{ request('q') }}"
                        placeholder="{{ __('app.nav.search_placeholder') }}"
                    >
                    <button type="submit" aria-label="{{ __('app.nav.search_button') }}">
                        <x-ui.icon name="search" :size="16" />
                    </button>
                </form>
            @endif

            <div class="mf-header__actions">
                <div class="mf-locale-switch mf-header__locale-desktop" role="group" aria-label="{{ __('app.nav.switch_lang') }}">
                    <a href="{{ route('locale.switch', 'id') }}" class="{{ app()->getLocale() === 'id' ? 'is-active' : '' }}" @if (app()->getLocale() === 'id') aria-current="true" @endif>ID</a>
                    <a href="{{ route('locale.switch', 'en') }}" class="{{ app()->getLocale() === 'en' ? 'is-active' : '' }}" @if (app()->getLocale() === 'en') aria-current="true" @endif>EN</a>
                </div>

                <button
                    type="button"
                    class="btn btn--ghost btn--icon"
                    x-data="themeToggle"
                    @click="toggle()"
                    aria-label="{{ __('app.nav.toggle_theme') }}"
                    :title="theme === 'dark' ? @js(__('app.nav.theme_light')) : @js(__('app.nav.theme_dark'))"
                >
                    <span x-show="theme === 'dark'" x-cloak>
                        <x-ui.icon name="sun" :size="18" />
                    </span>
                    <span x-show="theme !== 'dark'">
                        <x-ui.icon name="moon" :size="18" />
                    </span>
                </button>

                <span class="mf-header__divider" aria-hidden="true"></span>

                @if (! auth()->check() || auth()->user()->isBuyer())
                    <a
                        href="{{ auth()->check() ? route('cart.index') : route('login') }}"
                        class="btn btn--secondary btn--sm cart-btn"
                        aria-label="{{ __('app.nav.cart') }}{{ ($sharedCartCount ?? 0) > 0 ? ' ('.$sharedCartCount.')' : '' }}"
                    >
                        <x-ui.icon name="shopping-cart" :size="16" />
                        <span class="mf-header__cart-label">{{ __('app.nav.cart') }}</span>
                        @if (($sharedCartCount ?? 0) > 0)
                            <span class="cart-btn__count" aria-hidden="true">{{ $sharedCartCount }}</span>
                        @endif
                    </a>
                @endif

                @auth
                    <div class="user-menu" x-data="{ menuOpen: false }" @keydown.escape.window="menuOpen = false">
                        <button
                            type="button"
                            class="btn btn--secondary btn--sm"
                            @click="menuOpen = !menuOpen"
                            :aria-expanded="menuOpen.toString()"
                            aria-controls="storefront-user-panel"
                            aria-label="{{ __('app.nav.account_menu') }}"
                        >
                            <span class="user-menu__avatar" aria-hidden="true">{{ $userInitial }}</span>
                            <span class="mf-header__username">{{ auth()->user()->username }}</span>
                            <x-ui.icon name="chevron-down" :size="14" />
                        </button>

                        <div id="storefront-user-panel" class="user-menu__panel" x-show="menuOpen" x-cloak @click.outside="menuOpen = false">
                            <div class="user-menu__header">
                                <span class="user-menu__name">{{ auth()->user()->name }}</span>
                                <span class="t-caption">{{ __('app.roles.'.auth()->user()->role) }} &middot; <span class="t-code">{{ auth()->user()->user_code }}</span></span>
                            </div>

                            @if (auth()->user()->isAdmin())
                                <a href="{{ route('admin.dashboard') }}" class="user-menu__item">
                                    <x-ui.icon name="layout-dashboard" :size="16" />
                                    <span>{{ __('app.nav.admin_panel') }}</span>
                                </a>
                            @elseif (auth()->user()->isVendor())
                                <a href="{{ auth()->user()->defaultDashboardPath() }}" class="user-menu__item">
                                    <x-ui.icon name="store" :size="16" />
                                    <span>{{ __('app.nav.vendor_portal') }}</span>
                                </a>
                            @else
                                <a href="{{ route('orders.index') }}" class="user-menu__item">
                                    <x-ui.icon name="package" :size="16" />
                                    <span>{{ __('app.nav.orders') }}</span>
                                </a>
                            @endif

                            <a href="{{ route('account.show') }}" class="user-menu__item">
                                <x-ui.icon name="user" :size="16" />
                                <span>{{ __('app.nav.account') }}</span>
                            </a>

                            <a href="{{ route('guestbook.index') }}" class="user-menu__item">
                                <x-ui.icon name="message-square" :size="16" />
                                <span>{{ __('app.nav.guestbook') }}</span>
                            </a>

                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit" class="user-menu__item user-menu__item--danger">
                                    <x-ui.icon name="log-out" :size="16" />
                                    <span>{{ __('app.nav.logout') }}</span>
                                </button>
                            </form>
                        </div>
                    </div>
                @else
                    <a href="{{ route('login') }}" class="btn btn--primary btn--sm">{{ __('app.nav.login') }}</a>
                @endauth
            </div>
        </div>
    </header>

    {{-- Accessible mobile navigation drawer (< 1024px) --}}
    <div class="mf-drawer-backdrop" x-show="open && !isDesktop" x-cloak @click="closeDrawer()"></div>
    <aside
        id="storefront-mobile-drawer"
        class="mf-drawer"
        :class="open && !isDesktop ? 'is-open' : ''"
        :inert="isDesktop || !open"
        x-ref="drawer"
        aria-label="{{ __('app.nav.mobile_drawer') }}"
    >
        <div class="mf-drawer__head">
            <a href="{{ route('catalog.index') }}" class="mf-header__brand" aria-label="{{ __('app.brand') }}">
                <x-ui.brand-logo variant="lockup" :height="24" :decorative="true" />
            </a>
            <button
                type="button"
                class="btn btn--ghost btn--icon"
                @click="closeDrawer()"
                aria-label="{{ __('app.nav.close_menu') }}"
            >
                <x-ui.icon name="x" :size="18" />
            </button>
        </div>

        @if (! request()->routeIs('catalog.index'))
            <form action="{{ route('catalog.index') }}" method="GET" class="mf-drawer__search" role="search">
                <label for="drawer-search" class="sr-only">{{ __('app.nav.search_placeholder') }}</label>
                <input
                    id="drawer-search"
                    type="search"
                    name="q"
                    value="{{ request('q') }}"
                    placeholder="{{ __('app.nav.search_placeholder') }}"
                >
                <button type="submit" aria-label="{{ __('app.nav.search_button') }}">
                    <x-ui.icon name="search" :size="17" />
                </button>
            </form>
        @endif

        <nav class="mf-drawer__nav" aria-label="{{ __('app.nav.main_navigation') }}">
            <a
                href="{{ route('catalog.index') }}"
                class="mf-drawer__link {{ request()->routeIs('catalog.*') ? 'is-active' : '' }}"
                @if (request()->routeIs('catalog.*')) aria-current="page" @endif
            >
                <x-ui.icon name="package" :size="18" />
                <span>{{ __('app.nav.catalog') }}</span>
            </a>

            @guest
                <a
                    href="{{ route('register', ['type' => 'vendor']) }}"
                    class="mf-drawer__link {{ request()->routeIs('register') && request('type') === 'vendor' ? 'is-active' : '' }}"
                    @if (request()->routeIs('register') && request('type') === 'vendor') aria-current="page" @endif
                >
                    <x-ui.icon name="store" :size="18" />
                    <span>{{ __('app.nav.open_shop') }}</span>
                </a>
                <a
                    href="{{ route('register') }}"
                    class="mf-drawer__link {{ request()->routeIs('register') && request('type') !== 'vendor' ? 'is-active' : '' }}"
                >
                    <x-ui.icon name="user" :size="18" />
                    <span>{{ __('app.auth.register_buyer_link') }}</span>
                </a>
            @else
                @if (auth()->user()->isAdmin())
                    <a href="{{ route('admin.dashboard') }}" class="mf-drawer__link">
                        <x-ui.icon name="layout-dashboard" :size="18" />
                        <span>{{ __('app.nav.admin_panel') }}</span>
                    </a>
                @elseif (auth()->user()->isVendor())
                    <a href="{{ auth()->user()->defaultDashboardPath() }}" class="mf-drawer__link">
                        <x-ui.icon name="store" :size="18" />
                        <span>{{ __('app.nav.vendor_portal') }}</span>
                    </a>
                @else
                    <a href="{{ route('orders.index') }}" class="mf-drawer__link {{ request()->routeIs('orders.*') ? 'is-active' : '' }}">
                        <x-ui.icon name="truck" :size="18" />
                        <span>{{ __('app.nav.orders') }}</span>
                    </a>
                @endif
                <a href="{{ route('account.show') }}" class="mf-drawer__link {{ request()->routeIs('account.*') ? 'is-active' : '' }}">
                    <x-ui.icon name="user" :size="18" />
                    <span>{{ __('app.nav.account') }}</span>
                </a>
            @endguest

            <a
                href="{{ route('guestbook.index') }}"
                class="mf-drawer__link {{ request()->routeIs('guestbook.*') ? 'is-active' : '' }}"
                @if (request()->routeIs('guestbook.*')) aria-current="page" @endif
            >
                <x-ui.icon name="message-square" :size="18" />
                <span>{{ __('app.nav.guestbook') }}</span>
            </a>
        </nav>

        <div class="mf-drawer__foot">
            <div class="mf-drawer__pref-row">
                <span class="t-caption">{{ __('app.nav.language') }}</span>
                <div class="mf-locale-switch" role="group" aria-label="{{ __('app.nav.switch_lang') }}">
                    <a href="{{ route('locale.switch', 'id') }}" class="{{ app()->getLocale() === 'id' ? 'is-active' : '' }}" @if (app()->getLocale() === 'id') aria-current="true" @endif>ID</a>
                    <a href="{{ route('locale.switch', 'en') }}" class="{{ app()->getLocale() === 'en' ? 'is-active' : '' }}" @if (app()->getLocale() === 'en') aria-current="true" @endif>EN</a>
                </div>
            </div>

            <div class="mf-drawer__pref-row" x-data="themeToggle">
                <span class="t-caption">{{ __('app.nav.theme') }}</span>
                <button
                    type="button"
                    class="btn btn--secondary btn--sm"
                    @click="toggle()"
                    aria-label="{{ __('app.nav.toggle_theme') }}"
                >
                    <span x-show="theme === 'dark'" x-cloak><x-ui.icon name="sun" :size="15" /></span>
                    <span x-show="theme !== 'dark'"><x-ui.icon name="moon" :size="15" /></span>
                    <span x-text="theme === 'dark' ? @js(__('app.nav.theme_light')) : @js(__('app.nav.theme_dark'))"></span>
                </button>
            </div>

            <div class="mf-drawer__auth-actions">
                @auth
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="btn btn--danger-ghost btn--block">
                            <x-ui.icon name="log-out" :size="16" />
                            <span>{{ __('app.nav.logout') }}</span>
                        </button>
                    </form>
                @else
                    <a href="{{ route('login') }}" class="btn btn--primary btn--block">
                        <span>{{ __('app.nav.login') }}</span>
                    </a>
                @endauth
            </div>
        </div>
    </aside>

    <main id="main-content" class="mf-main">
        <div class="mf-container">
            @foreach (['success', 'warning', 'danger', 'info'] as $flashType)
                @if (session($flashType))
                    <div
                        class="alert alert--{{ $flashType }} alert--flash"
                        role="{{ $flashType === 'danger' ? 'alert' : 'status' }}"
                        aria-live="polite"
                    >
                        <x-ui.icon :name="$flashType === 'success' ? 'check-circle' : ($flashType === 'danger' ? 'x-circle' : ($flashType === 'warning' ? 'alert-triangle' : 'info'))" :size="18" />
                        <span>{{ session($flashType) }}</span>
                    </div>
                @endif
            @endforeach

            @yield('content')
        </div>
    </main>

    <footer class="mf-footer">
        <div class="mf-container mf-footer__inner">
            <div class="mf-footer__brand">
                <x-ui.brand-logo variant="mark" :height="22" :decorative="true" />
                <span>{{ __('app.footer.rights', ['year' => now()->year]) }}</span>
            </div>
            <div class="mf-footer__links">
                <a href="{{ route('catalog.index') }}">{{ __('app.nav.catalog') }}</a>
                @guest
                    <a href="{{ route('register', ['type' => 'vendor']) }}">{{ __('app.nav.open_shop') }}</a>
                @endguest
                <a href="{{ route('guestbook.index') }}">{{ __('app.nav.guestbook') }}</a>
            </div>
        </div>
    </footer>

    <x-ui.confirm-modal />

    @if (! empty($sharedAiWidgetConfig['enabled']) && ! $isAuthRoute)
        <x-chatbot.widget :config="$sharedAiWidgetConfig" />
    @endif

    @if (! empty($sharedIdleConfig))
        <div
            x-data="idleGuard(@js(array_merge($sharedIdleConfig, ['announceTemplate' => __('app.idle.announce')])))"
            @keydown.window="handleKeydown($event)"
            x-show="warningOpen"
            x-cloak
            class="modal-backdrop"
            role="alertdialog"
            aria-modal="true"
            aria-labelledby="idle-modal-title"
            aria-describedby="idle-modal-desc"
        >
            <div class="modal-dialog" x-ref="dialog">
                <div class="modal-dialog__header">
                    <div class="modal-dialog__title-group">
                        <span class="modal-dialog__badge modal-dialog__badge--warning">
                            <x-ui.icon name="clock" :size="18" />
                        </span>
                        <h2 id="idle-modal-title" class="modal-dialog__title">{{ __('app.idle.title') }}</h2>
                    </div>
                </div>
                <p id="idle-modal-desc" class="t-secondary">{{ __('app.idle.message') }}</p>
                <div class="modal-dialog__countdown" x-text="formatCountdown()" aria-hidden="true">02:00</div>
                <span class="sr-only" aria-live="polite" x-text="statusAnnouncement"></span>
                <div class="modal-dialog__actions">
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="btn btn--secondary">{{ __('app.idle.logout_now') }}</button>
                    </form>
                    <button type="button" class="btn btn--primary" @click="extendSession()" :disabled="extending">
                        {{ __('app.idle.extend') }}
                    </button>
                </div>
            </div>
        </div>
    @endif
</body>
</html>
