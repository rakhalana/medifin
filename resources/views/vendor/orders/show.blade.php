@extends('layouts.portal')

@section('title', $order->order_number)

@section('content')
    @php
        use App\Support\Money;
        $formattedRate = Money::formatRate($order->tax_rate_percent);
    @endphp

    <a href="{{ route('vendor.orders.index') }}" class="breadcrumb-link">
        <x-ui.icon name="arrow-left" :size="16" />
        <span>{{ __('portal.titles.vendor_orders') }}</span>
    </a>

    <div class="page-head">
        <div class="page-head__text">
            <div class="order-card__meta">
                <h1 class="t-code t-h1">{{ $order->order_number }}</h1>
                <x-ui.order-badge :status="$order->status" />
            </div>
            <p class="t-muted">{{ $order->created_at->format('d M Y, H:i') }} &middot; {{ $order->snapshot_name }} ({{ $order->snapshot_city_name }})</p>
        </div>
        <a href="{{ route('orders.report.download', $order->order_number) }}" class="btn btn--secondary btn--sm">
            <x-ui.icon name="download" :size="15" />
            <span>{{ __('app.orders.download_pdf') }}</span>
        </a>
    </div>

    <div class="split-layout">
        <div class="checkout-stack">
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th scope="col">#</th>
                            <th scope="col">{{ __('portal.fields.product') }}</th>
                            <th scope="col" class="t-right">{{ __('app.cart.unit_price') }}</th>
                            <th scope="col" class="t-center">{{ __('app.cart.quantity') }}</th>
                            <th scope="col" class="t-right">{{ __('app.cart.subtotal') }}</th>
                        </tr>
                    </thead>
                    <tbody class="t-num">
                        @foreach ($order->items as $i => $item)
                            <tr>
                                <td>{{ $i + 1 }}</td>
                                <td>
                                    <strong>{{ $item->snapshot_product_name }}</strong>
                                    <div class="t-caption t-code">{{ $item->snapshot_product_code }} &middot; {{ $item->snapshot_brand_name }}</div>
                                </td>
                                <td class="t-right">{{ Money::idr($item->snapshot_unit_price) }}</td>
                                <td class="t-center">{{ $item->quantity }} {{ $item->snapshot_unit_name }}</td>
                                <td class="t-right"><strong>{{ Money::idr($item->line_total) }}</strong></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="spec-list">
                <h2>{{ __('app.orders.shipping_info') }}</h2>
                <dl>
                    <div class="spec-list__row"><dt>{{ __('app.checkout.recipient_name') }}</dt><dd>{{ $order->snapshot_name }} ({{ $order->snapshot_user_code }})</dd></div>
                    <div class="spec-list__row"><dt>{{ __('app.checkout.contact_no') }}</dt><dd>{{ $order->snapshot_phone }}</dd></div>
                    <div class="spec-list__row"><dt>{{ __('app.checkout.shipping_city') }}</dt><dd>{{ $order->snapshot_city_name }}</dd></div>
                    <div class="spec-list__row"><dt>{{ __('app.checkout.shipping_address') }}</dt><dd>{{ $order->snapshot_address }}</dd></div>
                    <div class="spec-list__row"><dt>{{ __('app.orders.payment_type') }}</dt><dd>{{ $order->payment_type === 'prepaid' ? __('app.orders.prepaid') : __('app.orders.postpaid') }}</dd></div>
                    <div class="spec-list__row"><dt>{{ __('app.cart.subtotal_dpp') }}</dt><dd class="t-num">{{ Money::idr($order->subtotal_amount) }}</dd></div>
                    <div class="spec-list__row"><dt>{{ __('app.cart.tax_line', ['rate' => $formattedRate]) }}</dt><dd class="t-num">{{ Money::idr($order->tax_amount) }}</dd></div>
                    <div class="spec-list__row"><dt><strong>{{ __('app.cart.grand_total') }}</strong></dt><dd class="t-num"><strong>{{ Money::idr($order->grand_total) }}</strong></dd></div>
                </dl>
            </div>
        </div>

        <aside class="summary-panel">
            <h2>{{ __('portal.actions.update_status') }}</h2>

            @if (empty($nextStatuses))
                <p class="t-muted">{{ __('portal.hints.order_final_note') }}</p>
            @else
                <p class="t-caption">{{ __('portal.hints.shipping_lock_note') }}</p>
                <form
                    method="POST"
                    action="{{ route('vendor.orders.status', $order->order_number) }}"
                    class="form-section"
                    x-data="{ nextStatus: @js(old('status', $nextStatuses[0] ?? '')), hasCourier: @js(filled(old('courier_name', $order->courier_name)) || filled(old('tracking_number', $order->tracking_number))), submitting: false }"
                    @submit="submitting = true"
                >
                    @csrf
                    @method('PATCH')
                    <div class="form-field">
                        <label for="status" class="form-field__label">{{ __('portal.fields.next_status') }}</label>
                        <select id="status" name="status" required class="form-field__select" x-model="nextStatus">
                            @foreach ($nextStatuses as $ns)
                                <option value="{{ $ns }}">{{ __('app.status.'.$ns) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-field" x-show="nextStatus === 'shipped' || hasCourier" x-cloak>
                        <label for="courier_name" class="form-field__label">{{ __('portal.fields.courier_name') }}</label>
                        <input id="courier_name" type="text" name="courier_name" value="{{ old('courier_name', $order->courier_name) }}" class="form-field__input" placeholder="{{ __('portal.placeholders.courier_example') }}">
                    </div>
                    <div class="form-field" x-show="nextStatus === 'shipped' || hasCourier" x-cloak>
                        <label for="tracking_number" class="form-field__label">{{ __('portal.fields.tracking_number') }}</label>
                        <input id="tracking_number" type="text" name="tracking_number" value="{{ old('tracking_number', $order->tracking_number) }}" class="form-field__input t-code">
                    </div>
                    <button type="submit" class="btn btn--primary btn--block" :disabled="submitting">
                        <span x-show="!submitting">{{ __('portal.actions.update_status') }}</span>
                        <span x-show="submitting" x-cloak>{{ __('app.common.processing') }}</span>
                    </button>
                </form>
            @endif
        </aside>
    </div>
@endsection
