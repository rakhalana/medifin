@extends('layouts.portal')

@section('title', __('portal.titles.admin_dashboard'))

@section('content')
    @php use App\Support\Money; @endphp

    <div class="page-head">
        <div class="page-head__text">
            <h1>{{ __('portal.titles.admin_dashboard') }}</h1>
            <p class="t-muted">{{ $month }}</p>
        </div>
        <a href="{{ route('admin.reports.monthly') }}" class="btn btn--secondary btn--sm">
            <x-ui.icon name="bar-chart-2" :size="15" />
            <span>{{ __('portal.nav.monthly_reports') }}</span>
        </a>
    </div>

    <div class="stat-grid">
        <div class="stat-card">
            <div class="stat-card__top">
                <span class="t-caption">{{ __('portal.kpi.pending_shops') }}</span>
                <span class="stat-card__icon {{ $pendingShopsCount > 0 ? 'stat-card__icon--warning' : '' }}"><x-ui.icon name="store" :size="16" /></span>
            </div>
            <span class="stat-card__value">{{ $pendingShopsCount }}</span>
            <span class="t-caption">{{ $approvedShopsCount }} {{ __('portal.kpi.approved_shops') }}</span>
        </div>
        <div class="stat-card">
            <div class="stat-card__top">
                <span class="t-caption">{{ __('portal.kpi.active_products') }}</span>
                <span class="stat-card__icon"><x-ui.icon name="package" :size="16" /></span>
            </div>
            <span class="stat-card__value">{{ $activeProductsCount }}</span>
        </div>
        <div class="stat-card">
            <div class="stat-card__top">
                <span class="t-caption">{{ __('portal.kpi.total_buyers') }}</span>
                <span class="stat-card__icon"><x-ui.icon name="users" :size="16" /></span>
            </div>
            <span class="stat-card__value">{{ $buyersCount }}</span>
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
                <h2>{{ __('portal.titles.pending_queue') }}</h2>
                <a href="{{ route('admin.vendors.index', ['status' => 'pending']) }}" class="btn btn--ghost btn--sm">{{ __('app.common.all') }}</a>
            </div>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th scope="col">{{ __('portal.fields.shop') }}</th>
                            <th scope="col">{{ __('portal.fields.owner') }}</th>
                            <th scope="col" class="t-right">{{ __('portal.fields.actions') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($pendingShops as $shop)
                            <tr>
                                <td>
                                    <strong>{{ $shop->name }}</strong>
                                    <div class="t-caption">{{ $shop->city->name }} &middot; {{ $shop->created_at->format('d M Y') }}</div>
                                </td>
                                <td>
                                    <div>{{ $shop->owner->name }}</div>
                                    <div class="t-caption t-code">{{ $shop->owner->username }}</div>
                                </td>
                                <td class="t-right">
                                    <div class="row-actions">
                                        <a href="{{ route('admin.vendors.show', $shop) }}" class="btn btn--secondary btn--sm">{{ __('portal.actions.detail') }}</a>
                                        <form method="POST" action="{{ route('admin.vendors.approve', $shop) }}">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="btn btn--primary btn--sm">{{ __('portal.actions.approve') }}</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="cell-empty">{{ __('portal.hints.no_pending_shops') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <section>
            <div class="page-head page-head--compact">
                <h2>{{ __('portal.titles.recent_orders') }}</h2>
                <a href="{{ route('admin.orders.index') }}" class="btn btn--ghost btn--sm">{{ __('app.common.all') }}</a>
            </div>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th scope="col">{{ __('app.orders.order_number') }}</th>
                            <th scope="col">{{ __('portal.fields.status') }}</th>
                            <th scope="col" class="t-right">Total</th>
                        </tr>
                    </thead>
                    <tbody class="t-num">
                        @forelse ($recentOrders as $order)
                            <tr>
                                <td>
                                    <a href="{{ route('admin.orders.show', $order->order_number) }}" class="t-code">{{ $order->order_number }}</a>
                                    <div class="t-caption">{{ $order->snapshot_shop_name }}</div>
                                </td>
                                <td><x-ui.order-badge :status="$order->status" /></td>
                                <td class="t-right"><strong>{{ Money::idr($order->grand_total) }}</strong></td>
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
