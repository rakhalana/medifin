@extends('layouts.storefront')

@section('title', $product->name)

@section('content')
    @php
        use App\Support\Money;
        $formattedRate = Money::formatRate($taxRate);
        $maxQty = max(1, (int) $product->stock);
    @endphp

    <a href="{{ route('catalog.index') }}" class="breadcrumb-link">
        <x-ui.icon name="arrow-left" :size="16" />
        <span>{{ __('app.catalog.detail.back_to_catalog') }}</span>
    </a>

    <div class="detail-grid">
        <div class="detail-media">
            <img src="{{ $product->image_url }}" alt="{{ $product->name }} ({{ $product->product_code }})">
        </div>

        <div class="detail-info">
            <div class="detail-info__badges">
                <span class="product-card__sku">{{ $product->product_code }}</span>
                <span class="badge badge--neutral">{{ $product->category->name }}</span>
                <span class="badge badge--neutral">{{ $product->brand->name }}</span>
                @if ($product->stock <= 0)
                    <span class="badge badge--danger">{{ __('app.catalog.stock_empty') }}</span>
                @elseif ($product->stock <= 5)
                    <span class="badge badge--warning">{{ __('app.catalog.stock_low', ['count' => $product->stock]) }}</span>
                @else
                    <span class="badge badge--success">{{ __('app.catalog.stock_available', ['count' => $product->stock]) }}</span>
                @endif
            </div>

            <h1 class="t-display">{{ $product->name }}</h1>

            <div class="price-breakdown">
                <div class="price-breakdown__head">
                    <span class="t-caption">{{ __('app.catalog.detail.price_before_tax') }}</span>
                    <div class="price-breakdown__main">
                        <span>{{ Money::idr($product->unit_price) }}</span>
                        <span class="t-muted">/ {{ $product->unit->name }}</span>
                    </div>
                </div>

                <div class="price-breakdown__rows">
                    <div class="price-breakdown__row">
                        <span>{{ __('app.catalog.detail.estimated_tax', ['rate' => $formattedRate]) }}</span>
                        <span>{{ Money::idr($estimatedTax) }}</span>
                    </div>
                    <div class="price-breakdown__row price-breakdown__row--total">
                        <span>{{ __('app.catalog.detail.estimated_total', ['unit' => $product->unit->symbol]) }}</span>
                        <span>{{ Money::idr($estimatedTotal) }}</span>
                    </div>
                </div>

                @if (! auth()->check() || auth()->user()->isBuyer())
                    <form
                        method="POST"
                        action="{{ route('cart.items.store') }}"
                        class="buy-form"
                        x-data="{ qty: 1, max: {{ $maxQty }}, submitting: false }"
                        @submit="submitting = true"
                    >
                        @csrf
                        <input type="hidden" name="product_id" value="{{ $product->id }}">

                        <div class="buy-form__qty">
                            <label for="detail-qty" class="form-field__label">{{ __('app.catalog.detail.quantity') }}</label>
                            <div class="qty-stepper">
                                <button
                                    type="button"
                                    @click="qty = Math.max(1, Number(qty) - 1)"
                                    :disabled="qty <= 1 || {{ $product->stock <= 0 ? 'true' : 'false' }}"
                                    aria-label="{{ __('app.cart.decrease_qty') }}"
                                >
                                    <x-ui.icon name="minus" :size="15" />
                                </button>
                                <input
                                    id="detail-qty"
                                    type="number"
                                    name="quantity"
                                    value="1"
                                    min="1"
                                    max="{{ $maxQty }}"
                                    x-model.number="qty"
                                    @change="qty = Math.min(max, Math.max(1, Number(qty) || 1))"
                                    class="qty-stepper__input"
                                    @disabled($product->stock <= 0)
                                >
                                <button
                                    type="button"
                                    @click="qty = Math.min(max, Number(qty) + 1)"
                                    :disabled="qty >= max || {{ $product->stock <= 0 ? 'true' : 'false' }}"
                                    aria-label="{{ __('app.cart.increase_qty') }}"
                                >
                                    <x-ui.icon name="plus" :size="15" />
                                </button>
                            </div>
                        </div>

                        <button
                            type="submit"
                            class="btn btn--primary btn--lg buy-form__submit"
                            @disabled($product->stock <= 0)
                            :disabled="submitting || {{ $product->stock <= 0 ? 'true' : 'false' }}"
                        >
                            <x-ui.icon name="shopping-cart" :size="18" />
                            <span>{{ auth()->check() ? __('app.catalog.detail.add_to_cart') : __('app.catalog.detail.login_to_buy') }}</span>
                        </button>
                    </form>
                @else
                    <div class="alert alert--info">
                        <x-ui.icon name="info" :size="18" />
                        <span>{{ __('app.cart.buyer_only') }}</span>
                    </div>
                @endif
            </div>

            <div class="spec-list">
                <h2>{{ __('app.catalog.detail.specs_title') }}</h2>
                <dl>
                    <div class="spec-list__row">
                        <dt>{{ __('app.catalog.detail.sku') }}</dt>
                        <dd class="t-code">{{ $product->product_code }}</dd>
                    </div>
                    <div class="spec-list__row">
                        <dt>{{ __('app.catalog.detail.category') }}</dt>
                        <dd>{{ $product->category->name }}</dd>
                    </div>
                    <div class="spec-list__row">
                        <dt>{{ __('app.catalog.detail.brand') }}</dt>
                        <dd>{{ $product->brand->name }}{{ $product->brand->country ? ' ('.$product->brand->country.')' : '' }}</dd>
                    </div>
                    <div class="spec-list__row">
                        <dt>{{ __('app.catalog.detail.unit') }}</dt>
                        <dd>{{ $product->unit->name }} ({{ $product->unit->symbol }})</dd>
                    </div>
                    <div class="spec-list__row">
                        <dt>{{ __('app.catalog.detail.stock') }}</dt>
                        <dd class="t-num">{{ $product->stock }} {{ $product->unit->symbol }}</dd>
                    </div>
                    <div class="spec-list__row">
                        <dt>{{ __('app.catalog.detail.vendor') }}</dt>
                        <dd>{{ $product->shop->name }}</dd>
                    </div>
                    <div class="spec-list__row">
                        <dt>{{ __('app.catalog.detail.vendor_city') }}</dt>
                        <dd>{{ $product->shop->city->name }}, {{ $product->shop->city->province->name }}</dd>
                    </div>
                    <div class="spec-list__row">
                        <dt>{{ __('app.catalog.detail.cod_status') }}</dt>
                        <dd>
                            @auth
                                @if ($codEligible)
                                    <span class="badge badge--brand">{{ __('app.catalog.detail.cod_available') }}</span>
                                @else
                                    <span class="badge badge--neutral">{{ __('app.catalog.detail.cod_unavailable') }}</span>
                                @endif
                            @else
                                <span>{{ __('app.catalog.detail.cod_guest_note', ['city' => $product->shop->city->name]) }}</span>
                            @endauth
                        </dd>
                    </div>
                </dl>
            </div>
        </div>
    </div>

    @if ($product->description)
        <section class="detail-section">
            <div class="card">
                <h2 class="mb-3">{{ __('app.catalog.detail.description_title') }}</h2>
                <p class="t-secondary t-measure">{{ $product->description }}</p>
            </div>
        </section>
    @endif

    @if ($relatedProducts->isNotEmpty())
        <section class="detail-section">
            <h2>{{ __('app.catalog.detail.related_title') }}</h2>
            <div class="product-grid">
                @foreach ($relatedProducts as $rel)
                    <article class="product-card">
                        <a href="{{ route('catalog.show', $rel->product_code) }}" class="product-card__media">
                            <img src="{{ $rel->image_url }}" alt="{{ $rel->name }}" loading="lazy">
                        </a>
                        <div class="product-card__meta">
                            <span class="product-card__sku">{{ $rel->product_code }}</span>
                            <span class="t-caption">{{ $rel->brand->name }}</span>
                        </div>
                        <h3 class="product-card__title">
                            <a href="{{ route('catalog.show', $rel->product_code) }}">{{ $rel->name }}</a>
                        </h3>
                        <div class="product-card__price-block">
                            <div class="product-card__price-row">
                                <span class="product-card__price">{{ Money::idr($rel->unit_price) }}</span>
                                <span class="product-card__unit">/ {{ $rel->unit->symbol }}</span>
                            </div>
                        </div>
                        <a href="{{ route('catalog.show', $rel->product_code) }}" class="btn btn--subtle btn--sm btn--block">
                            {{ __('app.catalog.view') }}
                        </a>
                    </article>
                @endforeach
            </div>
        </section>
    @endif
@endsection
