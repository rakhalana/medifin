@extends('layouts.portal')

@section('title', $shop->name)

@section('content')
    <a href="{{ route('admin.vendors.index') }}" class="breadcrumb-link">
        <x-ui.icon name="arrow-left" :size="16" />
        <span>{{ __('portal.titles.admin_vendors') }}</span>
    </a>

    <div class="page-head">
        <div class="page-head__text">
            <div class="order-card__meta">
                <h1>{{ $shop->name }}</h1>
                <x-ui.order-badge :status="$shop->status" />
            </div>
            <p class="t-muted">{{ $shop->city->name }}, {{ $shop->city->province->name }}</p>
        </div>
    </div>

    <div class="two-col-grid">
        <div class="spec-list">
            <h2>{{ __('app.auth.section_shop') }}</h2>
            <dl>
                <div class="spec-list__row"><dt>{{ __('portal.fields.owner') }}</dt><dd>{{ $shop->owner->name }} (<span class="t-code">{{ $shop->owner->username }}</span>)</dd></div>
                <div class="spec-list__row"><dt>{{ __('app.auth.email') }}</dt><dd>{{ $shop->owner->email }}</dd></div>
                <div class="spec-list__row"><dt>{{ __('app.auth.contact_no') }}</dt><dd>{{ $shop->owner->contact_no ?: '-' }}</dd></div>
                <div class="spec-list__row"><dt>{{ __('app.auth.shop_address') }}</dt><dd>{{ $shop->address }}</dd></div>
                <div class="spec-list__row"><dt>{{ __('portal.fields.bank_name') }}</dt><dd>{{ $shop->bank_name ?: '-' }} {{ $shop->bank_account_no ? '('.$shop->bank_account_no.')' : '' }}</dd></div>
                <div class="spec-list__row"><dt>{{ __('portal.fields.products_count') }}</dt><dd class="t-num">{{ $shop->products_count }}</dd></div>
                <div class="spec-list__row"><dt>{{ __('portal.fields.orders_count') }}</dt><dd class="t-num">{{ $shop->orders_count }}</dd></div>
                @if ($shop->approved_at)
                    <div class="spec-list__row"><dt>{{ __('portal.fields.approved_at') }}</dt><dd>{{ $shop->approved_at->format('d M Y, H:i') }} ({{ $shop->reviewer?->username ?? '-' }})</dd></div>
                @endif
                @if ($shop->rejection_reason)
                    <div class="spec-list__row"><dt>{{ __('app.portal.rejection_reason') }}</dt><dd class="t-danger">{{ $shop->rejection_reason }}</dd></div>
                @endif
            </dl>
            @if ($shop->description)
                <p class="t-secondary t-measure mt-3">{{ $shop->description }}</p>
            @endif
        </div>

        <aside class="card card--stack">
            <h2>{{ __('portal.fields.actions') }}</h2>

            @if ($shop->status !== 'approved')
                <form method="POST" action="{{ route('admin.vendors.approve', $shop) }}" x-data="{ submitting: false }" @submit="submitting = true">
                    @csrf @method('PATCH')
                    <button type="submit" class="btn btn--primary btn--block" :disabled="submitting">
                        <span x-show="!submitting">{{ __('portal.actions.approve') }}</span>
                        <span x-show="submitting" x-cloak>{{ __('app.common.processing') }}</span>
                    </button>
                </form>
            @else
                <form
                    method="POST"
                    action="{{ route('admin.vendors.suspend', $shop) }}"
                    x-data
                    @submit.prevent="$dispatch('open-confirm', { form: $el, title: @js(__('app.confirm.suspend_title')), message: @js(__('app.confirm.suspend_message', ['name' => $shop->name])), confirmLabel: @js(__('portal.actions.suspend')), variant: 'danger' })"
                >
                    @csrf @method('PATCH')
                    <button type="submit" class="btn btn--danger btn--block">{{ __('portal.actions.suspend') }}</button>
                </form>
            @endif

            @if (in_array($shop->status, ['pending', 'approved'], true))
                <form
                    method="POST"
                    action="{{ route('admin.vendors.reject', $shop) }}"
                    class="form-section divider-top"
                    x-data
                    @submit.prevent="if ($el.reportValidity()) { $dispatch('open-confirm', { form: $el, title: @js(__('app.confirm.reject_vendor_title')), message: @js(__('app.confirm.reject_vendor_message', ['name' => $shop->name])), confirmLabel: @js(__('portal.actions.reject')), variant: 'danger' }); }"
                >
                    @csrf @method('PATCH')
                    <div class="form-field">
                        <label for="rejection_reason" class="form-field__label">{{ __('portal.fields.rejection_reason') }}</label>
                        <textarea
                            id="rejection_reason"
                            name="rejection_reason"
                            required
                            minlength="5"
                            maxlength="500"
                            class="form-field__textarea"
                            aria-invalid="{{ $errors->has('rejection_reason') ? 'true' : 'false' }}"
                            @if ($errors->has('rejection_reason')) aria-describedby="rejection_reason_err" @endif
                        >{{ old('rejection_reason', $shop->rejection_reason) }}</textarea>
                        @error('rejection_reason')<span id="rejection_reason_err" class="form-field__error" role="alert">{{ $message }}</span>@enderror
                    </div>
                    <button type="submit" class="btn btn--danger btn--block">{{ __('portal.actions.reject') }}</button>
                </form>
            @endif
        </aside>
    </div>
@endsection
