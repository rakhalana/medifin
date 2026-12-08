@extends('layouts.portal')

@section('title', __('portal.titles.vendor_reports'))

@section('content')
    @php use App\Support\Money; @endphp

    <div class="page-head">
        <div class="page-head__text">
            <h1>{{ __('portal.titles.vendor_reports') }}</h1>
            <p class="t-muted">{{ $shop->name }}</p>
        </div>
        <a href="{{ route('vendor.reports.csv', ['month' => $month]) }}" class="btn btn--secondary btn--sm">
            <x-ui.icon name="download" :size="15" />
            <span>{{ __('portal.actions.export_csv') }}</span>
        </a>
    </div>

    <form method="GET" action="{{ route('vendor.reports.index') }}" class="filter-bar">
        <div class="form-field filter-bar__field">
            <label for="vr_month" class="form-field__label">{{ __('portal.fields.month') }}</label>
            <input id="vr_month" type="month" name="month" value="{{ $month }}" class="form-field__input">
        </div>
        <button type="submit" class="btn btn--primary">{{ __('portal.actions.filter') }}</button>
    </form>

    <div class="stat-grid">
        <div class="stat-card">
            <div class="stat-card__top">
                <span class="t-caption">{{ __('portal.kpi.active_orders') }}</span>
                <span class="stat-card__icon"><x-ui.icon name="package" :size="16" /></span>
            </div>
            <span class="stat-card__value">{{ $totals['active_orders'] }}</span>
            <span class="t-caption">{{ $totals['cancelled_orders'] }} {{ __('portal.kpi.cancelled_orders') }}</span>
        </div>
        <div class="stat-card">
            <div class="stat-card__top">
                <span class="t-caption">Prepaid / COD</span>
                <span class="stat-card__icon"><x-ui.icon name="credit-card" :size="16" /></span>
            </div>
            <span class="stat-card__value">{{ $totals['prepaid_orders'] }} / {{ $totals['postpaid_orders'] }}</span>
        </div>
        <div class="stat-card">
            <div class="stat-card__top">
                <span class="t-caption">{{ __('portal.kpi.subtotal_dpp') }}</span>
                <span class="stat-card__icon"><x-ui.icon name="banknote" :size="16" /></span>
            </div>
            <span class="stat-card__value stat-card__value--currency">{{ Money::idr($totals['subtotal']) }}</span>
            <span class="t-caption">{{ __('portal.kpi.tax_total') }}: {{ Money::idr($totals['tax_amount']) }}</span>
        </div>
        <div class="stat-card">
            <div class="stat-card__top">
                <span class="t-caption">{{ __('portal.kpi.grand_total') }}</span>
                <span class="stat-card__icon stat-card__icon--brand"><x-ui.icon name="bar-chart-2" :size="16" /></span>
            </div>
            <span class="stat-card__value stat-card__value--currency">{{ Money::idr($totals['grand_total']) }}</span>
        </div>
    </div>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th scope="col">{{ __('app.orders.order_number') }}</th>
                    <th scope="col">{{ __('app.orders.order_date') }}</th>
                    <th scope="col">{{ __('app.orders.payment_type') }}</th>
                    <th scope="col">{{ __('portal.fields.status') }}</th>
                    <th scope="col" class="t-right">{{ __('portal.fields.col_dpp') }}</th>
                    <th scope="col" class="t-right">{{ __('portal.fields.col_tax') }}</th>
                    <th scope="col" class="t-right">{{ __('portal.fields.col_total') }}</th>
                </tr>
            </thead>
            <tbody class="t-num">
                @forelse ($orders as $order)
                    <tr>
                        <td class="t-code"><a href="{{ route('vendor.orders.show', $order->order_number) }}">{{ $order->order_number }}</a></td>
                        <td>{{ $order->created_at->format('d/m/Y H:i') }}</td>
                        <td>{{ $order->payment_type === 'prepaid' ? __('app.orders.prepaid') : __('app.orders.postpaid') }}</td>
                        <td><x-ui.order-badge :status="$order->status" /></td>
                        <td class="t-right">{{ Money::idr($order->subtotal_amount) }}</td>
                        <td class="t-right">{{ Money::idr($order->tax_amount) }}</td>
                        <td class="t-right"><strong>{{ Money::idr($order->grand_total) }}</strong></td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="cell-empty">{{ __('portal.hints.no_data') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection
