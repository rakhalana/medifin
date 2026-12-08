@extends('layouts.storefront')

@section('title', $order->order_number)

@section('content')
    @php
        use App\Support\Money;
        $formattedRate = Money::formatRate($order->tax_rate_percent);
    @endphp

    <a href="{{ route('orders.index') }}" class="breadcrumb-link">
        <x-ui.icon name="arrow-left" :size="16" />
        <span>{{ __('app.orders.title') }}</span>
    </a>

    <div class="page-head">
        <div class="page-head__text">
            <div class="order-card__meta">
                <h1 class="t-code t-h1">{{ $order->order_number }}</h1>
                <x-ui.order-badge :status="$order->status" />
            </div>
            <p class="t-muted">
                {{ $order->snapshot_shop_name }} ({{ $order->snapshot_shop_city }}) &middot; {{ $order->created_at->format('d M Y, H:i') }}
            </p>
        </div>

        <div class="order-card__actions" x-data="dialogModal({{ $errors->has('cancel_reason') ? 'true' : 'false' }})" @keydown.window="handleKeydown($event)">
            <a href="{{ route('orders.report.download', $order->order_number) }}" class="btn btn--primary btn--sm">
                <x-ui.icon name="download" :size="15" />
                <span>{{ __('app.orders.download_pdf') }}</span>
            </a>

            <form method="POST" action="{{ route('orders.report.resend', $order->order_number) }}" x-data="{ submitting: false }" @submit="submitting = true">
                @csrf
                <button type="submit" class="btn btn--secondary btn--sm" :disabled="submitting">
                    <x-ui.icon name="mail" :size="15" />
                    <span x-show="!submitting">{{ __('app.orders.resend_pdf') }}</span>
                    <span x-show="submitting" x-cloak>{{ __('app.common.processing') }}</span>
                </button>
            </form>

            @if ($order->isCancellable() && auth()->user()->isBuyer() && $order->user_id === auth()->id())
                <button type="button" class="btn btn--danger btn--sm" @click="openModal()">
                    <x-ui.icon name="x-circle" :size="15" />
                    <span>{{ __('app.orders.cancel_button') }}</span>
                </button>

                <div
                    class="modal-backdrop"
                    x-show="open"
                    x-cloak
                    role="dialog"
                    aria-modal="true"
                    aria-labelledby="cancel-title"
                    aria-describedby="cancel-desc"
                    @click.self="closeModal()"
                >
                    <div class="modal-dialog" x-ref="dialog">
                        <div class="modal-dialog__header">
                            <div class="modal-dialog__title-group">
                                <span class="modal-dialog__badge modal-dialog__badge--danger">
                                    <x-ui.icon name="alert-triangle" :size="18" />
                                </span>
                                <h2 id="cancel-title" class="modal-dialog__title">{{ __('app.orders.cancel_modal_title') }}</h2>
                            </div>
                            <button type="button" class="btn btn--ghost btn--icon modal-dialog__close" @click="closeModal()" aria-label="{{ __('app.common.close') }}">
                                <x-ui.icon name="x" :size="18" />
                            </button>
                        </div>
                        <p id="cancel-desc" class="t-secondary">{{ __('app.orders.cancel_modal_desc', ['number' => $order->order_number]) }}</p>
                        <form method="POST" action="{{ route('orders.cancel', $order->order_number) }}" class="form-section" x-data="{ submitting: false }" @submit="submitting = true">
                            @csrf
                            <div class="form-field">
                                <label for="cancel_reason" class="form-field__label">{{ __('app.orders.cancel_reason_label') }} *</label>
                                <textarea
                                    id="cancel_reason"
                                    name="cancel_reason"
                                    required
                                    minlength="3"
                                    maxlength="300"
                                    class="form-field__textarea"
                                    placeholder="{{ __('app.orders.cancel_reason_placeholder') }}"
                                    aria-invalid="{{ $errors->has('cancel_reason') ? 'true' : 'false' }}"
                                    @if ($errors->has('cancel_reason')) aria-describedby="cancel_reason_err" @endif
                                >{{ old('cancel_reason') }}</textarea>
                                @error('cancel_reason')<span id="cancel_reason_err" class="form-field__error" role="alert">{{ $message }}</span>@enderror
                            </div>
                            <div class="modal-dialog__actions">
                                <button type="button" class="btn btn--secondary" @click="closeModal()" :disabled="submitting">{{ __('app.common.close') }}</button>
                                <button type="submit" class="btn btn--danger" :disabled="submitting">
                                    <span x-show="!submitting">{{ __('app.orders.cancel_button') }}</span>
                                    <span x-show="submitting" x-cloak>{{ __('app.common.processing') }}</span>
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            @endif
        </div>
    </div>

    @if ($order->status === 'cancelled')
        <div class="alert alert--danger alert--flash">
            <x-ui.icon name="x-circle" :size="18" />
            <span>{{ __('app.orders.cancelled_info', ['date' => $order->cancelled_at?->format('d M Y, H:i') ?? '-', 'reason' => $order->cancel_reason ?: '-']) }}</span>
        </div>
    @elseif (! $order->isCancellable())
        <div class="alert alert--info alert--flash">
            <x-ui.icon name="lock" :size="18" />
            <span>{{ __('app.orders.cancel_locked_note') }}</span>
        </div>
    @endif

    <div class="split-layout">
        <div class="checkout-stack">
            <section class="table-wrap" aria-label="{{ __('app.orders.items_title') }}">
                <table>
                    <thead>
                        <tr>
                            <th scope="col">#</th>
                            <th scope="col">{{ __('app.pdf.col_product') }}</th>
                            <th scope="col">{{ __('app.pdf.col_unit') }}</th>
                            <th scope="col" class="t-right">{{ __('app.pdf.col_unit_price') }}</th>
                            <th scope="col" class="t-center">{{ __('app.pdf.col_qty') }}</th>
                            <th scope="col" class="t-right">{{ __('app.cart.subtotal') }}</th>
                        </tr>
                    </thead>
                    <tbody class="t-num">
                        @foreach ($order->items as $idx => $item)
                            <tr>
                                <td>{{ $idx + 1 }}</td>
                                <td>
                                    <strong>{{ $item->snapshot_product_name }}</strong>
                                    <div class="t-caption">
                                        <span class="t-code">{{ $item->snapshot_product_code }}</span> &middot; {{ $item->snapshot_brand_name }}
                                    </div>
                                </td>
                                <td>{{ $item->snapshot_unit_name }}</td>
                                <td class="t-right">{{ Money::idr($item->snapshot_unit_price) }}</td>
                                <td class="t-center">{{ $item->quantity }}</td>
                                <td class="t-right"><strong>{{ Money::idr($item->line_total) }}</strong></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </section>

            <div class="spec-list">
                <h2>{{ __('app.orders.shipping_info') }}</h2>
                <dl>
                    <div class="spec-list__row">
                        <dt>{{ __('app.checkout.recipient_name') }}</dt>
                        <dd>{{ $order->snapshot_name }} ({{ $order->snapshot_user_code }})</dd>
                    </div>
                    <div class="spec-list__row">
                        <dt>{{ __('app.checkout.contact_no') }}</dt>
                        <dd>{{ $order->snapshot_phone }}</dd>
                    </div>
                    <div class="spec-list__row">
                        <dt>{{ __('app.checkout.shipping_city') }}</dt>
                        <dd>{{ $order->snapshot_city_name }}</dd>
                    </div>
                    <div class="spec-list__row">
                        <dt>{{ __('app.checkout.shipping_address') }}</dt>
                        <dd>{{ $order->snapshot_address }}</dd>
                    </div>
                    @if ($order->courier_name || $order->tracking_number)
                        <div class="spec-list__row">
                            <dt>{{ __('app.orders.courier') }}</dt>
                            <dd>{{ $order->courier_name ?: '-' }}</dd>
                        </div>
                        <div class="spec-list__row">
                            <dt>{{ __('app.orders.tracking_number') }}</dt>
                            <dd class="t-code">{{ $order->tracking_number ?: '-' }}</dd>
                        </div>
                    @endif
                </dl>
            </div>
        </div>

        <aside class="summary-panel">
            <h2>{{ __('app.orders.payment_info') }}</h2>
            <div class="summary-panel__rows">
                <div class="summary-panel__row">
                    <span>{{ __('app.orders.payment_type') }}</span>
                    <span>{{ $order->payment_type === 'prepaid' ? __('app.orders.prepaid') : __('app.orders.postpaid') }}</span>
                </div>
                <div class="summary-panel__row">
                    <span>{{ __('app.orders.bank_channel') }}</span>
                    <span>{{ $order->payment?->bank_name ?: '-' }}{{ $order->payment?->card_last4 ? ' (•••• '.$order->payment->card_last4.')' : '' }}</span>
                </div>
                @if ($order->payment?->paypal_id)
                    <div class="summary-panel__row">
                        <span>{{ __('app.auth.paypal_id') }}</span>
                        <span class="t-code">{{ $order->payment->paypal_id }}</span>
                    </div>
                @endif
                <div class="summary-panel__row">
                    <span>{{ __('app.orders.reference_code') }}</span>
                    <span class="t-code">{{ $order->payment?->reference_code ?: '-' }}</span>
                </div>
                <div class="summary-panel__row">
                    <span>{{ __('app.orders.email_status') }}</span>
                    <span>
                        @if ($order->report?->email_status === 'sent')
                            <span class="badge badge--success">{{ __('app.orders.email_sent') }}</span>
                        @elseif ($order->report?->email_status === 'failed')
                            <span class="badge badge--warning">{{ __('app.orders.email_failed') }}</span>
                        @else
                            <span class="badge badge--neutral">{{ __('app.orders.email_pending') }}</span>
                        @endif
                    </span>
                </div>
                <div class="summary-panel__row divider-top">
                    <span>{{ __('app.cart.subtotal_dpp') }}</span>
                    <span>{{ Money::idr($order->subtotal_amount) }}</span>
                </div>
                <div class="summary-panel__row">
                    <span>{{ __('app.cart.tax_line', ['rate' => $formattedRate]) }}</span>
                    <span>{{ Money::idr($order->tax_amount) }}</span>
                </div>
                <div class="summary-panel__row summary-panel__row--total">
                    <span>{{ __('app.cart.grand_total') }}</span>
                    <span>{{ Money::idr($order->grand_total) }}</span>
                </div>
            </div>
        </aside>
    </div>
@endsection
