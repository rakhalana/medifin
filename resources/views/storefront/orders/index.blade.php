@extends('layouts.storefront')

@section('title', __('app.orders.title'))

@section('content')
    @php
        use App\Support\Money;
        $statuses = ['', 'paid', 'cod_confirmed', 'processing', 'shipped', 'delivered', 'cancelled'];
    @endphp

    <div class="page-head">
        <div class="page-head__text">
            <h1>{{ __('app.orders.title') }}</h1>
            <p class="t-muted">{{ __('app.orders.subtitle') }}</p>
        </div>
        <a href="{{ route('catalog.index') }}" class="btn btn--secondary btn--sm">{{ __('app.cart.continue_shopping') }}</a>
    </div>

    <nav class="filter-pills" aria-label="{{ __('app.orders.status_filters') }}">
        @foreach ($statuses as $st)
            <a
                href="{{ route('orders.index', $st !== '' ? ['status' => $st] : []) }}"
                class="filter-pills__item {{ $activeStatus === $st ? 'is-active' : '' }}"
                @if ($activeStatus === $st) aria-current="true" @endif
            >
                {{ $st === '' ? __('app.common.all') : __('app.status.'.$st) }}
            </a>
        @endforeach
    </nav>

    @if ($orders->isEmpty())
        <div class="empty-state">
            <div class="empty-state__icon">
                <x-ui.icon name="package" :size="28" :stroke-width="1.6" />
            </div>
            <h2>{{ __('app.orders.empty_title') }}</h2>
            <p class="t-muted t-measure">{{ __('app.orders.empty_desc') }}</p>
            <a href="{{ route('catalog.index') }}" class="btn btn--primary">{{ __('app.cart.browse_catalog') }}</a>
        </div>
    @else
        <div class="order-list">
            @foreach ($orders as $order)
                <article class="order-card">
                    <div class="order-card__head">
                        <div class="order-card__meta">
                            <span class="t-code t-bold">{{ $order->order_number }}</span>
                            <x-ui.order-badge :status="$order->status" />
                            <span class="badge badge--neutral">
                                {{ $order->payment_type === 'prepaid' ? __('app.orders.prepaid') : __('app.orders.postpaid') }}
                            </span>
                        </div>
                        <span class="t-caption">{{ $order->created_at->format('d M Y, H:i') }}</span>
                    </div>

                    <div class="order-card__body">
                        <div>
                            <strong>{{ $order->snapshot_shop_name }}</strong>
                            <span class="t-muted"> &middot; {{ $order->snapshot_shop_city }}</span>
                            <div class="t-caption">
                                {{ $order->items->pluck('snapshot_product_name')->take(2)->implode(', ') }}
                                @if ($order->items->count() > 2)
                                    +{{ $order->items->count() - 2 }}
                                @endif
                            </div>
                        </div>
                        <div class="t-right t-num">
                            <span class="t-caption">{{ __('app.cart.grand_total') }}</span>
                            <div class="t-price-lg">{{ Money::idr($order->grand_total) }}</div>
                        </div>
                    </div>

                    <div class="order-card__foot">
                        <span class="t-caption">
                            {{ __('app.orders.group_code') }}: <span class="t-code">{{ $order->checkoutGroup?->group_code }}</span>
                        </span>
                        <div class="order-card__actions">
                            <a href="{{ route('orders.report.download', $order->order_number) }}" class="btn btn--secondary btn--sm">
                                <x-ui.icon name="download" :size="15" />
                                <span>PDF</span>
                            </a>
                            <a href="{{ route('orders.show', $order->order_number) }}" class="btn btn--primary btn--sm">
                                {{ __('app.orders.view_detail') }}
                            </a>
                        </div>
                    </div>
                </article>
            @endforeach
        </div>

        {{ $orders->links() }}
    @endif
@endsection
