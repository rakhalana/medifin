@extends('layouts.storefront')

@section('title', __('app.checkout.title'))

@section('content')
    @php
        use App\Models\PaymentMethod;
        use App\Support\Money;

        $formattedRate = Money::formatRate($summary['tax_rate_percent']);
        $defaultPrepaidId = $prepaidMethods->first()?->id;
        $paypalMethodIds = $prepaidMethods->where('type', PaymentMethod::TYPE_PREPAID_PAYPAL)->pluck('id')->values()->all();
        $currentCityModel = $cities->firstWhere('id', $selectedCityId);

        $codMap = [];
        $paymentTypes = [];
        $methodIds = [];
        foreach ($summary['groups'] as $grp) {
            $sid = (string) $grp['shop_id'];
            $codMap[$sid] = (bool) $grp['cod_eligible'];
            $oldType = old("shop_payments.{$sid}.payment_type");
            $paymentTypes[$sid] = $oldType ?: 'prepaid';
            $methodIds[$sid] = (int) (old("shop_payments.{$sid}.payment_method_id") ?: $defaultPrepaidId);
        }

        $alpineInitial = [
            'shippingCityId' => $selectedCityId,
            'shippingCityName' => $currentCityModel?->name ?? '-',
            'codCheckUrl' => route('internal.checkout.cod_check'),
            'codMap' => $codMap,
            'paymentTypes' => $paymentTypes,
            'methodIds' => $methodIds,
            'paypalMethodIds' => $paypalMethodIds,
            'ineligibleTemplate' => __('app.checkout.postpaid_ineligible_desc', ['shop_city' => ':shop_city', 'buyer_city' => ':buyer_city']),
            'codUpdatedTemplate' => __('app.checkout.cod_updated', ['city' => ':city']),
            'codErrorMessage' => __('app.checkout.cod_check_failed'),
        ];
    @endphp

    <div class="page-head">
        <div class="page-head__text">
            <h1>{{ __('app.checkout.title') }}</h1>
            <p class="t-muted">{{ __('app.checkout.subtitle') }}</p>
        </div>
        <a href="{{ route('cart.index') }}" class="btn btn--secondary btn--sm">
            <x-ui.icon name="arrow-left" :size="15" />
            <span>{{ __('app.checkout.back_to_cart') }}</span>
        </a>
    </div>

    <form
        method="POST"
        action="{{ route('checkout.store') }}"
        x-data="checkoutForm(@js($alpineInitial))"
        @submit="submitting = true"
    >
        @csrf
        <input type="hidden" name="idempotency_key" value="{{ $idempotencyKey }}">

        <div class="split-layout">
            <div class="checkout-stack">
                {{-- Shipping Information --}}
                <section class="checkout-card" aria-label="{{ __('app.checkout.shipping_title') }}">
                    <div class="checkout-card__head">
                        <h2>{{ __('app.checkout.shipping_title') }}</h2>
                    </div>

                    <div class="form-grid">
                        <div class="form-field">
                            <label for="recipient_name" class="form-field__label">{{ __('app.checkout.recipient_name') }} *</label>
                            <input
                                id="recipient_name"
                                type="text"
                                name="recipient_name"
                                value="{{ old('recipient_name', $buyer->name) }}"
                                required
                                class="form-field__input"
                                aria-invalid="{{ $errors->has('recipient_name') ? 'true' : 'false' }}"
                                @if ($errors->has('recipient_name')) aria-describedby="recipient_name_err" @endif
                            >
                            @error('recipient_name')<span id="recipient_name_err" class="form-field__error" role="alert">{{ $message }}</span>@enderror
                        </div>

                        <div class="form-field">
                            <label for="contact_no" class="form-field__label">{{ __('app.checkout.contact_no') }} *</label>
                            <input
                                id="contact_no"
                                type="tel"
                                name="contact_no"
                                value="{{ old('contact_no', $buyer->contact_no) }}"
                                required
                                class="form-field__input"
                                aria-invalid="{{ $errors->has('contact_no') ? 'true' : 'false' }}"
                                @if ($errors->has('contact_no')) aria-describedby="contact_no_err" @endif
                            >
                            @error('contact_no')<span id="contact_no_err" class="form-field__error" role="alert">{{ $message }}</span>@enderror
                        </div>

                        <div class="form-field form-grid__full">
                            <label for="shipping_city_id" class="form-field__label">{{ __('app.checkout.shipping_city') }} *</label>
                            <select
                                id="shipping_city_id"
                                name="shipping_city_id"
                                required
                                class="form-field__select"
                                x-model="shippingCityId"
                                @change="refreshCodEligibility()"
                                aria-invalid="{{ $errors->has('shipping_city_id') ? 'true' : 'false' }}"
                                aria-describedby="shipping_city_help{{ $errors->has('shipping_city_id') ? ' shipping_city_err' : '' }}"
                            >
                                <option value="">{{ __('app.common.select_city') }}</option>
                                @foreach ($cities as $city)
                                    <option value="{{ $city->id }}" @selected($selectedCityId === $city->id)>
                                        {{ $city->name }} ({{ $city->province->name }})
                                    </option>
                                @endforeach
                            </select>
                            <span id="shipping_city_help" class="form-field__help">{{ __('app.checkout.shipping_city_help') }}</span>
                            @error('shipping_city_id')<span id="shipping_city_err" class="form-field__error" role="alert">{{ $message }}</span>@enderror

                            <div class="cod-feedback" x-show="checkingCod" x-cloak role="status" aria-live="polite">
                                <x-ui.icon name="clock" :size="14" />
                                <span>{{ __('app.checkout.checking_cod') }}</span>
                            </div>
                            <div class="cod-feedback" x-show="!checkingCod && codStatusAnnouncement" x-cloak role="status" aria-live="polite">
                                <x-ui.icon name="check" :size="14" />
                                <span x-text="codStatusAnnouncement"></span>
                            </div>
                            <div class="form-field__error" x-show="!checkingCod && codError" x-cloak role="alert" x-text="codError"></div>
                        </div>

                        <div class="form-field form-grid__full">
                            <label for="shipping_address" class="form-field__label">{{ __('app.checkout.shipping_address') }} *</label>
                            <textarea
                                id="shipping_address"
                                name="shipping_address"
                                required
                                class="form-field__textarea"
                                aria-invalid="{{ $errors->has('shipping_address') ? 'true' : 'false' }}"
                                @if ($errors->has('shipping_address')) aria-describedby="shipping_address_err" @endif
                            >{{ old('shipping_address', $buyer->address) }}</textarea>
                            @error('shipping_address')<span id="shipping_address_err" class="form-field__error" role="alert">{{ $message }}</span>@enderror
                        </div>
                    </div>
                </section>

                {{-- Split Orders per Vendor --}}
                @foreach ($summary['groups'] as $idx => $group)
                    @php
                        $shop = $group['shop'];
                        $sid = (string) $shop->id;
                    @endphp
                    <section class="checkout-card" aria-label="{{ $shop->name }}">
                        <div class="checkout-card__head">
                            <div>
                                <span class="t-caption">{{ __('app.checkout.vendor_order_label', ['index' => $idx + 1, 'total' => count($summary['groups'])]) }}</span>
                                <h2>{{ $shop->name }}</h2>
                            </div>
                            <span class="badge badge--neutral">
                                <x-ui.icon name="map-pin" :size="13" />
                                <span>{{ $shop->city->name }}</span>
                            </span>
                        </div>

                        <ul class="checkout-card__items">
                            @foreach ($group['items'] as $entry)
                                @php
                                    $item = $entry['item'];
                                    $product = $entry['product'];
                                @endphp
                                <li class="checkout-card__item">
                                    <div>
                                        <strong>{{ $product->name }}</strong>
                                        <span class="t-code t-muted"> ({{ $product->product_code }})</span>
                                        <div class="t-caption">
                                            {{ $item->quantity }} {{ $product->unit->symbol }} &times; {{ Money::idr($product->unit_price) }}
                                        </div>
                                    </div>
                                    <strong>{{ Money::idr($entry['line_total']) }}</strong>
                                </li>
                            @endforeach
                        </ul>

                        <div class="price-breakdown__rows">
                            <div class="price-breakdown__row">
                                <span>{{ __('app.cart.subtotal_dpp') }}</span>
                                <span>{{ Money::idr($group['subtotal']) }}</span>
                            </div>
                            <div class="price-breakdown__row">
                                <span>{{ __('app.cart.tax_line', ['rate' => $formattedRate]) }}</span>
                                <span>{{ Money::idr($group['tax_amount']) }}</span>
                            </div>
                            <div class="price-breakdown__row price-breakdown__row--total">
                                <span>{{ __('app.cart.grand_total') }}</span>
                                <span>{{ Money::idr($group['grand_total']) }}</span>
                            </div>
                        </div>

                        <fieldset class="fieldset-reset">
                            <legend class="form-field__label mb-2">{{ __('app.checkout.payment_method_title') }}</legend>

                            <div class="pay-options">
                                <label class="pay-option" :class="paymentTypes['{{ $sid }}'] === 'prepaid' ? 'is-selected' : ''">
                                    <span class="pay-option__top">
                                        <input
                                            type="radio"
                                            name="shop_payments[{{ $sid }}][payment_type]"
                                            value="prepaid"
                                            x-model="paymentTypes['{{ $sid }}']"
                                        >
                                        <x-ui.icon name="credit-card" :size="16" />
                                        <span>{{ __('app.checkout.prepaid_title') }}</span>
                                    </span>
                                    <span class="pay-option__desc">{{ __('app.checkout.prepaid_desc') }}</span>
                                </label>

                                <label
                                    class="pay-option"
                                    :class="{
                                        'is-selected': paymentTypes['{{ $sid }}'] === 'postpaid' && isCodEligible('{{ $sid }}'),
                                        'is-disabled': !isCodEligible('{{ $sid }}')
                                    }"
                                >
                                    <span class="pay-option__top">
                                        <input
                                            type="radio"
                                            name="shop_payments[{{ $sid }}][payment_type]"
                                            value="postpaid"
                                            x-model="paymentTypes['{{ $sid }}']"
                                            :disabled="!isCodEligible('{{ $sid }}')"
                                        >
                                        <x-ui.icon name="banknote" :size="16" />
                                        <span>{{ __('app.checkout.postpaid_title') }}</span>
                                    </span>
                                    <span class="pay-option__desc" x-show="isCodEligible('{{ $sid }}')">
                                        {{ __('app.checkout.postpaid_eligible_desc', ['city' => $shop->city->name]) }}
                                    </span>
                                    <span
                                        class="pay-option__desc"
                                        x-show="!isCodEligible('{{ $sid }}')"
                                        x-cloak
                                        x-text="formatIneligible(@js($shop->city->name))"
                                    ></span>
                                </label>
                            </div>

                            <div class="prepaid-fields" x-show="paymentTypes['{{ $sid }}'] === 'prepaid'">
                                @error("shop_payments.{$sid}.payment_type")
                                    <span class="form-field__error" role="alert">{{ $message }}</span>
                                @enderror

                                <div class="form-field">
                                    <label for="pm_{{ $sid }}" class="form-field__label">{{ __('app.checkout.select_channel') }}</label>
                                    <select
                                        id="pm_{{ $sid }}"
                                        name="shop_payments[{{ $sid }}][payment_method_id]"
                                        class="form-field__select"
                                        x-model.number="methodIds['{{ $sid }}']"
                                        aria-invalid="{{ $errors->has("shop_payments.{$sid}.payment_method_id") ? 'true' : 'false' }}"
                                        @if ($errors->has("shop_payments.{$sid}.payment_method_id")) aria-describedby="pm_{{ $sid }}_err" @endif
                                    >
                                        @foreach ($prepaidMethods as $pm)
                                            <option value="{{ $pm->id }}">{{ $pm->name }}</option>
                                        @endforeach
                                    </select>
                                    @error("shop_payments.{$sid}.payment_method_id")
                                        <span id="pm_{{ $sid }}_err" class="form-field__error" role="alert">{{ $message }}</span>
                                    @enderror
                                </div>

                                <div class="form-field" x-show="!isPaypalSelected('{{ $sid }}')">
                                    <label for="card_{{ $sid }}" class="form-field__label">{{ __('app.checkout.card_last4') }}</label>
                                    <input
                                        id="card_{{ $sid }}"
                                        type="text"
                                        name="shop_payments[{{ $sid }}][card_last4]"
                                        value="{{ old("shop_payments.{$sid}.card_last4", '4242') }}"
                                        maxlength="4"
                                        inputmode="numeric"
                                        class="form-field__input t-code"
                                        placeholder="4242"
                                        aria-invalid="{{ $errors->has("shop_payments.{$sid}.card_last4") ? 'true' : 'false' }}"
                                        aria-describedby="card_{{ $sid }}_help{{ $errors->has("shop_payments.{$sid}.card_last4") ? " card_{$sid}_err" : '' }}"
                                    >
                                    <span id="card_{{ $sid }}_help" class="form-field__help">{{ __('app.checkout.card_last4_help') }}</span>
                                    @error("shop_payments.{$sid}.card_last4")
                                        <span id="card_{{ $sid }}_err" class="form-field__error" role="alert">{{ $message }}</span>
                                    @enderror
                                </div>

                                <div class="form-field" x-show="isPaypalSelected('{{ $sid }}')" x-cloak>
                                    <label for="pp_{{ $sid }}" class="form-field__label">{{ __('app.checkout.paypal_id_label') }} *</label>
                                    <input
                                        id="pp_{{ $sid }}"
                                        type="text"
                                        name="shop_payments[{{ $sid }}][paypal_id]"
                                        value="{{ old("shop_payments.{$sid}.paypal_id", $buyer->paypal_id) }}"
                                        class="form-field__input"
                                        placeholder="nama@example.com"
                                        :required="paymentTypes['{{ $sid }}'] === 'prepaid' && isPaypalSelected('{{ $sid }}')"
                                        aria-invalid="{{ $errors->has("shop_payments.{$sid}.paypal_id") ? 'true' : 'false' }}"
                                        @if ($errors->has("shop_payments.{$sid}.paypal_id")) aria-describedby="pp_{{ $sid }}_err" @endif
                                    >
                                    @error("shop_payments.{$sid}.paypal_id")
                                        <span id="pp_{{ $sid }}_err" class="form-field__error" role="alert">{{ $message }}</span>
                                    @enderror
                                </div>

                                @if (\App\Support\DemoMode::isEnabled())
                                    <div class="sim-panel">
                                        <span class="sim-panel__title">{{ __('app.checkout.simulation_section') }}</span>
                                        <div class="form-field">
                                            <label for="sim_{{ $sid }}" class="form-field__label">{{ __('app.checkout.simulation_outcome') }}</label>
                                            <select id="sim_{{ $sid }}" name="shop_payments[{{ $sid }}][simulate_outcome]" class="form-field__select">
                                                <option value="success" @selected(old("shop_payments.{$sid}.simulate_outcome", 'success') === 'success')>
                                                    {{ __('app.checkout.simulate_success') }}
                                                </option>
                                                <option value="failed" @selected(old("shop_payments.{$sid}.simulate_outcome") === 'failed')>
                                                    {{ __('app.checkout.simulate_failed') }}
                                                </option>
                                            </select>
                                        </div>
                                    </div>
                                @endif
                            </div>
                        </fieldset>
                    </section>
                @endforeach
            </div>

            {{-- Combined Summary --}}
            <aside class="summary-panel" aria-label="{{ __('app.checkout.summary_title') }}">
                <h2>{{ __('app.checkout.summary_title') }}</h2>

                <div class="summary-panel__rows">
                    <div class="summary-panel__row">
                        <span>{{ __('app.checkout.orders_to_create') }}</span>
                        <span>{{ count($summary['groups']) }}</span>
                    </div>
                    <div class="summary-panel__row">
                        <span>{{ __('app.cart.subtotal_dpp') }}</span>
                        <span>{{ Money::idr($summary['subtotal']) }}</span>
                    </div>
                    <div class="summary-panel__row">
                        <span>{{ __('app.cart.tax_line', ['rate' => $formattedRate]) }}</span>
                        <span>{{ Money::idr($summary['tax_amount']) }}</span>
                    </div>
                    <div class="summary-panel__row summary-panel__row--total">
                        <span>{{ __('app.cart.grand_total') }}</span>
                        <span>{{ Money::idr($summary['grand_total']) }}</span>
                    </div>
                </div>

                <button type="submit" class="btn btn--primary btn--lg btn--block" :disabled="submitting || checkingCod">
                    <x-ui.icon name="shield-check" :size="18" />
                    <span x-show="!submitting">{{ __('app.checkout.confirm_button') }}</span>
                    <span x-show="submitting" x-cloak>{{ __('app.common.processing') }}</span>
                </button>
            </aside>
        </div>
    </form>
@endsection
