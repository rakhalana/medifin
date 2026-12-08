<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <title>{{ __('app.pdf.title') }} - {{ $order->order_number }}</title>
    <style>
        @page { margin: 16mm; }
        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 11px;
            color: #0f1e1d;
            background: #ffffff;
            margin: 0;
            line-height: 1.45;
        }
        .header {
            width: 100%;
            border-bottom: 2px solid #0f5c54;
            padding-bottom: 10px;
            margin-bottom: 14px;
        }
        .brand {
            font-size: 20px;
            font-weight: 700;
            color: #0f1e1d;
            letter-spacing: -0.5px;
        }
        .brand-logo {
            height: 24px;
            width: auto;
            display: block;
        }
        .brand-dot { color: #0f5c54; }
        .doc-title {
            text-align: center;
            font-size: 14px;
            font-weight: 700;
            margin: 12px 0 16px;
            color: #0f1e1d;
        }
        .meta-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 16px;
        }
        .meta-table td {
            vertical-align: top;
            padding: 2px 4px;
            font-size: 10.5px;
        }
        .meta-label {
            width: 96px;
            color: #3f5451;
            font-weight: 700;
        }
        .meta-sep { width: 10px; text-align: center; color: #526764; }
        .items-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 14px;
        }
        .items-table th,
        .items-table td {
            border: 1px solid #7e928f;
            padding: 7px 8px;
            font-size: 10.5px;
        }
        .items-table th {
            background-color: #eef3f2;
            color: #0f1e1d;
            font-weight: 700;
            text-align: left;
        }
        .text-right { text-align: right; }
        .text-center { text-align: center; }
        .meta-muted { color: #526764; font-size: 10px; }
        .meta-val-left { width: 34%; }
        .col-no { width: 34px; }
        .col-unit { width: 60px; }
        .col-unit-price { width: 96px; }
        .col-qty { width: 52px; }
        .col-subtotal { width: 102px; }
        .item-brand { font-size: 9px; color: #526764; }
        .sig-title { font-size: 10px; font-weight: 700; }
        .sig-sub { font-weight: 400; color: #3f5451; }
        .mono { font-family: DejaVu Sans Mono, monospace; font-size: 9.5px; color: #3f5451; }
        .totals-table {
            width: 52%;
            margin-left: auto;
            border-collapse: collapse;
            margin-top: 6px;
        }
        .totals-table td {
            padding: 5px 8px;
            font-size: 10.5px;
            border-bottom: 1px solid #c6d2d0;
        }
        .totals-grand td {
            font-size: 11.5px;
            font-weight: 700;
            border-top: 1.5px solid #0f5c54;
            border-bottom: 1.5px solid #0f5c54;
            background-color: #e6f1ef;
            color: #0f1e1d;
        }
        .signature-wrap {
            width: 100%;
            margin-top: 34px;
        }
        .signature-box {
            width: 210px;
            margin-left: auto;
            text-align: center;
        }
        .signature-space {
            height: 54px;
            border: 1px dashed #7e928f;
            margin: 8px 0;
            padding-top: 16px;
            box-sizing: border-box;
            color: #0f5c54;
            font-size: 9px;
            font-weight: 700;
        }
        .footer {
            margin-top: 28px;
            padding-top: 8px;
            border-top: 1px solid #c6d2d0;
            font-size: 9px;
            color: #526764;
            text-align: center;
        }
    </style>
</head>
<body>
    @php
        use App\Support\Money;
        $formattedRate = Money::formatRate($order->tax_rate_percent);
        $paymentLabel = $order->payment_type === 'prepaid'
            ? __('app.orders.prepaid')
            : __('app.orders.postpaid');
        $brandLockupPath = public_path('images/brand/medifin-lockup.svg');
        $brandLockupDataUri = is_file($brandLockupPath)
            ? 'data:image/svg+xml;base64,'.base64_encode((string) file_get_contents($brandLockupPath))
            : null;
    @endphp

    <table class="header">
        <tr>
            <td>
                @if ($brandLockupDataUri)
                    <img src="{{ $brandLockupDataUri }}" alt="medif.in" class="brand-logo">
                @else
                    <span class="brand">medif<span class="brand-dot">.</span>in</span>
                @endif
            </td>
            <td class="text-right">
                <strong>{{ $order->snapshot_shop_name }}</strong><br>
                <span class="meta-muted">{{ $order->snapshot_shop_city }}</span>
            </td>
        </tr>
    </table>

    <div class="doc-title">{{ __('app.pdf.title') }}</div>

    <table class="meta-table">
        <tr>
            <td class="meta-label">{{ __('app.pdf.user_id') }}</td>
            <td class="meta-sep">:</td>
            <td class="meta-val-left">{{ $order->snapshot_user_code }}</td>
            <td class="meta-label">{{ __('app.pdf.order_no') }}</td>
            <td class="meta-sep">:</td>
            <td class="mono">{{ $order->order_number }}</td>
        </tr>
        <tr>
            <td class="meta-label">{{ __('app.pdf.name') }}</td>
            <td class="meta-sep">:</td>
            <td>{{ $order->snapshot_name }}</td>
            <td class="meta-label">{{ __('app.pdf.date') }}</td>
            <td class="meta-sep">:</td>
            <td>{{ $order->created_at->format('d/m/Y H:i') }}</td>
        </tr>
        <tr>
            <td class="meta-label">{{ __('app.pdf.address') }}</td>
            <td class="meta-sep">:</td>
            <td>{{ $order->snapshot_address }}, {{ $order->snapshot_city_name }}</td>
            <td class="meta-label">{{ __('app.pdf.paypal_id') }}</td>
            <td class="meta-sep">:</td>
            <td>{{ $order->payment?->paypal_id ?: '-' }}</td>
        </tr>
        <tr>
            <td class="meta-label">{{ __('app.pdf.phone') }}</td>
            <td class="meta-sep">:</td>
            <td>{{ $order->snapshot_phone }}</td>
            <td class="meta-label">{{ __('app.pdf.bank_name') }}</td>
            <td class="meta-sep">:</td>
            <td>{{ $order->payment?->bank_name ?: '-' }}{{ $order->payment?->card_last4 ? ' (•••• '.$order->payment->card_last4.')' : '' }}</td>
        </tr>
        <tr>
            <td></td><td></td><td></td>
            <td class="meta-label">{{ __('app.pdf.payment_method') }}</td>
            <td class="meta-sep">:</td>
            <td><strong>{{ $paymentLabel }}</strong></td>
        </tr>
    </table>

    <table class="items-table">
        <thead>
            <tr>
                <th class="text-center col-no">{{ __('app.pdf.col_no') }}</th>
                <th>{{ __('app.pdf.col_product') }}</th>
                <th class="text-center col-unit">{{ __('app.pdf.col_unit') }}</th>
                <th class="text-right col-unit-price">{{ __('app.pdf.col_unit_price') }}</th>
                <th class="text-center col-qty">{{ __('app.pdf.col_qty') }}</th>
                <th class="text-right col-subtotal">{{ __('app.pdf.col_subtotal') }}</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($order->items as $idx => $item)
                <tr>
                    <td class="text-center">{{ $idx + 1 }}.</td>
                    <td>
                        {{ $item->snapshot_product_name }}
                        <span class="mono">{{ $item->snapshot_product_code }}</span>
                        <br><span class="item-brand">{{ $item->snapshot_brand_name }}</span>
                    </td>
                    <td class="text-center">{{ $item->snapshot_unit_name }}</td>
                    <td class="text-right">{{ Money::idr($item->snapshot_unit_price) }}</td>
                    <td class="text-center">{{ $item->quantity }}</td>
                    <td class="text-right">{{ Money::idr($item->line_total) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <table class="totals-table">
        <tr>
            <td>{{ __('app.pdf.subtotal_before_tax') }}</td>
            <td class="text-right">{{ Money::idr($order->subtotal_amount) }}</td>
        </tr>
        <tr>
            <td>{{ __('app.pdf.tax_label', ['rate' => $formattedRate]) }}</td>
            <td class="text-right">{{ Money::idr($order->tax_amount) }}</td>
        </tr>
        <tr class="totals-grand">
            <td>{{ __('app.pdf.grand_total') }}</td>
            <td class="text-right">{{ Money::idr($order->grand_total) }}</td>
        </tr>
    </table>

    <div class="signature-wrap">
        <div class="signature-box">
            <div class="sig-title">{{ __('app.pdf.signature_label') }}</div>
            <div class="signature-space">
                {{ strtoupper($order->snapshot_shop_name) }}<br>
                <span class="sig-sub">{{ __('app.pdf.digital_stamp') }}</span>
            </div>
            <div class="mono">{{ $order->payment?->reference_code ?: $order->order_number }}</div>
        </div>
    </div>

    <div class="footer">
        {{ __('app.pdf.footer_note') }}
    </div>
</body>
</html>
