@extends('layouts.storefront')

@section('title', __('app.portal.vendor_status_title'))

@section('content')
    <div class="auth-wrap">
        <div class="auth-card auth-card--wide">
            <div class="auth-card__head">
                <div class="order-card__meta">
                    <h1>{{ __('app.portal.vendor_status_title') }}</h1>
                    @if ($shop)
                        <x-ui.order-badge :status="$shop->status" />
                    @endif
                </div>
                @if ($shop)
                    <p class="t-muted">{{ $shop->name }} &middot; {{ $shop->city->name }}, {{ $shop->city->province->name }}</p>
                @endif
            </div>

            @if ($shop?->status === 'approved')
                <a href="{{ route('vendor.dashboard') }}" class="btn btn--primary">{{ __('app.portal.go_dashboard') }}</a>
            @elseif ($shop?->status === 'rejected')
                <div class="alert alert--danger">
                    <x-ui.icon name="x-circle" :size="18" />
                    <div>
                        <div>{{ __('app.portal.vendor_rejected_desc') }}</div>
                        @if ($shop->rejection_reason)
                            <div class="t-caption t-caption--inherit mt-1">
                                <strong>{{ __('app.portal.rejection_reason') }}:</strong> {{ $shop->rejection_reason }}
                            </div>
                        @endif
                    </div>
                </div>
            @elseif ($shop?->status === 'suspended')
                <div class="alert alert--danger">
                    <x-ui.icon name="alert-triangle" :size="18" />
                    <span>{{ __('app.portal.vendor_suspended_desc') }}</span>
                </div>
            @else
                <div class="alert alert--warning">
                    <x-ui.icon name="clock" :size="18" />
                    <span>{{ __('app.portal.vendor_pending_desc') }}</span>
                </div>
            @endif

            <div class="form-actions">
                <a href="{{ route('catalog.index') }}" class="btn btn--secondary">{{ __('app.errors.back_home') }}</a>
                <a href="{{ route('account.show') }}" class="btn btn--ghost">{{ __('app.nav.account') }}</a>
            </div>
        </div>
    </div>
@endsection
