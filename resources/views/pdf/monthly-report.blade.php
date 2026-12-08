<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <title>{{ __('portal.titles.admin_reports') }} - {{ $month }}</title>
    <style>
        @page { margin: 16mm; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 10.5px; color: #0f1e1d; background: #fff; margin: 0; }
        .head { width: 100%; border-bottom: 2px solid #0f5c54; padding-bottom: 8px; margin-bottom: 14px; }
        .brand { font-size: 18px; font-weight: 700; }
        .brand-logo { height: 22px; width: auto; display: block; }
        .dot { color: #0f5c54; }
        .kpi { width: 100%; border-collapse: collapse; margin-bottom: 16px; }
        .kpi td { border: 1px solid #c6d2d0; padding: 8px; background: #f6f8f7; width: 25%; }
        .kpi-label { font-size: 9px; color: #526764; }
        .kpi-val { font-size: 13px; font-weight: 700; margin-top: 3px; }
        table.data { width: 100%; border-collapse: collapse; }
        table.data th, table.data td { border: 1px solid #7e928f; padding: 6px 7px; font-size: 9.5px; }
        table.data th { background: #eef3f2; text-align: left; }
        .right { text-align: right; }
        .center { text-align: center; }
        .foot { margin-top: 20px; font-size: 8.5px; color: #526764; text-align: center; }
    </style>
</head>
<body>
    @php
        use App\Support\Money;
        $brandLockupPath = public_path('images/brand/medifin-lockup.svg');
        $brandLockupDataUri = is_file($brandLockupPath)
            ? 'data:image/svg+xml;base64,'.base64_encode((string) file_get_contents($brandLockupPath))
            : null;
    @endphp

    <table class="head">
        <tr>
            <td>
                @if ($brandLockupDataUri)
                    <img src="{{ $brandLockupDataUri }}" alt="medif.in" class="brand-logo">
                @else
                    <span class="brand">medif<span class="dot">.</span>in</span>
                @endif
            </td>
            <td class="right">
                <strong>{{ __('portal.titles.admin_reports') }}</strong><br>
                <span>{{ __('portal.fields.month') }}: {{ $month }}{{ $selectedShop ? ' | '.$selectedShop->name : '' }}</span>
            </td>
        </tr>
    </table>

    <table class="kpi">
        <tr>
            <td><div class="kpi-label">{{ __('portal.kpi.active_orders') }}</div><div class="kpi-val">{{ $totals['active_orders'] }} ({{ $totals['cancelled_orders'] }} {{ mb_strtolower(__('app.status.cancelled')) }})</div></td>
            <td><div class="kpi-label">{{ __('portal.kpi.subtotal_dpp') }}</div><div class="kpi-val">{{ Money::idr($totals['subtotal']) }}</div></td>
            <td><div class="kpi-label">{{ __('portal.kpi.tax_total') }}</div><div class="kpi-val">{{ Money::idr($totals['tax_amount']) }}</div></td>
            <td><div class="kpi-label">{{ __('portal.kpi.grand_total') }}</div><div class="kpi-val">{{ Money::idr($totals['grand_total']) }}</div></td>
        </tr>
    </table>

    <table class="data">
        <thead>
            <tr>
                <th>{{ __('portal.fields.shop') }}</th>
                <th class="center">{{ __('portal.kpi.active_orders') }}</th>
                <th class="center">{{ __('portal.kpi.cancelled_orders') }}</th>
                <th class="center">Prepaid / COD</th>
                <th class="right">{{ __('portal.kpi.subtotal_dpp') }}</th>
                <th class="right">{{ __('portal.kpi.tax_total') }}</th>
                <th class="right">{{ __('portal.kpi.grand_total') }}</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($byShop as $row)
                <tr>
                    <td><strong>{{ $row['shop_name'] }}</strong> ({{ $row['shop_city'] }})</td>
                    <td class="center">{{ $row['active_orders'] }}</td>
                    <td class="center">{{ $row['cancelled_orders'] }}</td>
                    <td class="center">{{ $row['prepaid_orders'] }} / {{ $row['postpaid_orders'] }}</td>
                    <td class="right">{{ Money::idr($row['subtotal']) }}</td>
                    <td class="right">{{ Money::idr($row['tax_amount']) }}</td>
                    <td class="right"><strong>{{ Money::idr($row['grand_total']) }}</strong></td>
                </tr>
            @empty
                <tr><td colspan="7" class="center">{{ __('portal.hints.no_data') }}</td></tr>
            @endforelse
        </tbody>
    </table>

    <div class="foot">{{ __('app.pdf.footer_note') }} ({{ now()->format('d/m/Y H:i') }} WIB)</div>
</body>
</html>
