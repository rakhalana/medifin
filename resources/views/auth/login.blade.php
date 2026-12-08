@extends('layouts.storefront')

@section('title', __('app.nav.login'))

@section('content')
    <div class="auth-wrap">
        <div class="auth-card">
            <div class="auth-card__head">
                <h1>{{ __('app.auth.login_title') }}</h1>
                <p class="t-muted">{{ __('app.auth.login_subtitle') }}</p>
            </div>

            <form method="POST" action="{{ route('login.store') }}" class="form-section" x-data="{ submitting: false }" @submit="submitting = true">
                @csrf

                <div class="form-field">
                    <label for="user_id" class="form-field__label">{{ __('app.auth.user_id') }}</label>
                    <input
                        id="user_id"
                        type="text"
                        name="user_id"
                        value="{{ old('user_id') }}"
                        placeholder="{{ __('app.auth.user_id_placeholder') }}"
                        autocomplete="username"
                        required
                        autofocus
                        class="form-field__input"
                        aria-invalid="{{ $errors->has('user_id') ? 'true' : 'false' }}"
                        @if ($errors->has('user_id')) aria-describedby="user_id_error" @endif
                    >
                    @error('user_id')
                        <span id="user_id_error" class="form-field__error" role="alert">{{ $message }}</span>
                    @enderror
                </div>

                <div class="form-field" x-data="{ show: false }">
                    <label for="password" class="form-field__label">{{ __('app.auth.password') }}</label>
                    <div class="password-input">
                        <input
                            id="password"
                            :type="show ? 'text' : 'password'"
                            name="password"
                            autocomplete="current-password"
                            required
                            class="form-field__input"
                            aria-invalid="{{ $errors->has('password') ? 'true' : 'false' }}"
                            @if ($errors->has('password')) aria-describedby="password_error" @endif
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
                    @error('password')
                        <span id="password_error" class="form-field__error" role="alert">{{ $message }}</span>
                    @enderror
                </div>

                <label class="checkbox-inline">
                    <input type="checkbox" name="remember" value="1" @checked(old('remember'))>
                    <span>{{ __('app.auth.remember_me') }}</span>
                </label>

                <button type="submit" class="btn btn--primary btn--lg btn--block" :disabled="submitting">
                    <span x-show="!submitting">{{ __('app.auth.login_button') }}</span>
                    <span x-show="submitting" x-cloak>{{ __('app.common.processing') }}</span>
                </button>
            </form>

            <div class="auth-card__footer">
                <span>{{ __('app.auth.no_account') }}</span>
                <a href="{{ route('register') }}">{{ __('app.auth.register_buyer_link') }}</a>
                <span aria-hidden="true">&middot;</span>
                <a href="{{ route('register', ['type' => 'vendor']) }}">{{ __('app.auth.register_vendor_link') }}</a>
            </div>
        </div>

        @if ($demoMode)
            <details class="demo-accordion">
                <summary>
                    <span>{{ __('app.auth.demo_accounts_title') }}</span>
                    <x-ui.icon name="chevron-down" :size="16" />
                </summary>
                <div class="demo-accordion__body" x-data="{ busy: '' }">
                    <p class="t-caption">{{ __('app.auth.demo_accounts_note') }}</p>
                    @foreach ($demoUsernames as $demoUser)
                        <form
                            method="POST"
                            action="{{ route('login.demo') }}"
                            @submit="if (busy !== '') { $event.preventDefault(); return; } busy = '{{ $demoUser }}'"
                        >
                            @csrf
                            <input type="hidden" name="username" value="{{ $demoUser }}">
                            <button
                                type="submit"
                                class="demo-accordion__item"
                                :disabled="busy !== ''"
                                :aria-busy="(busy === '{{ $demoUser }}').toString()"
                            >
                                <span class="t-code">{{ $demoUser }}</span>
                                <span class="demo-accordion__meta">
                                    <span x-show="busy !== '{{ $demoUser }}'">{{ __('app.auth.demo_roles.'.$demoUser) }}</span>
                                    <span x-show="busy === '{{ $demoUser }}'" x-cloak>{{ __('app.common.processing') }}</span>
                                    <x-ui.icon name="arrow-right" :size="14" class="demo-accordion__arrow" />
                                </span>
                            </button>
                        </form>
                    @endforeach
                </div>
            </details>
        @endif
    </div>
@endsection
