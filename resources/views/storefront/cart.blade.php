@extends('layouts.storefront')

@section('title', __('app.cart.title'))

@section('content')
    @php
        use App\Support\Money;
        $formattedRate = Money::formatRate($summary['tax_rate_percent']);
    @endphp

    <div class="page-head">
        <div class="page-head__text">
            <h1>{{ __('app.cart.title') }}</h1>
            <p class="t-muted">{{ __('app.cart.subtitle') }}</p>
        </div>
        @if (! empty($summary['groups']))
            <a href="{{ route('catalog.index') }}" class="btn btn--secondary btn--sm">
                {{ __('app.cart.continue_shopping') }}
            </a>
        @endif
    </div>

    @if (empty($summary['groups']))
        <div class="empty-state">
            <div class="empty-state__icon">
                <x-ui.icon name="shopping-cart" :size="28" :stroke-width="1.6" />
            </div>
            <h2>{{ __('app.cart.empty_title') }}</h2>
            <p class="t-muted t-measure">{{ __('app.cart.empty_desc') }}</p>
            <a href="{{ route('catalog.index') }}" class="btn btn--primary">{{ __('app.cart.browse_catalog') }}</a>
        </div>
    @else
        <div class="split-layout" x-data="{ busy: false }" :class="busy ? 'is-busy' : ''" :aria-busy="busy.toString()">
            <div class="cart-groups">
                @foreach ($summary['groups'] as $group)
                    @php $shop = $group['shop']; @endphp
                    <section class="cart-shop" aria-label="{{ $shop->name }}">
                        <div class="cart-shop__head">
                            <div class="cart-shop__identity">
                                <form method="POST" action="{{ route('cart.shops.select', $shop->id) }}" @submit="busy = true">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="is_selected" value="{{ $group['all_selected'] ? '0' : '1' }}">
                                    <label class="checkbox-inline cart-shop__check">
                                        <input
                                            type="checkbox"
                                            @checked($group['all_selected'])
                                            :disabled="busy"
                                            @change="busy = true; $el.form.submit()"
                                            aria-label="{{ __('app.cart.select_all_shop') }} {{ $shop->name }}"
                                        >
                                        <x-ui.icon name="store" :size="16" />
                                        <span>{{ $shop->name }}</span>
                                    </label>
                                </form>
                                <span class="badge badge--neutral">
                                    <x-ui.icon name="map-pin" :size="12" />
                                    <span>{{ $shop->city->name }}</span>
                                </span>
                            </div>

                            @if ($buyerCityName === null)
                                <span class="badge badge--warning">{{ __('app.cart.cod_set_city') }}</span>
                            @elseif ($group['cod_eligible'])
                                <span class="badge badge--brand">{{ __('app.cart.cod_eligible') }}</span>
                            @else
                                <span class="badge badge--neutral">{{ __('app.cart.cod_prepaid_only') }}</span>
                            @endif
                        </div>

                        <div class="cart-shop__items">
                            @foreach ($group['items'] as $entry)
                                @php
                                    $item = $entry['item'];
                                    $product = $entry['product'];
                                    $isInvalid = $item->is_selected && ! $entry['is_available'];
                                @endphp
                                <div class="cart-item {{ $isInvalid ? 'cart-item--invalid' : '' }}">
                                    <div class="cart-item__main">
                                        <form method="POST" action="{{ route('cart.items.update', $item->id) }}" @submit="busy = true">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="is_selected" value="{{ $item->is_selected ? '0' : '1' }}">
                                            <label class="checkbox-hit">
                                                <input
                                                    type="checkbox"
                                                    @checked($item->is_selected)
                                                    :disabled="busy"
                                                    @change="busy = true; $el.form.submit()"
                                                    aria-label="{{ __('app.cart.select_item', ['name' => $product->name]) }}"
                                                >
                                            </label>
                                        </form>

                                        <a href="{{ route('catalog.show', $product->product_code) }}" class="cart-item__thumb">
                                            <img src="{{ $product->image_url }}" alt="{{ $product->name }}">
                                        </a>

                                        <div class="cart-item__info">
                                            <a href="{{ route('catalog.show', $product->product_code) }}">{{ $product->name }}</a>
                                            <div class="cart-item__meta">
                                                <span class="t-code">{{ $product->product_code }}</span>
                                                <span>&middot; {{ $product->brand->name }}</span>
                                                <span>&middot; {{ $product->unit->name }}</span>
                                                <span>&middot; {{ __('app.cart.stock_limit', ['count' => $product->stock]) }}</span>
                                            </div>
                                            @if (! $entry['is_available'])
                                                <span class="form-field__error" role="alert">{{ __('app.cart.unavailable_item') }}</span>
                                            @endif
                                        </div>
                                    </div>

                                    <div class="cart-item__controls">
                                        <div class="cart-item__unit-price">
                                            <span class="t-caption">{{ __('app.cart.unit_price') }}</span>
                                            <span>{{ Money::idr($product->unit_price) }}</span>
                                        </div>

                                        <div class="qty-stepper" aria-label="{{ __('app.cart.quantity') }}">
                                            <form method="POST" action="{{ route('cart.items.update', $item->id) }}" @submit="busy = true">
                                                @csrf
                                                @method('PATCH')
                                                <input type="hidden" name="quantity" value="{{ max(1, $item->quantity - 1) }}">
                                                <button type="submit" @disabled($item->quantity <= 1) :disabled="busy || {{ $item->quantity <= 1 ? 'true' : 'false' }}" aria-label="{{ __('app.cart.decrease_qty') }}">
                                                    <x-ui.icon name="minus" :size="14" />
                                                </button>
                                            </form>

                                            <span class="qty-stepper__value">{{ $item->quantity }}</span>

                                            <form method="POST" action="{{ route('cart.items.update', $item->id) }}" @submit="busy = true">
                                                @csrf
                                                @method('PATCH')
                                                <input type="hidden" name="quantity" value="{{ $item->quantity + 1 }}">
                                                <button type="submit" @disabled($item->quantity >= $product->stock) :disabled="busy || {{ $item->quantity >= $product->stock ? 'true' : 'false' }}" aria-label="{{ __('app.cart.increase_qty') }}">
                                                    <x-ui.icon name="plus" :size="14" />
                                                </button>
                                            </form>
                                        </div>

                                        <div class="cart-item__subtotal">
                                            {{ Money::idr($entry['line_total']) }}
                                        </div>

                                        <form
                                            method="POST"
                                            action="{{ route('cart.items.destroy', $item->id) }}"
                                            class="cart-item__remove"
                                            @submit.prevent="$dispatch('open-confirm', { form: $el, title: @js(__('app.confirm.remove_cart_title')), message: @js(__('app.confirm.remove_cart_message', ['name' => $product->name])), confirmLabel: @js(__('app.cart.remove')), variant: 'danger' })"
                                        >
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn--danger-ghost btn--icon" :disabled="busy" aria-label="{{ __('app.cart.remove') }} {{ $product->name }}" title="{{ __('app.cart.remove') }}">
                                                <x-ui.icon name="trash-2" :size="16" />
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            @endforeach
                        </div>

                        <div class="cart-shop__foot">
                            <span>{{ __('app.cart.shop_subtotal') }}: <strong>{{ Money::idr($group['subtotal']) }}</strong></span>
                            <span>{{ __('app.cart.shop_tax', ['rate' => $formattedRate]) }}: <strong>{{ Money::idr($group['tax_amount']) }}</strong></span>
                        </div>
                    </section>
                @endforeach
            </div>

            <aside class="summary-panel" aria-label="{{ __('app.cart.summary_title') }}">
                <h2>{{ __('app.cart.summary_title') }}</h2>
                <p class="t-caption">
                    {{ __('app.cart.selected_summary', ['units' => $summary['selected_units_count'], 'shops' => $summary['selected_shops_count']]) }}
                </p>

                <div class="summary-panel__rows">
                    <div class="summary-panel__row">
                        <span>{{ __('app.cart.subtotal_dpp') }}</span>
                        <span>{{ Money::idr($summary['subtotal']) }}</span>
                    </div>
                    <div class="summary-panel__row">
                        <span>{{ __('app.cart.tax_line', ['rate' => $formattedRate]) }}</span>
                        <span>{{ Money::idr($summary['tax_amount']) }}</span>
                    </div>
                    <div class="summary-panel__row summary-panel__row--total">
                        <span>{{ __('app.cart.grand_total') }}</span>
                        <span>{{ Money::idr($summary['grand_total']) }}</span>
                    </div>
                </div>

                @if ($summary['selected_shops_count'] > 1)
                    <div class="alert alert--info alert--compact">
                        <x-ui.icon name="info" :size="15" />
                        <span>{{ __('app.cart.split_note', ['shops' => $summary['selected_shops_count']]) }}</span>
                    </div>
                @endif

                @if ($summary['selected_items_count'] > 0 && ! $summary['has_unavailable_selected'])
                    <a href="{{ route('checkout.show') }}" class="btn btn--primary btn--lg btn--block">
                        <span>{{ __('app.cart.proceed_checkout') }}</span>
                        <x-ui.icon name="arrow-right" :size="16" />
                    </a>
                @else
                    <p class="t-caption t-danger">
                        {{ $summary['has_unavailable_selected'] ? __('app.cart.fix_unavailable') : __('app.errors.no_selected_items') }}
                    </p>
                    <button type="button" class="btn btn--primary btn--lg btn--block" disabled>
                        {{ __('app.cart.proceed_checkout') }}
                    </button>
                @endif
            </aside>
        </div>
    @endif
@endsection
