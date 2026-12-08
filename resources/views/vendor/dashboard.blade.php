@extends('layouts.portal')

@section('title', __('portal.titles.vendor_dashboard'))

@section('content')
    @php use App\Support\Money; @endphp

    <div class="page-head">
        <div class="page-head__text">
            <div class="order-card__meta">
                <h1>{{ __('portal.titles.vendor_dashboard') }}</h1>
                <x-ui.order-badge :status="$shop->status" />
            </div>
            <p class="t-muted">{{ $shop->name }} &middot; {{ $shop->city->name }}, {{ $shop->city->province->name }}</p>
        </div>
        <a href="{{ route('vendor.products.create') }}" class="btn btn--primary btn--sm">
            <x-ui.icon name="plus" :size="16" />
            <span>{{ __('portal.actions.add_product') }}</span>
        </a>
    </div>

    <div class="stat-grid">
        <div class="stat-card">
            <div class="stat-card__top">
                <span class="t-caption">{{ __('portal.kpi.active_products') }}</span>
                <span class="stat-card__icon"><x-ui.icon name="package" :size="16" /></span>
            </div>
            <span class="stat-card__value">{{ $activeProductsCount }}</span>
        </div>
        <div class="stat-card">
            <div class="stat-card__top">
                <span class="t-caption">{{ __('portal.kpi.low_stock') }}</span>
                <span class="stat-card__icon {{ $lowStockCount > 0 ? 'stat-card__icon--warning' : '' }}"><x-ui.icon name="alert-triangle" :size="16" /></span>
            </div>
            <span class="stat-card__value">{{ $lowStockCount }}</span>
        </div>
        <div class="stat-card">
            <div class="stat-card__top">
                <span class="t-caption">{{ __('portal.kpi.awaiting_shipment') }}</span>
                <span class="stat-card__icon"><x-ui.icon name="truck" :size="16" /></span>
            </div>
            <span class="stat-card__value">{{ $awaitingShipmentCount }}</span>
        </div>
        <div class="stat-card">
            <div class="stat-card__top">
                <span class="t-caption">{{ __('portal.kpi.revenue_month', ['month' => $month]) }}</span>
                <span class="stat-card__icon stat-card__icon--brand"><x-ui.icon name="bar-chart-2" :size="16" /></span>
            </div>
            <span class="stat-card__value stat-card__value--currency">{{ Money::idr($monthTotals['grand_total']) }}</span>
            <span class="t-caption">{{ __('portal.kpi.revenue_caption', ['subtotal' => Money::idr($monthTotals['subtotal']), 'orders' => $monthTotals['active_orders']]) }}</span>
        </div>
    </div>

    <div class="two-col-grid">
        <section>
            <div class="page-head page-head--compact">
                <h2>{{ __('portal.titles.recent_orders') }}</h2>
                <a href="{{ route('vendor.orders.index') }}" class="btn btn--ghost btn--sm">{{ __('app.common.all') }}</a>
            </div>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th scope="col">{{ __('app.orders.order_number') }}</th>
                            <th scope="col">{{ __('portal.fields.status') }}</th>
                            <th scope="col" class="t-right">Total</th>
                            <th scope="col" class="t-right"><span class="sr-only">{{ __('portal.fields.actions') }}</span></th>
                        </tr>
                    </thead>
                    <tbody class="t-num">
                        @forelse ($recentOrders as $order)
                            <tr>
                                <td>
                                    <span class="t-code">{{ $order->order_number }}</span>
                                    <div class="t-caption">{{ $order->snapshot_name }} &middot; {{ $order->snapshot_city_name }}</div>
                                </td>
                                <td><x-ui.order-badge :status="$order->status" /></td>
                                <td class="t-right"><strong>{{ Money::idr($order->grand_total) }}</strong></td>
                                <td class="t-right">
                                    <a href="{{ route('vendor.orders.show', $order->order_number) }}" class="btn btn--secondary btn--sm">{{ __('portal.actions.detail') }}</a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="cell-empty">{{ __('portal.hints.no_data') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <section>
            <div class="page-head page-head--compact">
                <h2>{{ __('portal.titles.low_stock_alert') }}</h2>
                <a href="{{ route('vendor.products.index') }}" class="btn btn--ghost btn--sm">{{ __('app.common.all') }}</a>
            </div>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th scope="col">{{ __('portal.fields.product') }}</th>
                            <th scope="col" class="t-center">{{ __('portal.fields.stock') }}</th>
                            <th scope="col" class="t-right"><span class="sr-only">{{ __('portal.fields.actions') }}</span></th>
                        </tr>
                    </thead>
                    <tbody class="t-num">
                        @forelse ($lowStockProducts as $prod)
                            <tr>
                                <td>
                                    <strong>{{ $prod->name }}</strong>
                                    <div class="t-code t-caption">{{ $prod->product_code }}</div>
                                </td>
                                <td class="t-center">
                                    <span class="badge {{ $prod->stock <= 0 ? 'badge--danger' : 'badge--warning' }}">{{ $prod->stock }}</span>
                                </td>
                                <td class="t-right">
                                    <a href="{{ route('vendor.products.edit', $prod) }}" class="btn btn--ghost btn--sm">{{ __('portal.actions.edit') }}</a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="cell-empty">{{ __('portal.hints.no_data') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
@endsection
