<!DOCTYPE html>
<html lang="{{ $mailLocale }}">
<head>
    <meta charset="utf-8">
    <title>medif.in</title>
</head>
<body style="font-family: system-ui, -apple-system, 'Segoe UI', sans-serif; background: #f6f8f7; color: #0f1e1d; padding: 24px; margin: 0;">
    @php use App\Support\Money; @endphp
    <div style="max-width: 580px; margin: 0 auto; background: #ffffff; border: 1px solid #c6d2d0; border-radius: 12px; padding: 28px;">
        <div style="font-size: 20px; font-weight: 700; margin-bottom: 16px;">
            medif<span style="color: #0f5c54;">.</span>in
        </div>

        @if ($mailLocale === 'en')
            <p>Hello <strong>{{ $recipientName }}</strong>,</p>
            <p>Thank you for shopping at <strong>medif.in</strong>. Attached is the PDF shopping report for your checkout group <code>{{ $group->group_code }}</code>.</p>
        @else
            <p>Halo <strong>{{ $recipientName }}</strong>,</p>
            <p>Terima kasih telah berbelanja di <strong>medif.in</strong>. Berikut kami lampirkan file PDF Laporan Belanja Anda untuk grup checkout <code>{{ $group->group_code }}</code>.</p>
        @endif

        <table style="width: 100%; border-collapse: collapse; margin: 18px 0; font-size: 13px;">
            <thead>
                <tr style="background: #eef3f2;">
                    <th style="text-align: left; padding: 8px; border: 1px solid #c6d2d0;">{{ $mailLocale === 'en' ? 'Order No.' : 'No. Pesanan' }}</th>
                    <th style="text-align: left; padding: 8px; border: 1px solid #c6d2d0;">{{ $mailLocale === 'en' ? 'Vendor' : 'Toko Vendor' }}</th>
                    <th style="text-align: right; padding: 8px; border: 1px solid #c6d2d0;">Total</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($orders as $order)
                    <tr>
                        <td style="padding: 8px; border: 1px solid #c6d2d0; font-family: monospace;">{{ $order->order_number }}</td>
                        <td style="padding: 8px; border: 1px solid #c6d2d0;">{{ $order->snapshot_shop_name }} ({{ $order->snapshot_shop_city }})</td>
                        <td style="padding: 8px; border: 1px solid #c6d2d0; text-align: right; font-weight: 700;">{{ Money::idr($order->grand_total) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <p style="font-size: 12px; color: #526764; margin-top: 20px;">
            {{ $mailLocale === 'en'
                ? 'You can also download your PDF reports anytime from My Orders on medif.in.'
                : 'Anda juga dapat mengunduh ulang laporan PDF kapan saja melalui menu Pesanan Saya di medif.in.' }}
        </p>
    </div>
</body>
</html>
