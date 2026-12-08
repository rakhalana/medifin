@extends('layouts.portal')

@section('title', __('portal.titles.admin_settings'))

@section('content')
    <div class="page-head">
        <h1>{{ __('portal.titles.admin_settings') }}</h1>
    </div>

    <div class="card card--narrow">
        <form method="POST" action="{{ route('admin.settings.update') }}" class="form-section" x-data="{ submitting: false }" @submit="submitting = true">
            @csrf @method('PATCH')

            <div class="form-grid">
                <div class="form-field">
                    <label for="st_tax" class="form-field__label">{{ __('portal.fields.tax_rate_percent') }} *</label>
                    <input id="st_tax" type="number" name="tax_rate_percent" min="0" max="50" step="0.1" value="{{ old('tax_rate_percent', $values['tax_rate_percent']) }}" required class="form-field__input t-num" aria-invalid="{{ $errors->has('tax_rate_percent') ? 'true' : 'false' }}" @if ($errors->has('tax_rate_percent')) aria-describedby="st_tax_err" @endif>
                    @error('tax_rate_percent')<span id="st_tax_err" class="form-field__error" role="alert">{{ $message }}</span>@enderror
                </div>

                <div class="form-field">
                    <label for="st_locale" class="form-field__label">{{ __('portal.fields.default_locale') }} *</label>
                    <select id="st_locale" name="default_locale" required class="form-field__select">
                        <option value="id" @selected(old('default_locale', $values['default_locale']) === 'id')>Bahasa Indonesia (ID)</option>
                        <option value="en" @selected(old('default_locale', $values['default_locale']) === 'en')>English (EN)</option>
                    </select>
                </div>

                <div class="form-field">
                    <label for="st_idle" class="form-field__label">{{ __('portal.fields.session_idle_minutes') }} *</label>
                    <input id="st_idle" type="number" name="session_idle_minutes" min="1" max="240" value="{{ old('session_idle_minutes', $values['session_idle_minutes']) }}" required class="form-field__input t-num" aria-invalid="{{ $errors->has('session_idle_minutes') ? 'true' : 'false' }}" aria-describedby="st_idle_help{{ $errors->has('session_idle_minutes') ? ' st_idle_err' : '' }}">
                    <span id="st_idle_help" class="form-field__help">{{ __('portal.hints.idle_demo_note') }}</span>
                    @error('session_idle_minutes')<span id="st_idle_err" class="form-field__error" role="alert">{{ $message }}</span>@enderror
                </div>

                <div class="form-field">
                    <label for="st_warn" class="form-field__label">{{ __('portal.fields.session_idle_warning_minutes') }} *</label>
                    <input id="st_warn" type="number" name="session_idle_warning_minutes" min="1" max="60" value="{{ old('session_idle_warning_minutes', $values['session_idle_warning_minutes']) }}" required class="form-field__input t-num" aria-invalid="{{ $errors->has('session_idle_warning_minutes') ? 'true' : 'false' }}" @if ($errors->has('session_idle_warning_minutes')) aria-describedby="st_warn_err" @endif>
                    @error('session_idle_warning_minutes')<span id="st_warn_err" class="form-field__error" role="alert">{{ $message }}</span>@enderror
                </div>

                <div class="form-field form-grid__full">
                    <label for="st_email" class="form-field__label">{{ __('portal.fields.support_email') }} *</label>
                    <input id="st_email" type="email" name="support_email" value="{{ old('support_email', $values['support_email']) }}" required class="form-field__input" aria-invalid="{{ $errors->has('support_email') ? 'true' : 'false' }}" @if ($errors->has('support_email')) aria-describedby="st_email_err" @endif>
                    @error('support_email')<span id="st_email_err" class="form-field__error" role="alert">{{ $message }}</span>@enderror
                </div>
            </div>

            <label class="checkbox-inline">
                <input type="checkbox" name="ai_chatbot_enabled" value="1" @checked((bool) old('ai_chatbot_enabled', $values['ai_chatbot_enabled']))>
                <span>{{ __('portal.fields.ai_chatbot_enabled') }}</span>
            </label>

            <div class="form-actions">
                <button type="submit" class="btn btn--primary" :disabled="submitting">
                    <span x-show="!submitting">{{ __('portal.actions.save') }}</span>
                    <span x-show="submitting" x-cloak>{{ __('app.common.processing') }}</span>
                </button>
            </div>
        </form>
    </div>
@endsection
