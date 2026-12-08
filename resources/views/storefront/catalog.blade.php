@extends('layouts.storefront')

@section('title', __('app.catalog.title'))

@section('content')
    @php
        use App\Support\Money;

        $activeFilterCount = ($filters['q'] !== '' ? 1 : 0)
            + ($filters['category'] !== '' ? 1 : 0)
            + ($filters['brand'] !== '' ? 1 : 0)
            + ($filters['city'] !== null ? 1 : 0);
        $hasActiveFilter = $activeFilterCount > 0;
        $formattedTaxRate = Money::formatRate($taxRate);
        $buyerCity = auth()->check() ? auth()->user()->city : null;
        $buyerCityId = auth()->check() ? auth()->user()->city_id : null;

        $activeCategoryObj = $filters['category'] !== '' ? $categories->firstWhere('slug', $filters['category']) : null;
        $activeBrandObj = $filters['brand'] !== '' ? $brands->firstWhere('slug', $filters['brand']) : null;
        $activeCityObj = $filters['city'] !== null ? $cities->firstWhere('id', $filters['city']) : null;
        $baseSort = $filters['sort'] !== 'latest' ? $filters['sort'] : null;
    @endphp

    <div x-data="responsiveDrawer(1024)" @keydown.window="handleKeydown($event)">
        <form action="{{ route('catalog.index') }}" method="GET" class="mobile-search" role="search">
            @if ($filters['category'] !== '')<input type="hidden" name="category" value="{{ $filters['category'] }}">@endif
            @if ($filters['brand'] !== '')<input type="hidden" name="brand" value="{{ $filters['brand'] }}">@endif
            @if ($filters['city'] !== null)<input type="hidden" name="city" value="{{ $filters['city'] }}">@endif
            @if ($baseSort)<input type="hidden" name="sort" value="{{ $baseSort }}">@endif

            <label for="mobile-search-input" class="sr-only">{{ __('app.nav.search_placeholder') }}</label>
            <input
                id="mobile-search-input"
                type="search"
                name="q"
                value="{{ $filters['q'] }}"
                class="form-field__input"
                placeholder="{{ __('app.nav.search_placeholder') }}"
            >
            <button type="submit" class="mobile-search__btn" aria-label="{{ __('app.nav.search_button') }}">
                <x-ui.icon name="search" :size="17" />
            </button>
        </form>

        <div class="catalog-toolbar">
            <div class="catalog-toolbar__meta">
                <h1>{{ __('app.catalog.title') }}</h1>
                <div class="catalog-toolbar__subline">
                    <p class="t-muted">{{ __('app.catalog.subtitle', ['count' => $products->total()]) }}</p>
                    @if ($buyerCity)
                        <span class="badge badge--brand">
                            <x-ui.icon name="map-pin" :size="12" />
                            <span>{{ __('app.catalog.cod_city_hint', ['city' => $buyerCity->name]) }}</span>
                        </span>
                    @endif
                </div>
            </div>

            <div class="catalog-toolbar__controls">
                <button
                    type="button"
                    class="btn btn--secondary btn--sm filter-toggle"
                    @click="openDrawer()"
                    :aria-expanded="open.toString()"
                    aria-controls="catalog-filter-sidebar"
                >
                    <x-ui.icon name="sliders-horizontal" :size="15" />
                    <span>{{ __('app.catalog.filter_button') }}</span>
                    @if ($activeFilterCount > 0)
                        <span class="filter-toggle__count">{{ $activeFilterCount }}</span>
                    @endif
                </button>

                <form action="{{ route('catalog.index') }}" method="GET">
                    @if ($filters['q'] !== '')
                        <input type="hidden" name="q" value="{{ $filters['q'] }}">
                    @endif
                    @if ($filters['category'] !== '')
                        <input type="hidden" name="category" value="{{ $filters['category'] }}">
                    @endif
                    @if ($filters['brand'] !== '')
                        <input type="hidden" name="brand" value="{{ $filters['brand'] }}">
                    @endif
                    @if ($filters['city'] !== null)
                        <input type="hidden" name="city" value="{{ $filters['city'] }}">
                    @endif

                    <label for="sort-select" class="sr-only">{{ __('app.catalog.sort_label') }}</label>
                    <select id="sort-select" name="sort" class="form-field__select catalog-toolbar__sort" x-data @change="$el.form.submit()">
                        <option value="latest" @selected($filters['sort'] === 'latest')>{{ __('app.catalog.sort_latest') }}</option>
                        <option value="price_asc" @selected($filters['sort'] === 'price_asc')>{{ __('app.catalog.sort_price_asc') }}</option>
                        <option value="price_desc" @selected($filters['sort'] === 'price_desc')>{{ __('app.catalog.sort_price_desc') }}</option>
                    </select>
                </form>
            </div>
        </div>

        @if ($hasActiveFilter)
            <div class="active-filters" role="region" aria-label="{{ __('app.catalog.active_filters') }}">
                <span class="active-filters__label">{{ __('app.catalog.active_filters') }}:</span>

                @if ($filters['q'] !== '')
                    <a
                        href="{{ route('catalog.index', array_filter(['category' => $filters['category'], 'brand' => $filters['brand'], 'city' => $filters['city'], 'sort' => $baseSort])) }}"
                        class="filter-chip"
                        aria-label="{{ __('app.catalog.remove_filter', ['label' => $filters['q']]) }}"
                    >
                        <span>"{{ $filters['q'] }}"</span>
                        <x-ui.icon name="x" :size="13" />
                    </a>
                @endif

                @if ($activeCategoryObj)
                    <a
                        href="{{ route('catalog.index', array_filter(['q' => $filters['q'], 'brand' => $filters['brand'], 'city' => $filters['city'], 'sort' => $baseSort])) }}"
                        class="filter-chip"
                        aria-label="{{ __('app.catalog.remove_filter', ['label' => $activeCategoryObj->name]) }}"
                    >
                        <span>{{ $activeCategoryObj->name }}</span>
                        <x-ui.icon name="x" :size="13" />
                    </a>
                @endif

                @if ($activeBrandObj)
                    <a
                        href="{{ route('catalog.index', array_filter(['q' => $filters['q'], 'category' => $filters['category'], 'city' => $filters['city'], 'sort' => $baseSort])) }}"
                        class="filter-chip"
                        aria-label="{{ __('app.catalog.remove_filter', ['label' => $activeBrandObj->name]) }}"
                    >
                        <span>{{ $activeBrandObj->name }}</span>
                        <x-ui.icon name="x" :size="13" />
                    </a>
                @endif

                @if ($activeCityObj)
                    <a
                        href="{{ route('catalog.index', array_filter(['q' => $filters['q'], 'category' => $filters['category'], 'brand' => $filters['brand'], 'sort' => $baseSort])) }}"
                        class="filter-chip"
                        aria-label="{{ __('app.catalog.remove_filter', ['label' => $activeCityObj->name]) }}"
                    >
                        <span>{{ $activeCityObj->name }}</span>
                        <x-ui.icon name="x" :size="13" />
                    </a>
                @endif

                <a href="{{ route('catalog.index') }}" class="btn btn--ghost btn--sm">
                    {{ __('app.catalog.reset_filter') }}
                </a>
            </div>
        @endif

        <div class="catalog-layout">
            <section aria-label="{{ __('app.catalog.title') }}">
                @if (auth()->check() && ! auth()->user()->isBuyer())
                    <div class="alert alert--info alert--compact mb-4">
                        <x-ui.icon name="info" :size="16" />
                        <span>{{ __('app.cart.buyer_only') }}</span>
                    </div>
                @endif

                @if ($products->isEmpty())
                    <div class="empty-state">
                        <div class="empty-state__icon">
                            <x-ui.icon name="package-x" :size="28" :stroke-width="1.6" />
                        </div>
                        <h2>{{ __('app.catalog.empty_title') }}</h2>
                        <p class="t-muted t-measure">{{ __('app.catalog.empty_desc') }}</p>
                        <a href="{{ route('catalog.index') }}" class="btn btn--secondary">{{ __('app.catalog.reset_filter') }}</a>
                    </div>
                @else
                    <div class="product-grid">
                        @foreach ($products as $product)
                            @php
                                $canCod = $buyerCityId !== null && $product->shop->city_id === $buyerCityId;
                                $isLowStock = $product->stock > 0 && $product->stock <= 5;
                            @endphp
                            <article class="product-card">
                                <a href="{{ route('catalog.show', $product->product_code) }}" class="product-card__media">
                                    <img
                                        src="{{ $product->image_url }}"
                                        alt="{{ $product->name }} ({{ $product->product_code }})"
                                        loading="lazy"
                                    >
                                </a>

                                <div class="product-card__meta">
                                    <span class="product-card__sku">{{ $product->product_code }}</span>
                                    <span class="t-caption">{{ $product->brand->name }}</span>
                                </div>

                                <h2 class="product-card__title">
                                    <a href="{{ route('catalog.show', $product->product_code) }}">{{ $product->name }}</a>
                                </h2>

                                <div class="product-card__vendor">
                                    <span class="product-card__vendor-info" title="{{ $product->shop->name }} - {{ $product->shop->city->name }}">
                                        <x-ui.icon name="map-pin" :size="13" />
                                        <span>{{ $product->shop->city->name }} &middot; {{ $product->shop->name }}</span>
                                    </span>
                                    @if ($canCod)
                                        <span class="badge badge--brand">{{ __('app.catalog.cod_badge') }}</span>
                                    @endif
                                </div>

                                <div class="product-card__price-block">
                                    <div class="product-card__price-row">
                                        <span class="product-card__price">{{ Money::idr($product->unit_price) }}</span>
                                        <span class="product-card__unit">/ {{ $product->unit->symbol }}</span>
                                    </div>
                                    <div class="product-card__subrow">
                                        <span>{{ __('app.catalog.tax_note', ['rate' => $formattedTaxRate]) }}</span>
                                        @if ($product->stock <= 0)
                                            <span class="badge badge--danger">{{ __('app.catalog.stock_empty') }}</span>
                                        @elseif ($isLowStock)
                                            <span class="badge badge--warning">{{ __('app.catalog.stock_low', ['count' => $product->stock]) }}</span>
                                        @else
                                            <span class="t-num">{{ __('app.catalog.stock_available', ['count' => $product->stock]) }}</span>
                                        @endif
                                    </div>
                                </div>

                                <div class="product-card__actions">
                                    <a href="{{ route('catalog.show', $product->product_code) }}" class="btn btn--subtle btn--sm">
                                        <span>{{ __('app.catalog.view') }}</span>
                                    </a>

                                    <form method="POST" action="{{ route('cart.items.store') }}">
                                        @csrf
                                        <input type="hidden" name="product_id" value="{{ $product->id }}">
                                        <input type="hidden" name="quantity" value="1">
                                        <button
                                            type="submit"
                                            class="btn btn--primary btn--sm btn--block"
                                            @disabled($product->stock <= 0 || (auth()->check() && ! auth()->user()->isBuyer()))
                                            @if (auth()->check() && ! auth()->user()->isBuyer())
                                                title="{{ __('app.cart.buyer_only') }}"
                                            @elseif ($product->stock <= 0)
                                                title="{{ __('app.catalog.stock_empty') }}"
                                            @endif
                                        >
                                            <x-ui.icon name="shopping-cart" :size="15" />
                                            <span>{{ __('app.catalog.buy') }}</span>
                                        </button>
                                    </form>
                                </div>
                            </article>
                        @endforeach
                    </div>

                    {{ $products->links() }}
                @endif
            </section>

            <div class="catalog-drawer-backdrop" x-show="open && !isDesktop" x-cloak @click="closeDrawer()"></div>

            <aside
                id="catalog-filter-sidebar"
                class="catalog-sidebar"
                :class="open && !isDesktop ? 'is-open' : ''"
                :inert="!isDesktop && !open"
                x-ref="drawer"
                aria-label="{{ __('app.catalog.filter_drawer_title') }}"
            >
                <div class="catalog-sidebar__mobile-head">
                    <strong>{{ __('app.catalog.filter_drawer_title') }}</strong>
                    <button
                        type="button"
                        class="btn btn--ghost btn--icon"
                        @click="closeDrawer()"
                        aria-label="{{ __('app.catalog.close_filter') }}"
                    >
                        <x-ui.icon name="x" :size="18" />
                    </button>
                </div>

                <div class="catalog-sidebar__group">
                    <h2 class="catalog-sidebar__title">{{ __('app.catalog.categories') }}</h2>
                    <ul class="catalog-sidebar__list">
                        <li>
                            <a
                                href="{{ route('catalog.index', array_filter(['q' => $filters['q'], 'brand' => $filters['brand'], 'city' => $filters['city'], 'sort' => $baseSort])) }}"
                                class="catalog-sidebar__item {{ $filters['category'] === '' ? 'is-active' : '' }}"
                                @if ($filters['category'] === '') aria-current="true" @endif
                            >
                                <span>{{ __('app.catalog.all_categories') }}</span>
                                <span class="catalog-sidebar__count">{{ $categories->sum('products_count') }}</span>
                            </a>
                        </li>
                        @foreach ($categories as $category)
                            <li>
                                <a
                                    href="{{ route('catalog.index', array_filter(['q' => $filters['q'], 'category' => $category->slug, 'brand' => $filters['brand'], 'city' => $filters['city'], 'sort' => $baseSort])) }}"
                                    class="catalog-sidebar__item {{ $filters['category'] === $category->slug ? 'is-active' : '' }}"
                                    @if ($filters['category'] === $category->slug) aria-current="true" @endif
                                >
                                    <span>{{ $category->name }}</span>
                                    <span class="catalog-sidebar__count">{{ $category->products_count }}</span>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </div>

                <div class="catalog-sidebar__group">
                    <h2 class="catalog-sidebar__title">{{ __('app.catalog.brands') }}</h2>
                    <ul class="catalog-sidebar__list">
                        <li>
                            <a
                                href="{{ route('catalog.index', array_filter(['q' => $filters['q'], 'category' => $filters['category'], 'city' => $filters['city'], 'sort' => $baseSort])) }}"
                                class="catalog-sidebar__item {{ $filters['brand'] === '' ? 'is-active' : '' }}"
                                @if ($filters['brand'] === '') aria-current="true" @endif
                            >
                                <span>{{ __('app.catalog.all_brands') }}</span>
                            </a>
                        </li>
                        @foreach ($brands as $brand)
                            @if ($brand->products_count > 0)
                                <li>
                                    <a
                                        href="{{ route('catalog.index', array_filter(['q' => $filters['q'], 'category' => $filters['category'], 'brand' => $brand->slug, 'city' => $filters['city'], 'sort' => $baseSort])) }}"
                                        class="catalog-sidebar__item {{ $filters['brand'] === $brand->slug ? 'is-active' : '' }}"
                                        @if ($filters['brand'] === $brand->slug) aria-current="true" @endif
                                    >
                                        <span>{{ $brand->name }}</span>
                                        <span class="catalog-sidebar__count">{{ $brand->products_count }}</span>
                                    </a>
                                </li>
                            @endif
                        @endforeach
                    </ul>
                </div>

                <div class="catalog-sidebar__group">
                    <h2 class="catalog-sidebar__title">{{ __('app.catalog.cities') }}</h2>
                    <ul class="catalog-sidebar__list">
                        <li>
                            <a
                                href="{{ route('catalog.index', array_filter(['q' => $filters['q'], 'category' => $filters['category'], 'brand' => $filters['brand'], 'sort' => $baseSort])) }}"
                                class="catalog-sidebar__item {{ $filters['city'] === null ? 'is-active' : '' }}"
                                @if ($filters['city'] === null) aria-current="true" @endif
                            >
                                <span>{{ __('app.catalog.all_cities') }}</span>
                            </a>
                        </li>
                        @foreach ($cities as $city)
                            <li>
                                <a
                                    href="{{ route('catalog.index', array_filter(['q' => $filters['q'], 'category' => $filters['category'], 'brand' => $filters['brand'], 'city' => $city->id, 'sort' => $baseSort])) }}"
                                    class="catalog-sidebar__item {{ $filters['city'] === $city->id ? 'is-active' : '' }}"
                                    @if ($filters['city'] === $city->id) aria-current="true" @endif
                                >
                                    <span>{{ $city->name }}</span>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </div>

                @if ($hasActiveFilter)
                    <a href="{{ route('catalog.index') }}" class="btn btn--secondary btn--sm btn--block">
                        {{ __('app.catalog.reset_filter') }}
                    </a>
                @endif
            </aside>
        </div>
    </div>
@endsection
