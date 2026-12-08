@extends('layouts.portal')

@section('title', __('portal.titles.admin_reports'))

@section('content')
    @php use App\Support\Money; @endphp

    <div class="page-head">
        <div class="page-head__text">
            <h1>{{ __('portal.titles.admin_reports') }}</h1>
            <p class="t-muted">{{ $month }}</p>
        </div>
        <div class="row-actions">
            <a href="{{ route('admin.reports.csv', array_filter(['month' => $month, 'shop_id' => $selectedShopId])) }}" class="btn btn--secondary btn--sm">
                <x-ui.icon name="download" :size="15" />
                <span>{{ __('portal.actions.export_csv') }}</span>
            </a>
            <a href="{{ route('admin.reports.pdf', array_filter(['month' => $month, 'shop_id' => $selectedShopId])) }}" class="btn btn--primary btn--sm">
                <x-ui.icon name="download" :size="15" />
                <span>{{ __('portal.actions.export_pdf') }}</span>
            </a>
        </div>
    </div>

    <form method="GET" action="{{ route('admin.reports.monthly') }}" class="filter-bar">
        <div class="form-field filter-bar__field">
            <label for="ar_month" class="form-field__label">{{ __('portal.fields.month') }}</label>
            <input id="ar_month" type="month" name="month" value="{{ $month }}" class="form-field__input">
        </div>
        <div class="form-field filter-bar__field filter-bar__field--wide">
            <label for="ar_shop" class="form-field__label">{{ __('portal.fields.shop') }}</label>
            <select id="ar_shop" name="shop_id" class="form-field__select">
                <option value="">{{ __('app.common.all') }}</option>
                @foreach ($shops as $s)
                    <option value="{{ $s->id }}" @selected($selectedShopId === $s->id)>{{ $s->name }}</option>
                @endforeach
            </select>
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

    <h2 class="mb-3">{{ __('portal.titles.breakdown_by_shop') }}</h2>
    <div class="table-wrap mb-6">
        <table>
            <thead>
                <tr>
                    <th scope="col">{{ __('portal.fields.shop') }}</th>
                    <th scope="col" class="t-center">{{ __('portal.kpi.active_orders') }}</th>
                    <th scope="col" class="t-center">{{ __('portal.kpi.cancelled_orders') }}</th>
                    <th scope="col" class="t-center">Prepaid / COD</th>
                    <th scope="col" class="t-right">{{ __('portal.fields.col_dpp') }}</th>
                    <th scope="col" class="t-right">{{ __('portal.fields.col_tax') }}</th>
                    <th scope="col" class="t-right">{{ __('portal.fields.col_total') }}</th>
                </tr>
            </thead>
            <tbody class="t-num">
                @forelse ($byShop as $row)
                    <tr>
                        <td><strong>{{ $row['shop_name'] }}</strong> <span class="t-caption">({{ $row['shop_city'] }})</span></td>
                        <td class="t-center">{{ $row['active_orders'] }}</td>
                        <td class="t-center">{{ $row['cancelled_orders'] }}</td>
                        <td class="t-center">{{ $row['prepaid_orders'] }} / {{ $row['postpaid_orders'] }}</td>
                        <td class="t-right">{{ Money::idr($row['subtotal']) }}</td>
                        <td class="t-right">{{ Money::idr($row['tax_amount']) }}</td>
                        <td class="t-right"><strong>{{ Money::idr($row['grand_total']) }}</strong></td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="cell-empty">{{ __('portal.hints.no_data') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection
