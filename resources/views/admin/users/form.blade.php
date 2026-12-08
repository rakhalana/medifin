@extends('layouts.portal')

@section('title', $isEdit ? __('portal.titles.admin_user_edit') : __('portal.titles.admin_user_create'))

@section('content')
    <a href="{{ route('admin.users.index') }}" class="breadcrumb-link">
        <x-ui.icon name="arrow-left" :size="16" />
        <span>{{ __('portal.titles.admin_users') }}</span>
    </a>

    <div class="card card--form">
        <h1 class="mb-5">
            {{ $isEdit ? __('portal.titles.admin_user_edit') : __('portal.titles.admin_user_create') }}
        </h1>

        <form method="POST" action="{{ $isEdit ? route('admin.users.update', $record) : route('admin.users.store') }}" class="form-section" x-data="{ submitting: false }" @submit="submitting = true">
            @csrf
            @if ($isEdit) @method('PATCH') @endif

            <div class="form-grid">
                <div class="form-field">
                    <label for="u_username" class="form-field__label">{{ __('app.auth.username') }} *</label>
                    <input id="u_username" type="text" name="username" value="{{ old('username', $record->username) }}" required class="form-field__input" aria-invalid="{{ $errors->has('username') ? 'true' : 'false' }}" @if ($errors->has('username')) aria-describedby="u_username_err" @endif>
                    @error('username')<span id="u_username_err" class="form-field__error" role="alert">{{ $message }}</span>@enderror
                </div>

                <div class="form-field">
                    <label for="u_name" class="form-field__label">{{ __('app.auth.full_name') }} *</label>
                    <input id="u_name" type="text" name="name" value="{{ old('name', $record->name) }}" required class="form-field__input" aria-invalid="{{ $errors->has('name') ? 'true' : 'false' }}" @if ($errors->has('name')) aria-describedby="u_name_err" @endif>
                    @error('name')<span id="u_name_err" class="form-field__error" role="alert">{{ $message }}</span>@enderror
                </div>

                <div class="form-field">
                    <label for="u_email" class="form-field__label">{{ __('app.auth.email') }} *</label>
                    <input id="u_email" type="email" name="email" value="{{ old('email', $record->email) }}" required class="form-field__input" aria-invalid="{{ $errors->has('email') ? 'true' : 'false' }}" @if ($errors->has('email')) aria-describedby="u_email_err" @endif>
                    @error('email')<span id="u_email_err" class="form-field__error" role="alert">{{ $message }}</span>@enderror
                </div>

                <div class="form-field">
                    <label for="u_role" class="form-field__label">{{ __('app.account.role') }} *</label>
                    <select id="u_role" name="role" required class="form-field__select" aria-invalid="{{ $errors->has('role') ? 'true' : 'false' }}" @if ($errors->has('role')) aria-describedby="u_role_err" @endif>
                        @foreach (['buyer', 'vendor', 'admin'] as $r)
                            <option value="{{ $r }}" @selected(old('role', $record->role) === $r)>{{ __('app.roles.'.$r) }}</option>
                        @endforeach
                    </select>
                    @error('role')<span id="u_role_err" class="form-field__error" role="alert">{{ $message }}</span>@enderror
                </div>

                <div class="form-field form-grid__full" x-data="{ show: false }">
                    <label for="u_password" class="form-field__label">
                        {{ $isEdit ? __('portal.fields.password_optional') : __('app.auth.password').' *' }}
                    </label>
                    <div class="password-input">
                        <input
                            id="u_password"
                            :type="show ? 'text' : 'password'"
                            name="password"
                            minlength="8"
                            autocomplete="new-password"
                            @required(! $isEdit)
                            class="form-field__input"
                            aria-invalid="{{ $errors->has('password') ? 'true' : 'false' }}"
                            @if ($errors->has('password')) aria-describedby="u_password_err" @endif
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
                    @error('password')<span id="u_password_err" class="form-field__error" role="alert">{{ $message }}</span>@enderror
                </div>

                <div class="form-field">
                    <label for="u_city" class="form-field__label">{{ __('app.auth.city') }}</label>
                    <select id="u_city" name="city_id" class="form-field__select">
                        <option value="">-</option>
                        @foreach ($cities as $c)
                            <option value="{{ $c->id }}" @selected((int) old('city_id', $record->city_id) === $c->id)>{{ $c->name }} ({{ $c->province->name }})</option>
                        @endforeach
                    </select>
                </div>

                <div class="form-field">
                    <label for="u_contact" class="form-field__label">{{ __('app.auth.contact_no') }}</label>
                    <input id="u_contact" type="text" name="contact_no" value="{{ old('contact_no', $record->contact_no) }}" class="form-field__input">
                </div>

                <div class="form-field">
                    <label for="u_dob" class="form-field__label">{{ __('app.auth.date_of_birth') }}</label>
                    <input id="u_dob" type="date" name="date_of_birth" value="{{ old('date_of_birth', $record->date_of_birth?->toDateString()) }}" class="form-field__input">
                </div>

                <div class="form-field">
                    <label for="u_gender" class="form-field__label">{{ __('app.auth.gender') }}</label>
                    <select id="u_gender" name="gender" class="form-field__select">
                        <option value="">-</option>
                        <option value="male" @selected(old('gender', $record->gender) === 'male')>{{ __('app.common.male') }}</option>
                        <option value="female" @selected(old('gender', $record->gender) === 'female')>{{ __('app.common.female') }}</option>
                    </select>
                </div>

                <div class="form-field">
                    <label for="u_paypal" class="form-field__label">{{ __('app.auth.paypal_id') }}</label>
                    <input id="u_paypal" type="text" name="paypal_id" value="{{ old('paypal_id', $record->paypal_id) }}" class="form-field__input">
                </div>

                <div class="form-field">
                    <label for="u_locale" class="form-field__label">{{ __('app.account.preferred_locale') }}</label>
                    <select id="u_locale" name="preferred_locale" class="form-field__select">
                        <option value="id" @selected(old('preferred_locale', $record->preferred_locale) === 'id')>ID</option>
                        <option value="en" @selected(old('preferred_locale', $record->preferred_locale) === 'en')>EN</option>
                    </select>
                </div>

                <div class="form-field form-grid__full">
                    <label for="u_address" class="form-field__label">{{ __('app.auth.address') }}</label>
                    <textarea id="u_address" name="address" class="form-field__textarea">{{ old('address', $record->address) }}</textarea>
                </div>
            </div>

            <label class="checkbox-inline">
                <input type="checkbox" name="is_active" value="1" @checked((bool) old('is_active', $record->is_active))>
                <span>{{ __('portal.fields.active') }}</span>
            </label>

            <div class="form-actions">
                <button type="submit" class="btn btn--primary" :disabled="submitting">
                    <span x-show="!submitting">{{ $isEdit ? __('portal.actions.update') : __('portal.actions.save') }}</span>
                    <span x-show="submitting" x-cloak>{{ __('app.common.processing') }}</span>
                </button>
                <a href="{{ route('admin.users.index') }}" class="btn btn--secondary">{{ __('app.common.cancel') }}</a>
            </div>
        </form>
    </div>
@endsection
