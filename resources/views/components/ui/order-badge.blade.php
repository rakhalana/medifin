@props(['status'])

@php
    $map = [
        'pending' => ['variant' => 'warning', 'icon' => 'clock'],
        'pending_payment' => ['variant' => 'warning', 'icon' => 'clock'],
        'approved' => ['variant' => 'success', 'icon' => 'check-circle'],
        'paid' => ['variant' => 'success', 'icon' => 'check-circle'],
        'cod_confirmed' => ['variant' => 'success', 'icon' => 'check-circle'],
        'delivered' => ['variant' => 'success', 'icon' => 'check-circle'],
        'processing' => ['variant' => 'info', 'icon' => 'package'],
        'shipped' => ['variant' => 'info', 'icon' => 'truck'],
        'cancelled' => ['variant' => 'danger', 'icon' => 'x-circle'],
        'rejected' => ['variant' => 'danger', 'icon' => 'x-circle'],
        'suspended' => ['variant' => 'danger', 'icon' => 'alert-triangle'],
    ];

    $cfg = $map[$status] ?? ['variant' => 'neutral', 'icon' => 'info'];
@endphp

<span class="badge badge--{{ $cfg['variant'] }}">
    <x-ui.icon :name="$cfg['icon']" :size="13" />
    <span>{{ __('app.status.'.$status) }}</span>
</span>
