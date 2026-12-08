@extends('layouts.storefront')

@section('title', __('app.checkout.success_title'))

@section('content')
    @php use App\Support\Money; @endphp

    <div class="success-banner">
        <div class="success-banner__icon">
            <x-ui.icon name="check-circle" :size="30" />
        </div>
        <h1>{{ __('app.checkout.success_title') }}</h1>
        <p class="t-muted t-measure">{{ __('app.checkout.success_subtitle', ['code' => $group->group_code]) }}</p>
        <div class="success-banner__actions">
            <a href="{{ route('orders.index') }}" class="btn btn--primary">{{ __('app.checkout.view_orders') }}</a>
            <a href="{{ route('catalog.index') }}" class="btn btn--secondary">{{ __('app.cart.continue_shopping') }}</a>
        </div>
    </div>

    <div class="order-list">
        @foreach ($group->orders as $order)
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
                        <div class="t-caption">{{ __('app.checkout.item_count', ['count' => $order->items->count()]) }} &middot; {{ $order->snapshot_city_name }}</div>
                    </div>
                    <div class="t-right t-num">
                        <div class="t-caption">
                            {{ __('app.checkout.price_breakdown_inline', ['subtotal' => Money::idr($order->subtotal_amount), 'rate' => Money::formatRate($order->tax_rate_percent), 'tax' => Money::idr($order->tax_amount)]) }}
                        </div>
                        <div class="t-price-lg">{{ Money::idr($order->grand_total) }}</div>
                    </div>
                </div>

                <div class="order-card__foot">
                    <span class="t-caption">
                        {{ __('app.orders.email_status') }}:
                        @if ($order->report?->email_status === 'sent')
                            <span class="badge badge--success">{{ __('app.orders.email_sent') }}</span>
                        @elseif ($order->report?->email_status === 'failed')
                            <span class="badge badge--warning">{{ __('app.orders.email_failed') }}</span>
                        @else
                            <span class="badge badge--neutral">{{ __('app.orders.email_pending') }}</span>
                        @endif
                    </span>

                    <div class="order-card__actions">
                        <a href="{{ route('orders.show', $order->order_number) }}" class="btn btn--secondary btn--sm">
                            {{ __('app.orders.view_detail') }}
                        </a>
                        <a href="{{ route('orders.report.download', $order->order_number) }}" class="btn btn--primary btn--sm">
                            <x-ui.icon name="download" :size="15" />
                            <span>{{ __('app.checkout.download_pdf') }}</span>
                        </a>
                        @if ($order->report?->email_status !== 'sent')
                            <form method="POST" action="{{ route('orders.report.resend', $order->order_number) }}">
                                @csrf
                                <button type="submit" class="btn btn--secondary btn--sm">
                                    <x-ui.icon name="mail" :size="15" />
                                    <span>{{ __('app.checkout.resend_email') }}</span>
                                </button>
                            </form>
                        @endif
                    </div>
                </div>
            </article>
        @endforeach
    </div>
@endsection
