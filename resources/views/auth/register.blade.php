@extends('layouts.storefront')

@section('title', __('app.auth.register_title'))

@section('content')
    @php
        $isBuyerOld = old('_form_type') === 'buyer';
        $isVendorOld = old('_form_type') === 'vendor';
    @endphp

    <div class="auth-wrap" x-data="{ tab: '{{ $activeTab }}' }">
        <div class="auth-card auth-card--wide">
            <div class="auth-card__head">
                <h1>{{ __('app.auth.register_title') }}</h1>
                <p class="t-muted">{{ __('app.auth.register_subtitle') }}</p>
            </div>

            <div
                class="auth-tabs"
                role="tablist"
                aria-label="{{ __('app.auth.register_title') }}"
                @keydown.arrow-right.prevent="tab = tab === 'buyer' ? 'vendor' : 'buyer'; $nextTick(() => $refs[tab === 'buyer' ? 'tabBuyer' : 'tabVendor']?.focus())"
                @keydown.arrow-left.prevent="tab = tab === 'buyer' ? 'vendor' : 'buyer'; $nextTick(() => $refs[tab === 'buyer' ? 'tabBuyer' : 'tabVendor']?.focus())"
            >
                <button
                    id="tab-btn-buyer"
                    x-ref="tabBuyer"
                    type="button"
                    role="tab"
                    aria-controls="panel-buyer"
                    :tabindex="tab === 'buyer' ? 0 : -1"
                    class="auth-tabs__btn {{ $activeTab === 'buyer' ? 'is-active' : '' }}"
                    :class="tab === 'buyer' ? 'is-active' : ''"
                    :aria-selected="(tab === 'buyer').toString()"
                    @click="tab = 'buyer'"
                >
                    {{ __('app.auth.tab_buyer') }}
                </button>
                <button
                    id="tab-btn-vendor"
                    x-ref="tabVendor"
                    type="button"
                    role="tab"
                    aria-controls="panel-vendor"
                    :tabindex="tab === 'vendor' ? 0 : -1"
                    class="auth-tabs__btn {{ $activeTab === 'vendor' ? 'is-active' : '' }}"
                    :class="tab === 'vendor' ? 'is-active' : ''"
                    :aria-selected="(tab === 'vendor').toString()"
                    @click="tab = 'vendor'"
                >
                    {{ __('app.auth.tab_vendor') }}
                </button>
            </div>

            {{-- TAB 1: Buyer Registration (10 fields per brief; PayPal ID optional) --}}
            <form
                id="panel-buyer"
                role="tabpanel"
                aria-labelledby="tab-btn-buyer"
                x-show="tab === 'buyer'"
                @if ($activeTab !== 'buyer') x-cloak @endif
                method="POST"
                action="{{ route('register.buyer') }}"
                class="form-section"
                x-data="{ submitting: false }"
                @submit="submitting = true"
            >
                @csrf
                <input type="hidden" name="_form_type" value="buyer">

                <h2 class="form-section__title">{{ __('app.auth.section_account') }}</h2>
                <div class="form-grid">
                    <div class="form-field">
                        <label for="b_username" class="form-field__label">{{ __('app.auth.username') }} *</label>
                        <input
                            id="b_username"
                            type="text"
                            name="username"
                            value="{{ $isBuyerOld ? old('username') : '' }}"
                            required
                            autocomplete="username"
                            class="form-field__input"
                            aria-invalid="{{ $isBuyerOld && $errors->has('username') ? 'true' : 'false' }}"
                            @if ($isBuyerOld && $errors->has('username')) aria-describedby="b_username_err" @endif
                        >
                        @if ($isBuyerOld)
                            @error('username')<span id="b_username_err" class="form-field__error" role="alert">{{ $message }}</span>@enderror
                        @endif
                    </div>

                    <div class="form-field">
                        <label for="b_email" class="form-field__label">{{ __('app.auth.email') }} *</label>
                        <input
                            id="b_email"
                            type="email"
                            name="email"
                            value="{{ $isBuyerOld ? old('email') : '' }}"
                            required
                            autocomplete="email"
                            class="form-field__input"
                            aria-invalid="{{ $isBuyerOld && $errors->has('email') ? 'true' : 'false' }}"
                            @if ($isBuyerOld && $errors->has('email')) aria-describedby="b_email_err" @endif
                        >
                        @if ($isBuyerOld)
                            @error('email')<span id="b_email_err" class="form-field__error" role="alert">{{ $message }}</span>@enderror
                        @endif
                    </div>

                    <div class="form-field" x-data="{ show: false }">
                        <label for="b_password" class="form-field__label">{{ __('app.auth.password') }} *</label>
                        <div class="password-input">
                            <input
                                id="b_password"
                                :type="show ? 'text' : 'password'"
                                name="password"
                                required
                                minlength="8"
                                autocomplete="new-password"
                                class="form-field__input"
                                aria-invalid="{{ $isBuyerOld && $errors->has('password') ? 'true' : 'false' }}"
                                aria-describedby="b_password_help{{ $isBuyerOld && $errors->has('password') ? ' b_password_err' : '' }}"
                            >
                            <button
                                type="button"
                                class="password-input__toggle"
                                @click="show = !show"
                                :aria-label="show ? @js(__('app.auth.hide_password')) : @js(__('app.auth.show_password'))"
                            >
                                <span x-show="!show"><x-ui.icon name="eye" :size="16" /></span>
                                <span x-show="show" x-cloak><x-ui.icon name="eye-off" :size="16" /></span>
                            </button>
                        </div>
                        <span id="b_password_help" class="form-field__help">{{ __('app.auth.password_help') }}</span>
                        @if ($isBuyerOld)
                            @error('password')<span id="b_password_err" class="form-field__error" role="alert">{{ $message }}</span>@enderror
                        @endif
                    </div>

                    <div class="form-field" x-data="{ show: false }">
                        <label for="b_password_confirmation" class="form-field__label">{{ __('app.auth.retype_password') }} *</label>
                        <div class="password-input">
                            <input
                                id="b_password_confirmation"
                                :type="show ? 'text' : 'password'"
                                name="password_confirmation"
                                required
                                minlength="8"
                                autocomplete="new-password"
                                class="form-field__input"
                                aria-invalid="{{ $isBuyerOld && $errors->has('password_confirmation') ? 'true' : 'false' }}"
                                @if ($isBuyerOld && $errors->has('password_confirmation')) aria-describedby="b_password_confirm_err" @endif
                            >
                            <button
                                type="button"
                                class="password-input__toggle"
                                @click="show = !show"
                                :aria-label="show ? @js(__('app.auth.hide_password')) : @js(__('app.auth.show_password'))"
                            >
                                <span x-show="!show"><x-ui.icon name="eye" :size="16" /></span>
                                <span x-show="show" x-cloak><x-ui.icon name="eye-off" :size="16" /></span>
                            </button>
                        </div>
                        @if ($isBuyerOld)
                            @error('password_confirmation')<span id="b_password_confirm_err" class="form-field__error" role="alert">{{ $message }}</span>@enderror
                        @endif
                    </div>
                </div>

                <h2 class="form-section__title">{{ __('app.auth.section_personal') }}</h2>
                <div class="form-grid">
                    <div class="form-field form-grid__full">
                        <label for="b_name" class="form-field__label">{{ __('app.auth.full_name') }} ({{ __('app.common.optional') }})</label>
                        <input id="b_name" type="text" name="name" value="{{ $isBuyerOld ? old('name') : '' }}" autocomplete="name" class="form-field__input">
                    </div>

                    <div class="form-field">
                        <label for="b_dob" class="form-field__label">{{ __('app.auth.date_of_birth') }} *</label>
                        <input
                            id="b_dob"
                            type="date"
                            name="date_of_birth"
                            max="{{ now()->toDateString() }}"
                            value="{{ $isBuyerOld ? old('date_of_birth') : '' }}"
                            required
                            class="form-field__input"
                            aria-invalid="{{ $isBuyerOld && $errors->has('date_of_birth') ? 'true' : 'false' }}"
                            @if ($isBuyerOld && $errors->has('date_of_birth')) aria-describedby="b_dob_err" @endif
                        >
                        @if ($isBuyerOld)
                            @error('date_of_birth')<span id="b_dob_err" class="form-field__error" role="alert">{{ $message }}</span>@enderror
                        @endif
                    </div>

                    <fieldset class="fieldset-reset">
                        <legend class="form-field__label">{{ __('app.auth.gender') }} *</legend>
                        <div class="radio-row">
                            <label>
                                <input type="radio" name="gender" value="male" required @checked($isBuyerOld && old('gender') === 'male')>
                                <span>{{ __('app.common.male') }}</span>
                            </label>
                            <label>
                                <input type="radio" name="gender" value="female" required @checked($isBuyerOld && old('gender') === 'female')>
                                <span>{{ __('app.common.female') }}</span>
                            </label>
                        </div>
                        @if ($isBuyerOld)
                            @error('gender')<span class="form-field__error" role="alert">{{ $message }}</span>@enderror
                        @endif
                    </fieldset>
                </div>

                <h2 class="form-section__title">{{ __('app.auth.section_address') }}</h2>
                <div class="form-grid">
                    <div class="form-field form-grid__full">
                        <label for="b_address" class="form-field__label">{{ __('app.auth.address') }} *</label>
                        <textarea
                            id="b_address"
                            name="address"
                            required
                            class="form-field__textarea"
                            aria-invalid="{{ $isBuyerOld && $errors->has('address') ? 'true' : 'false' }}"
                            @if ($isBuyerOld && $errors->has('address')) aria-describedby="b_address_err" @endif
                        >{{ $isBuyerOld ? old('address') : '' }}</textarea>
                        @if ($isBuyerOld)
                            @error('address')<span id="b_address_err" class="form-field__error" role="alert">{{ $message }}</span>@enderror
                        @endif
                    </div>

                    <div class="form-field">
                        <label for="b_city" class="form-field__label">{{ __('app.auth.city') }} *</label>
                        <select
                            id="b_city"
                            name="city_id"
                            required
                            class="form-field__select"
                            aria-invalid="{{ $isBuyerOld && $errors->has('city_id') ? 'true' : 'false' }}"
                            @if ($isBuyerOld && $errors->has('city_id')) aria-describedby="b_city_err" @endif
                        >
                            <option value="">{{ __('app.common.select_city') }}</option>
                            @foreach ($cities as $city)
                                <option value="{{ $city->id }}" @selected($isBuyerOld && (int) old('city_id') === $city->id)>
                                    {{ $city->name }} ({{ $city->province->name }})
                                </option>
                            @endforeach
                        </select>
                        @if ($isBuyerOld)
                            @error('city_id')<span id="b_city_err" class="form-field__error" role="alert">{{ $message }}</span>@enderror
                        @endif
                    </div>

                    <div class="form-field">
                        <label for="b_contact" class="form-field__label">{{ __('app.auth.contact_no') }} *</label>
                        <input
                            id="b_contact"
                            type="tel"
                            name="contact_no"
                            value="{{ $isBuyerOld ? old('contact_no') : '' }}"
                            required
                            autocomplete="tel"
                            class="form-field__input"
                            placeholder="0812xxxxxxxx"
                            aria-invalid="{{ $isBuyerOld && $errors->has('contact_no') ? 'true' : 'false' }}"
                            @if ($isBuyerOld && $errors->has('contact_no')) aria-describedby="b_contact_err" @endif
                        >
                        @if ($isBuyerOld)
                            @error('contact_no')<span id="b_contact_err" class="form-field__error" role="alert">{{ $message }}</span>@enderror
                        @endif
                    </div>
                </div>

                <h2 class="form-section__title">{{ __('app.auth.section_payment') }}</h2>
                <div class="form-grid">
                    <div class="form-field form-grid__full">
                        <label for="b_paypal" class="form-field__label">{{ __('app.auth.paypal_id') }} ({{ __('app.common.optional') }})</label>
                        <input id="b_paypal" type="text" name="paypal_id" value="{{ $isBuyerOld ? old('paypal_id') : '' }}" class="form-field__input" placeholder="nama@example.com" aria-describedby="b_paypal_help">
                        <span id="b_paypal_help" class="form-field__help">{{ __('app.auth.paypal_help') }}</span>
                    </div>
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn btn--primary btn--lg btn--min-cta" :disabled="submitting">
                        <span x-show="!submitting">{{ __('app.common.submit') }}</span>
                        <span x-show="submitting" x-cloak>{{ __('app.common.processing') }}</span>
                    </button>
                    <button
                        type="button"
                        class="btn btn--ghost"
                        @click="$dispatch('open-confirm', { form: $el.closest('form'), action: 'reset', title: @js(__('app.confirm.clear_form_title')), message: @js(__('app.confirm.clear_form_message')), confirmLabel: @js(__('app.common.clear')), variant: 'danger' })"
                    >
                        {{ __('app.common.clear') }}
                    </button>
                </div>
            </form>

            {{-- TAB 2: Vendor Application Form (Guest-accessible, starts pending until Admin approves) --}}
            <form
                id="panel-vendor"
                role="tabpanel"
                aria-labelledby="tab-btn-vendor"
                x-show="tab === 'vendor'"
                @if ($activeTab !== 'vendor') x-cloak @endif
                method="POST"
                action="{{ route('register.vendor') }}"
                class="form-section"
                x-data="{ submitting: false }"
                @submit="submitting = true"
            >
                @csrf
                <input type="hidden" name="_form_type" value="vendor">

                <div class="alert alert--info">
                    <x-ui.icon name="info" :size="18" />
                    <span>{{ __('app.auth.vendor_pending_notice') }}</span>
                </div>

                <h2 class="form-section__title">{{ __('app.auth.section_account') }}</h2>
                <div class="form-grid">
                    <div class="form-field">
                        <label for="v_username" class="form-field__label">{{ __('app.auth.username') }} *</label>
                        <input
                            id="v_username"
                            type="text"
                            name="username"
                            value="{{ $isVendorOld ? old('username') : '' }}"
                            required
                            autocomplete="username"
                            class="form-field__input"
                            aria-invalid="{{ $isVendorOld && $errors->has('username') ? 'true' : 'false' }}"
                            @if ($isVendorOld && $errors->has('username')) aria-describedby="v_username_err" @endif
                        >
                        @if ($isVendorOld)
                            @error('username')<span id="v_username_err" class="form-field__error" role="alert">{{ $message }}</span>@enderror
                        @endif
                    </div>

                    <div class="form-field">
                        <label for="v_owner" class="form-field__label">{{ __('app.auth.owner_name') }} *</label>
                        <input
                            id="v_owner"
                            type="text"
                            name="owner_name"
                            value="{{ $isVendorOld ? old('owner_name') : '' }}"
                            required
                            class="form-field__input"
                            aria-invalid="{{ $isVendorOld && $errors->has('owner_name') ? 'true' : 'false' }}"
                            @if ($isVendorOld && $errors->has('owner_name')) aria-describedby="v_owner_err" @endif
                        >
                        @if ($isVendorOld)
                            @error('owner_name')<span id="v_owner_err" class="form-field__error" role="alert">{{ $message }}</span>@enderror
                        @endif
                    </div>

                    <div class="form-field">
                        <label for="v_email" class="form-field__label">{{ __('app.auth.email') }} *</label>
                        <input
                            id="v_email"
                            type="email"
                            name="email"
                            value="{{ $isVendorOld ? old('email') : '' }}"
                            required
                            autocomplete="email"
                            class="form-field__input"
                            aria-invalid="{{ $isVendorOld && $errors->has('email') ? 'true' : 'false' }}"
                            @if ($isVendorOld && $errors->has('email')) aria-describedby="v_email_err" @endif
                        >
                        @if ($isVendorOld)
                            @error('email')<span id="v_email_err" class="form-field__error" role="alert">{{ $message }}</span>@enderror
                        @endif
                    </div>

                    <div class="form-field">
                        <label for="v_contact" class="form-field__label">{{ __('app.auth.contact_no') }} *</label>
                        <input
                            id="v_contact"
                            type="tel"
                            name="contact_no"
                            value="{{ $isVendorOld ? old('contact_no') : '' }}"
                            required
                            autocomplete="tel"
                            class="form-field__input"
                            placeholder="0812xxxxxxxx"
                            aria-invalid="{{ $isVendorOld && $errors->has('contact_no') ? 'true' : 'false' }}"
                            @if ($isVendorOld && $errors->has('contact_no')) aria-describedby="v_contact_err" @endif
                        >
                        @if ($isVendorOld)
                            @error('contact_no')<span id="v_contact_err" class="form-field__error" role="alert">{{ $message }}</span>@enderror
                        @endif
                    </div>

                    <div class="form-field" x-data="{ show: false }">
                        <label for="v_password" class="form-field__label">{{ __('app.auth.password') }} *</label>
                        <div class="password-input">
                            <input
                                id="v_password"
                                :type="show ? 'text' : 'password'"
                                name="password"
                                required
                                minlength="8"
                                autocomplete="new-password"
                                class="form-field__input"
                                aria-invalid="{{ $isVendorOld && $errors->has('password') ? 'true' : 'false' }}"
                                aria-describedby="v_password_help{{ $isVendorOld && $errors->has('password') ? ' v_password_err' : '' }}"
                            >
                            <button
                                type="button"
                                class="password-input__toggle"
                                @click="show = !show"
                                :aria-label="show ? @js(__('app.auth.hide_password')) : @js(__('app.auth.show_password'))"
                            >
                                <span x-show="!show"><x-ui.icon name="eye" :size="16" /></span>
                                <span x-show="show" x-cloak><x-ui.icon name="eye-off" :size="16" /></span>
                            </button>
                        </div>
                        <span id="v_password_help" class="form-field__help">{{ __('app.auth.password_help') }}</span>
                        @if ($isVendorOld)
                            @error('password')<span id="v_password_err" class="form-field__error" role="alert">{{ $message }}</span>@enderror
                        @endif
                    </div>

                    <div class="form-field" x-data="{ show: false }">
                        <label for="v_password_confirmation" class="form-field__label">{{ __('app.auth.retype_password') }} *</label>
                        <div class="password-input">
                            <input
                                id="v_password_confirmation"
                                :type="show ? 'text' : 'password'"
                                name="password_confirmation"
                                required
                                minlength="8"
                                autocomplete="new-password"
                                class="form-field__input"
                                aria-invalid="{{ $isVendorOld && $errors->has('password_confirmation') ? 'true' : 'false' }}"
                                @if ($isVendorOld && $errors->has('password_confirmation')) aria-describedby="v_password_confirm_err" @endif
                            >
                            <button
                                type="button"
                                class="password-input__toggle"
                                @click="show = !show"
                                :aria-label="show ? @js(__('app.auth.hide_password')) : @js(__('app.auth.show_password'))"
                            >
                                <span x-show="!show"><x-ui.icon name="eye" :size="16" /></span>
                                <span x-show="show" x-cloak><x-ui.icon name="eye-off" :size="16" /></span>
                            </button>
                        </div>
                        @if ($isVendorOld)
                            @error('password_confirmation')<span id="v_password_confirm_err" class="form-field__error" role="alert">{{ $message }}</span>@enderror
                        @endif
                    </div>
                </div>

                <h2 class="form-section__title">{{ __('app.auth.section_shop') }}</h2>
                <div class="form-grid">
                    <div class="form-field">
                        <label for="v_shop_name" class="form-field__label">{{ __('app.auth.shop_name') }} *</label>
                        <input
                            id="v_shop_name"
                            type="text"
                            name="shop_name"
                            value="{{ $isVendorOld ? old('shop_name') : '' }}"
                            required
                            class="form-field__input"
                            aria-invalid="{{ $isVendorOld && $errors->has('shop_name') ? 'true' : 'false' }}"
                            @if ($isVendorOld && $errors->has('shop_name')) aria-describedby="v_shop_name_err" @endif
                        >
                        @if ($isVendorOld)
                            @error('shop_name')<span id="v_shop_name_err" class="form-field__error" role="alert">{{ $message }}</span>@enderror
                        @endif
                    </div>

                    <div class="form-field">
                        <label for="v_city" class="form-field__label">{{ __('app.auth.shop_city') }} *</label>
                        <select
                            id="v_city"
                            name="city_id"
                            required
                            class="form-field__select"
                            aria-invalid="{{ $isVendorOld && $errors->has('city_id') ? 'true' : 'false' }}"
                            @if ($isVendorOld && $errors->has('city_id')) aria-describedby="v_city_err" @endif
                        >
                            <option value="">{{ __('app.common.select_city') }}</option>
                            @foreach ($cities as $city)
                                <option value="{{ $city->id }}" @selected($isVendorOld && (int) old('city_id') === $city->id)>
                                    {{ $city->name }} ({{ $city->province->name }})
                                </option>
                            @endforeach
                        </select>
                        @if ($isVendorOld)
                            @error('city_id')<span id="v_city_err" class="form-field__error" role="alert">{{ $message }}</span>@enderror
                        @endif
                    </div>

                    <div class="form-field form-grid__full">
                        <label for="v_shop_address" class="form-field__label">{{ __('app.auth.shop_address') }} *</label>
                        <textarea
                            id="v_shop_address"
                            name="shop_address"
                            required
                            class="form-field__textarea"
                            aria-invalid="{{ $isVendorOld && $errors->has('shop_address') ? 'true' : 'false' }}"
                            @if ($isVendorOld && $errors->has('shop_address')) aria-describedby="v_shop_address_err" @endif
                        >{{ $isVendorOld ? old('shop_address') : '' }}</textarea>
                        @if ($isVendorOld)
                            @error('shop_address')<span id="v_shop_address_err" class="form-field__error" role="alert">{{ $message }}</span>@enderror
                        @endif
                    </div>

                    <div class="form-field form-grid__full">
                        <label for="v_shop_desc" class="form-field__label">{{ __('app.auth.shop_description') }} *</label>
                        <textarea
                            id="v_shop_desc"
                            name="shop_description"
                            required
                            class="form-field__textarea"
                            aria-invalid="{{ $isVendorOld && $errors->has('shop_description') ? 'true' : 'false' }}"
                            @if ($isVendorOld && $errors->has('shop_description')) aria-describedby="v_shop_desc_err" @endif
                        >{{ $isVendorOld ? old('shop_description') : '' }}</textarea>
                        @if ($isVendorOld)
                            @error('shop_description')<span id="v_shop_desc_err" class="form-field__error" role="alert">{{ $message }}</span>@enderror
                        @endif
                    </div>

                    <div class="form-field">
                        <label for="v_bank" class="form-field__label">{{ __('app.auth.bank_name') }} ({{ __('app.common.optional') }})</label>
                        <input id="v_bank" type="text" name="bank_name" value="{{ $isVendorOld ? old('bank_name') : '' }}" class="form-field__input" placeholder="BCA / Mandiri / BRI">
                    </div>

                    <div class="form-field">
                        <label for="v_bank_no" class="form-field__label">{{ __('app.auth.bank_account_no') }} ({{ __('app.common.optional') }})</label>
                        <input id="v_bank_no" type="text" name="bank_account_no" value="{{ $isVendorOld ? old('bank_account_no') : '' }}" class="form-field__input">
                    </div>
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn btn--primary btn--lg" :disabled="submitting">
                        <span x-show="!submitting">{{ __('app.auth.submit_vendor') }}</span>
                        <span x-show="submitting" x-cloak>{{ __('app.common.processing') }}</span>
                    </button>
                    <button
                        type="button"
                        class="btn btn--ghost"
                        @click="$dispatch('open-confirm', { form: $el.closest('form'), action: 'reset', title: @js(__('app.confirm.clear_form_title')), message: @js(__('app.confirm.clear_form_message')), confirmLabel: @js(__('app.common.clear')), variant: 'danger' })"
                    >
                        {{ __('app.common.clear') }}
                    </button>
                </div>
            </form>

            <div class="auth-card__footer">
                <span>{{ __('app.auth.have_account') }}</span>
                <a href="{{ route('login') }}">{{ __('app.nav.login') }}</a>
            </div>
        </div>
    </div>
@endsection
