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
        $isAdmin = auth()->user()?->isAdmin() === true;
        $homeRoute = $isAdmin ? route('admin.dashboard') : route('vendor.dashboard');
        $userInitial = strtoupper(mb_substr(auth()->user()->name ?: auth()->user()->username, 0, 1));
    @endphp

    <a href="#main-content" class="skip-link">{{ __('app.skip_to_content') }}</a>

    <header class="mf-header">
        <div class="mf-header__inner mf-header__inner--portal">
            <button
                type="button"
                class="btn btn--ghost btn--icon portal-menu-btn"
                @click="openDrawer()"
                :aria-expanded="open.toString()"
                aria-controls="portal-sidebar-nav"
                aria-label="{{ __('portal.open_menu') }}"
            >
                <x-ui.icon name="menu" :size="20" />
            </button>

            <a href="{{ $homeRoute }}" class="mf-header__brand" aria-label="{{ __('app.brand') }}">
                <x-ui.brand-logo variant="lockup" :height="24" :decorative="true" />
            </a>

            <span class="badge badge--brand portal-role-badge">
                {{ $isAdmin ? __('portal.admin_label') : __('portal.vendor_label') }}
            </span>

            <div class="mf-header__actions">
                <a href="{{ route('catalog.index') }}" class="btn btn--ghost btn--sm" title="{{ __('portal.view_storefront') }}">
                    <x-ui.icon name="external-link" :size="15" />
                    <span class="mf-header__storefront-label">{{ __('app.nav.catalog') }}</span>
                </a>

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
                    <span x-show="theme === 'dark'" x-cloak><x-ui.icon name="sun" :size="18" /></span>
                    <span x-show="theme !== 'dark'"><x-ui.icon name="moon" :size="18" /></span>
                </button>

                <span class="mf-header__divider" aria-hidden="true"></span>

                <div class="user-menu" x-data="{ menuOpen: false }" @keydown.escape.window="menuOpen = false">
                    <button
                        type="button"
                        class="btn btn--secondary btn--sm"
                        @click="menuOpen = !menuOpen"
                        :aria-expanded="menuOpen.toString()"
                        aria-controls="portal-user-panel"
                        aria-label="{{ __('app.nav.account_menu') }}"
                    >
                        <span class="user-menu__avatar" aria-hidden="true">{{ $userInitial }}</span>
                        <span class="mf-header__username">{{ auth()->user()->username }}</span>
                        <x-ui.icon name="chevron-down" :size="14" />
                    </button>

                    <div id="portal-user-panel" class="user-menu__panel" x-show="menuOpen" x-cloak @click.outside="menuOpen = false">
                        <div class="user-menu__header">
                            <span class="user-menu__name">{{ auth()->user()->name }}</span>
                            <span class="t-caption t-code">{{ auth()->user()->user_code }}</span>
                        </div>
                        <a href="{{ route('account.show') }}" class="user-menu__item">
                            <x-ui.icon name="user" :size="15" />
                            <span>{{ __('app.nav.account') }}</span>
                        </a>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="user-menu__item user-menu__item--danger">
                                <x-ui.icon name="log-out" :size="15" />
                                <span>{{ __('app.nav.logout') }}</span>
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </header>

    <div class="portal-shell">
        <div class="portal-sidebar-backdrop" x-show="open && !isDesktop" x-cloak @click="closeDrawer()"></div>

        <aside
            id="portal-sidebar-nav"
            class="portal-sidebar"
            :class="open && !isDesktop ? 'is-open' : ''"
            :inert="!isDesktop && !open"
            x-ref="drawer"
            aria-label="{{ __('app.nav.portal_navigation') }}"
        >
            <div class="portal-sidebar__mobile-head">
                <strong>{{ $isAdmin ? __('portal.admin_label') : __('portal.vendor_label') }}</strong>
                <button type="button" class="btn btn--ghost btn--icon" @click="closeDrawer()" aria-label="{{ __('portal.close_menu') }}">
                    <x-ui.icon name="x" :size="18" />
                </button>
            </div>

            @if ($isAdmin)
                <div class="portal-sidebar__group">
                    <span class="portal-sidebar__label">{{ __('portal.groups.main') }}</span>
                    <a href="{{ route('admin.dashboard') }}" class="portal-sidebar__link {{ request()->routeIs('admin.dashboard') ? 'is-active' : '' }}" @if (request()->routeIs('admin.dashboard')) aria-current="page" @endif>
                        <span class="portal-sidebar__link-left"><x-ui.icon name="layout-dashboard" :size="16" /><span>{{ __('portal.nav.dashboard') }}</span></span>
                    </a>
                    <a href="{{ route('admin.reports.monthly') }}" class="portal-sidebar__link {{ request()->routeIs('admin.reports.*') ? 'is-active' : '' }}" @if (request()->routeIs('admin.reports.*')) aria-current="page" @endif>
                        <span class="portal-sidebar__link-left"><x-ui.icon name="bar-chart-2" :size="16" /><span>{{ __('portal.nav.monthly_reports') }}</span></span>
                    </a>
                </div>

                <div class="portal-sidebar__group">
                    <span class="portal-sidebar__label">{{ __('portal.groups.commerce') }}</span>
                    <a href="{{ route('admin.vendors.index') }}" class="portal-sidebar__link {{ request()->routeIs('admin.vendors.*') ? 'is-active' : '' }}" @if (request()->routeIs('admin.vendors.*')) aria-current="page" @endif>
                        <span class="portal-sidebar__link-left"><x-ui.icon name="store" :size="16" /><span>{{ __('portal.nav.vendors') }}</span></span>
                        @if (($sharedPendingShopsCount ?? 0) > 0)
                            <span class="badge badge--warning t-num">{{ $sharedPendingShopsCount }}</span>
                        @endif
                    </a>
                    <a href="{{ route('admin.orders.index') }}" class="portal-sidebar__link {{ request()->routeIs('admin.orders.*') ? 'is-active' : '' }}" @if (request()->routeIs('admin.orders.*')) aria-current="page" @endif>
                        <span class="portal-sidebar__link-left"><x-ui.icon name="truck" :size="16" /><span>{{ __('portal.nav.orders_shipping') }}</span></span>
                    </a>
                    <a href="{{ route('admin.products.index') }}" class="portal-sidebar__link {{ request()->routeIs('admin.products.*') ? 'is-active' : '' }}" @if (request()->routeIs('admin.products.*')) aria-current="page" @endif>
                        <span class="portal-sidebar__link-left"><x-ui.icon name="package" :size="16" /><span>{{ __('portal.nav.products') }}</span></span>
                    </a>
                </div>

                <div class="portal-sidebar__group">
                    <span class="portal-sidebar__label">{{ __('portal.groups.master') }}</span>
                    <a href="{{ route('admin.users.index') }}" class="portal-sidebar__link {{ request()->routeIs('admin.users.*') ? 'is-active' : '' }}" @if (request()->routeIs('admin.users.*')) aria-current="page" @endif>
                        <span class="portal-sidebar__link-left"><x-ui.icon name="users" :size="16" /><span>{{ __('portal.nav.users') }}</span></span>
                    </a>
                    <a href="{{ route('admin.categories.index') }}" class="portal-sidebar__link {{ request()->routeIs('admin.categories.*') ? 'is-active' : '' }}" @if (request()->routeIs('admin.categories.*')) aria-current="page" @endif>
                        <span class="portal-sidebar__link-left"><x-ui.icon name="tag" :size="16" /><span>{{ __('portal.nav.categories') }}</span></span>
                    </a>
                    <a href="{{ route('admin.brands.index') }}" class="portal-sidebar__link {{ request()->routeIs('admin.brands.*') ? 'is-active' : '' }}" @if (request()->routeIs('admin.brands.*')) aria-current="page" @endif>
                        <span class="portal-sidebar__link-left"><x-ui.icon name="bookmark" :size="16" /><span>{{ __('portal.nav.brands') }}</span></span>
                    </a>
                    <a href="{{ route('admin.units.index') }}" class="portal-sidebar__link {{ request()->routeIs('admin.units.*') ? 'is-active' : '' }}" @if (request()->routeIs('admin.units.*')) aria-current="page" @endif>
                        <span class="portal-sidebar__link-left"><x-ui.icon name="ruler" :size="16" /><span>{{ __('portal.nav.units') }}</span></span>
                    </a>
                    <a href="{{ route('admin.regions.index') }}" class="portal-sidebar__link {{ request()->routeIs('admin.regions.*') ? 'is-active' : '' }}" @if (request()->routeIs('admin.regions.*')) aria-current="page" @endif>
                        <span class="portal-sidebar__link-left"><x-ui.icon name="map-pin" :size="16" /><span>{{ __('portal.nav.regions') }}</span></span>
                    </a>
                    <a href="{{ route('admin.payment_methods.index') }}" class="portal-sidebar__link {{ request()->routeIs('admin.payment_methods.*') ? 'is-active' : '' }}" @if (request()->routeIs('admin.payment_methods.*')) aria-current="page" @endif>
                        <span class="portal-sidebar__link-left"><x-ui.icon name="credit-card" :size="16" /><span>{{ __('portal.nav.payment_methods') }}</span></span>
                    </a>
                </div>

                <div class="portal-sidebar__group">
                    <span class="portal-sidebar__label">{{ __('portal.groups.system') }}</span>
                    <a href="{{ route('admin.feedback.index') }}" class="portal-sidebar__link {{ request()->routeIs('admin.feedback.*') ? 'is-active' : '' }}" @if (request()->routeIs('admin.feedback.*')) aria-current="page" @endif>
                        <span class="portal-sidebar__link-left"><x-ui.icon name="message-square" :size="16" /><span>{{ __('portal.nav.feedback') }}</span></span>
                    </a>
                    <a href="{{ route('admin.settings.edit') }}" class="portal-sidebar__link {{ request()->routeIs('admin.settings.*') ? 'is-active' : '' }}" @if (request()->routeIs('admin.settings.*')) aria-current="page" @endif>
                        <span class="portal-sidebar__link-left"><x-ui.icon name="settings" :size="16" /><span>{{ __('portal.nav.settings') }}</span></span>
                    </a>
                    <a href="{{ route('admin.audit_logs.index') }}" class="portal-sidebar__link {{ request()->routeIs('admin.audit_logs.*') ? 'is-active' : '' }}" @if (request()->routeIs('admin.audit_logs.*')) aria-current="page" @endif>
                        <span class="portal-sidebar__link-left"><x-ui.icon name="file-text" :size="16" /><span>{{ __('portal.nav.audit_logs') }}</span></span>
                    </a>
                    <a href="{{ route('admin.backups.index') }}" class="portal-sidebar__link {{ request()->routeIs('admin.backups.*') ? 'is-active' : '' }}" @if (request()->routeIs('admin.backups.*')) aria-current="page" @endif>
                        <span class="portal-sidebar__link-left"><x-ui.icon name="database" :size="16" /><span>{{ __('portal.nav.backups') }}</span></span>
                    </a>
                </div>
            @else
                <div class="portal-sidebar__group">
                    <span class="portal-sidebar__label">{{ auth()->user()->shop?->name ?? __('portal.vendor_label') }}</span>
                    <a href="{{ route('vendor.dashboard') }}" class="portal-sidebar__link {{ request()->routeIs('vendor.dashboard') ? 'is-active' : '' }}" @if (request()->routeIs('vendor.dashboard')) aria-current="page" @endif>
                        <span class="portal-sidebar__link-left"><x-ui.icon name="layout-dashboard" :size="16" /><span>{{ __('portal.nav.dashboard') }}</span></span>
                    </a>
                    <a href="{{ route('vendor.products.index') }}" class="portal-sidebar__link {{ request()->routeIs('vendor.products.*') ? 'is-active' : '' }}" @if (request()->routeIs('vendor.products.*')) aria-current="page" @endif>
                        <span class="portal-sidebar__link-left"><x-ui.icon name="package" :size="16" /><span>{{ __('portal.nav.my_products') }}</span></span>
                    </a>
                    <a href="{{ route('vendor.orders.index') }}" class="portal-sidebar__link {{ request()->routeIs('vendor.orders.*') ? 'is-active' : '' }}" @if (request()->routeIs('vendor.orders.*')) aria-current="page" @endif>
                        <span class="portal-sidebar__link-left"><x-ui.icon name="truck" :size="16" /><span>{{ __('portal.nav.orders_shipping') }}</span></span>
                    </a>
                    <a href="{{ route('vendor.reports.index') }}" class="portal-sidebar__link {{ request()->routeIs('vendor.reports.*') ? 'is-active' : '' }}" @if (request()->routeIs('vendor.reports.*')) aria-current="page" @endif>
                        <span class="portal-sidebar__link-left"><x-ui.icon name="bar-chart-2" :size="16" /><span>{{ __('portal.nav.monthly_reports') }}</span></span>
                    </a>
                    <a href="{{ route('vendor.profile.edit') }}" class="portal-sidebar__link {{ request()->routeIs('vendor.profile.*') ? 'is-active' : '' }}" @if (request()->routeIs('vendor.profile.*')) aria-current="page" @endif>
                        <span class="portal-sidebar__link-left"><x-ui.icon name="store" :size="16" /><span>{{ __('portal.nav.shop_profile') }}</span></span>
                    </a>
                </div>
            @endif

            <div class="mf-drawer__foot" x-show="!isDesktop" x-cloak>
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
                    <a href="{{ route('account.show') }}" class="btn btn--secondary btn--sm btn--block">
                        <x-ui.icon name="user" :size="15" />
                        <span>{{ __('app.nav.account') }}</span>
                    </a>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="btn btn--danger-ghost btn--sm btn--block">
                            <x-ui.icon name="log-out" :size="15" />
                            <span>{{ __('app.nav.logout') }}</span>
                        </button>
                    </form>
                </div>
            </div>
        </aside>

        <main id="main-content" class="portal-content">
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
        </main>
    </div>

    <x-ui.confirm-modal />

    @if (! empty($sharedAiWidgetConfig['enabled']))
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
