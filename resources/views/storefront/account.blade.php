@extends(auth()->user()->isAdmin() || auth()->user()->isVendor() ? 'layouts.portal' : 'layouts.storefront')

@section('title', __('app.account.title'))

@section('content')
    <div class="page-head">
        <div class="page-head__text">
            <h1>{{ __('app.account.title') }}</h1>
            <p class="t-muted">{{ __('app.account.subtitle') }}</p>
        </div>
    </div>

    <div class="two-col-grid">
        <section class="card">
            <h2 class="mb-2">{{ __('app.account.profile_title') }}</h2>
            <p class="t-caption mb-4">{{ __('app.account.readonly_note') }}</p>

            <form method="POST" action="{{ route('account.profile') }}" class="form-section" x-data="{ submitting: false }" @submit="submitting = true">
                @csrf
                @method('PATCH')

                <div class="form-grid">
                    <div class="form-field">
                        <label for="p_user_code" class="form-field__label">{{ __('app.account.user_code') }}</label>
                        <input id="p_user_code" type="text" value="{{ $user->user_code }}" disabled class="form-field__input t-code">
                    </div>

                    <div class="form-field">
                        <label for="p_role" class="form-field__label">{{ __('app.account.role') }}</label>
                        <input id="p_role" type="text" value="{{ __('app.roles.'.$user->role) }}" disabled class="form-field__input">
                    </div>

                    <div class="form-field">
                        <label for="p_username" class="form-field__label">{{ __('app.auth.username') }}</label>
                        <input id="p_username" type="text" value="{{ $user->username }}" disabled class="form-field__input">
                    </div>

                    <div class="form-field">
                        <label for="p_email" class="form-field__label">{{ __('app.auth.email') }}</label>
                        <input id="p_email" type="email" value="{{ $user->email }}" disabled class="form-field__input">
                    </div>

                    <div class="form-field form-grid__full">
                        <label for="p_name" class="form-field__label">{{ __('app.auth.full_name') }} *</label>
                        <input
                            id="p_name"
                            type="text"
                            name="name"
                            value="{{ old('name', $user->name) }}"
                            required
                            class="form-field__input"
                            aria-invalid="{{ $errors->has('name') ? 'true' : 'false' }}"
                            @if ($errors->has('name')) aria-describedby="p_name_err" @endif
                        >
                        @error('name')<span id="p_name_err" class="form-field__error" role="alert">{{ $message }}</span>@enderror
                    </div>

                    <div class="form-field">
                        <label for="p_dob" class="form-field__label">{{ __('app.auth.date_of_birth') }}</label>
                        <input
                            id="p_dob"
                            type="date"
                            name="date_of_birth"
                            max="{{ now()->toDateString() }}"
                            value="{{ old('date_of_birth', $user->date_of_birth?->toDateString()) }}"
                            class="form-field__input"
                            aria-invalid="{{ $errors->has('date_of_birth') ? 'true' : 'false' }}"
                            @if ($errors->has('date_of_birth')) aria-describedby="p_dob_err" @endif
                        >
                        @error('date_of_birth')<span id="p_dob_err" class="form-field__error" role="alert">{{ $message }}</span>@enderror
                    </div>

                    <div class="form-field">
                        <label for="p_gender" class="form-field__label">{{ __('app.auth.gender') }}</label>
                        <select id="p_gender" name="gender" class="form-field__select">
                            <option value="">-</option>
                            <option value="male" @selected(old('gender', $user->gender) === 'male')>{{ __('app.common.male') }}</option>
                            <option value="female" @selected(old('gender', $user->gender) === 'female')>{{ __('app.common.female') }}</option>
                        </select>
                    </div>

                    <div class="form-field">
                        <label for="p_city" class="form-field__label">{{ __('app.auth.city') }} *</label>
                        <select
                            id="p_city"
                            name="city_id"
                            required
                            class="form-field__select"
                            aria-invalid="{{ $errors->has('city_id') ? 'true' : 'false' }}"
                            @if ($errors->has('city_id')) aria-describedby="p_city_err" @endif
                        >
                            <option value="">{{ __('app.common.select_city') }}</option>
                            @foreach ($cities as $city)
                                <option value="{{ $city->id }}" @selected((int) old('city_id', $user->city_id) === $city->id)>
                                    {{ $city->name }} ({{ $city->province->name }})
                                </option>
                            @endforeach
                        </select>
                        @error('city_id')<span id="p_city_err" class="form-field__error" role="alert">{{ $message }}</span>@enderror
                    </div>

                    <div class="form-field">
                        <label for="p_contact" class="form-field__label">{{ __('app.auth.contact_no') }} *</label>
                        <input
                            id="p_contact"
                            type="tel"
                            name="contact_no"
                            value="{{ old('contact_no', $user->contact_no) }}"
                            required
                            class="form-field__input"
                            aria-invalid="{{ $errors->has('contact_no') ? 'true' : 'false' }}"
                            @if ($errors->has('contact_no')) aria-describedby="p_contact_err" @endif
                        >
                        @error('contact_no')<span id="p_contact_err" class="form-field__error" role="alert">{{ $message }}</span>@enderror
                    </div>

                    <div class="form-field form-grid__full">
                        <label for="p_address" class="form-field__label">{{ __('app.auth.address') }} *</label>
                        <textarea
                            id="p_address"
                            name="address"
                            required
                            class="form-field__textarea"
                            aria-invalid="{{ $errors->has('address') ? 'true' : 'false' }}"
                            @if ($errors->has('address')) aria-describedby="p_address_err" @endif
                        >{{ old('address', $user->address) }}</textarea>
                        @error('address')<span id="p_address_err" class="form-field__error" role="alert">{{ $message }}</span>@enderror
                    </div>

                    <div class="form-field">
                        <label for="p_paypal" class="form-field__label">{{ __('app.auth.paypal_id') }} ({{ __('app.common.optional') }})</label>
                        <input id="p_paypal" type="text" name="paypal_id" value="{{ old('paypal_id', $user->paypal_id) }}" class="form-field__input">
                    </div>

                    <div class="form-field">
                        <label for="p_locale" class="form-field__label">{{ __('app.account.preferred_locale') }}</label>
                        <select id="p_locale" name="preferred_locale" class="form-field__select">
                            <option value="id" @selected(old('preferred_locale', $user->preferred_locale) === 'id')>Bahasa Indonesia (ID)</option>
                            <option value="en" @selected(old('preferred_locale', $user->preferred_locale) === 'en')>English (EN)</option>
                        </select>
                    </div>
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn btn--primary" :disabled="submitting">
                        <span x-show="!submitting">{{ __('app.common.save') }}</span>
                        <span x-show="submitting" x-cloak>{{ __('app.common.processing') }}</span>
                    </button>
                </div>
            </form>
        </section>

        <section class="card">
            <h2 class="mb-4">{{ __('app.account.password_title') }}</h2>

            <form method="POST" action="{{ route('account.password') }}" class="form-section" x-data="{ submitting: false }" @submit="submitting = true">
                @csrf
                @method('PATCH')

                <div class="form-field" x-data="{ show: false }">
                    <label for="current_password" class="form-field__label">{{ __('app.account.current_password') }} *</label>
                    <div class="password-input">
                        <input
                            id="current_password"
                            :type="show ? 'text' : 'password'"
                            name="current_password"
                            required
                            autocomplete="current-password"
                            class="form-field__input"
                            aria-invalid="{{ $errors->has('current_password') ? 'true' : 'false' }}"
                            @if ($errors->has('current_password')) aria-describedby="current_password_err" @endif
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
                    @error('current_password')<span id="current_password_err" class="form-field__error" role="alert">{{ $message }}</span>@enderror
                </div>

                <div class="form-field" x-data="{ show: false }">
                    <label for="new_password" class="form-field__label">{{ __('app.account.new_password') }} *</label>
                    <div class="password-input">
                        <input
                            id="new_password"
                            :type="show ? 'text' : 'password'"
                            name="password"
                            required
                            minlength="8"
                            autocomplete="new-password"
                            class="form-field__input"
                            aria-invalid="{{ $errors->has('password') ? 'true' : 'false' }}"
                            aria-describedby="new_password_help{{ $errors->has('password') ? ' new_password_err' : '' }}"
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
                    <span id="new_password_help" class="form-field__help">{{ __('app.auth.password_help') }}</span>
                    @error('password')<span id="new_password_err" class="form-field__error" role="alert">{{ $message }}</span>@enderror
                </div>

                <div class="form-field" x-data="{ show: false }">
                    <label for="new_password_confirmation" class="form-field__label">{{ __('app.account.confirm_new_password') }} *</label>
                    <div class="password-input">
                        <input
                            id="new_password_confirmation"
                            :type="show ? 'text' : 'password'"
                            name="password_confirmation"
                            required
                            minlength="8"
                            autocomplete="new-password"
                            class="form-field__input"
                            aria-invalid="{{ $errors->has('password_confirmation') ? 'true' : 'false' }}"
                            @if ($errors->has('password_confirmation')) aria-describedby="new_password_confirm_err" @endif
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
                    @error('password_confirmation')<span id="new_password_confirm_err" class="form-field__error" role="alert">{{ $message }}</span>@enderror
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn btn--secondary" :disabled="submitting">
                        <span x-show="!submitting">{{ __('app.account.save_password') }}</span>
                        <span x-show="submitting" x-cloak>{{ __('app.common.processing') }}</span>
                    </button>
                </div>
            </form>
        </section>
    </div>
@endsection
