@extends('layouts.portal')

@section('title', __('portal.titles.admin_orders'))

@section('content')
    @php use App\Support\Money; @endphp

    <div class="page-head">
        <h1>{{ __('portal.titles.admin_orders') }}</h1>
    </div>

    <form method="GET" action="{{ route('admin.orders.index') }}" class="filter-bar">
        <div class="form-field filter-bar__grow">
            <label for="ao_q" class="form-field__label">{{ __('app.nav.search_button') }}</label>
            <input id="ao_q" type="search" name="q" value="{{ $filters['q'] }}" class="form-field__input" placeholder="{{ __('portal.placeholders.search_orders') }}">
        </div>
        <div class="form-field filter-bar__field">
            <label for="ao_shop" class="form-field__label">{{ __('portal.fields.shop') }}</label>
            <select id="ao_shop" name="shop_id" class="form-field__select">
                <option value="">{{ __('app.common.all') }}</option>
                @foreach ($shops as $s)
                    <option value="{{ $s->id }}" @selected($filters['shop_id'] === $s->id)>{{ $s->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="form-field filter-bar__field">
            <label for="ao_st" class="form-field__label">{{ __('portal.fields.status') }}</label>
            <select id="ao_st" name="status" class="form-field__select">
                <option value="">{{ __('app.common.all') }}</option>
                @foreach (['paid', 'cod_confirmed', 'processing', 'shipped', 'delivered', 'cancelled'] as $st)
                    <option value="{{ $st }}" @selected($filters['status'] === $st)>{{ __('app.status.'.$st) }}</option>
                @endforeach
            </select>
        </div>
        <div class="form-field filter-bar__field">
            <label for="ao_pt" class="form-field__label">{{ __('app.orders.payment_type') }}</label>
            <select id="ao_pt" name="payment_type" class="form-field__select">
                <option value="">{{ __('app.common.all') }}</option>
                <option value="prepaid" @selected($filters['payment_type'] === 'prepaid')>{{ __('app.orders.prepaid') }}</option>
                <option value="postpaid" @selected($filters['payment_type'] === 'postpaid')>{{ __('app.orders.postpaid') }}</option>
            </select>
        </div>
        <button type="submit" class="btn btn--secondary">{{ __('portal.actions.filter') }}</button>
        @if (array_filter($filters))
            <a href="{{ route('admin.orders.index') }}" class="btn btn--ghost">{{ __('portal.actions.reset') }}</a>
        @endif
    </form>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th scope="col">{{ __('app.orders.order_number') }}</th>
                    <th scope="col">{{ __('portal.fields.shop') }}</th>
                    <th scope="col">{{ __('app.checkout.recipient_name') }}</th>
                    <th scope="col">{{ __('app.orders.payment_type') }}</th>
                    <th scope="col">{{ __('portal.fields.status') }}</th>
                    <th scope="col" class="t-right">Total</th>
                    <th scope="col" class="t-right">{{ __('portal.fields.actions') }}</th>
                </tr>
            </thead>
            <tbody class="t-num">
                @forelse ($orders as $order)
                    <tr>
                        <td>
                            <span class="t-code">{{ $order->order_number }}</span>
                            <div class="t-caption">{{ $order->created_at->format('d M Y, H:i') }}</div>
                        </td>
                        <td>
                            <div>{{ $order->snapshot_shop_name }}</div>
                            <div class="t-caption">{{ $order->snapshot_shop_city }}</div>
                        </td>
                        <td>
                            <div>{{ $order->snapshot_name }}</div>
                            <div class="t-caption">{{ $order->snapshot_city_name }}</div>
                        </td>
                        <td>{{ $order->payment_type === 'prepaid' ? __('app.orders.prepaid') : __('app.orders.postpaid') }}</td>
                        <td><x-ui.order-badge :status="$order->status" /></td>
                        <td class="t-right"><strong>{{ Money::idr($order->grand_total) }}</strong></td>
                        <td class="t-right">
                            <div class="row-actions">
                                <a href="{{ route('orders.report.download', $order->order_number) }}" class="btn btn--ghost btn--sm">PDF</a>
                                <a href="{{ route('admin.orders.show', $order->order_number) }}" class="btn btn--secondary btn--sm">{{ __('portal.actions.detail') }}</a>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="cell-empty">{{ __('portal.hints.no_data') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{ $orders->links() }}
@endsection
