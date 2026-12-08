@extends('layouts.portal')

@section('title', __('portal.titles.vendor_profile'))

@section('content')
    <div class="page-head">
        <div class="page-head__text">
            <h1>{{ __('portal.titles.vendor_profile') }}</h1>
            <p class="t-muted">{{ __('portal.hints.city_change_note') }}</p>
        </div>
        <x-ui.order-badge :status="$shop->status" />
    </div>

    <div class="card card--medium">
        <form method="POST" action="{{ route('vendor.profile.update') }}" class="form-section">
            @csrf
            @method('PATCH')

            <div class="form-grid">
                <div class="form-field">
                    <label for="s_name" class="form-field__label">{{ __('app.auth.shop_name') }} *</label>
                    <input id="s_name" type="text" name="name" value="{{ old('name', $shop->name) }}" required class="form-field__input" aria-invalid="{{ $errors->has('name') ? 'true' : 'false' }}" @if ($errors->has('name')) aria-describedby="s_name_err" @endif>
                    @error('name')<span id="s_name_err" class="form-field__error" role="alert">{{ $message }}</span>@enderror
                </div>

                <div class="form-field">
                    <label for="s_city" class="form-field__label">{{ __('app.auth.shop_city') }} *</label>
                    <select id="s_city" name="city_id" required class="form-field__select" aria-invalid="{{ $errors->has('city_id') ? 'true' : 'false' }}">
                        @foreach ($cities as $city)
                            <option value="{{ $city->id }}" @selected((int) old('city_id', $shop->city_id) === $city->id)>
                                {{ $city->name }} ({{ $city->province->name }})
                            </option>
                        @endforeach
                    </select>
                    @error('city_id')<span class="form-field__error" role="alert">{{ $message }}</span>@enderror
                </div>

                <div class="form-field form-grid__full">
                    <label for="s_addr" class="form-field__label">{{ __('app.auth.shop_address') }} *</label>
                    <textarea id="s_addr" name="address" required class="form-field__textarea" aria-invalid="{{ $errors->has('address') ? 'true' : 'false' }}">{{ old('address', $shop->address) }}</textarea>
                    @error('address')<span class="form-field__error" role="alert">{{ $message }}</span>@enderror
                </div>

                <div class="form-field form-grid__full">
                    <label for="s_desc" class="form-field__label">{{ __('app.auth.shop_description') }} *</label>
                    <textarea id="s_desc" name="description" required class="form-field__textarea" aria-invalid="{{ $errors->has('description') ? 'true' : 'false' }}">{{ old('description', $shop->description) }}</textarea>
                    @error('description')<span class="form-field__error" role="alert">{{ $message }}</span>@enderror
                </div>

                <div class="form-field">
                    <label for="s_bank" class="form-field__label">{{ __('portal.fields.bank_name') }}</label>
                    <input id="s_bank" type="text" name="bank_name" value="{{ old('bank_name', $shop->bank_name) }}" class="form-field__input">
                </div>

                <div class="form-field">
                    <label for="s_acc" class="form-field__label">{{ __('portal.fields.bank_account_no') }}</label>
                    <input id="s_acc" type="text" name="bank_account_no" value="{{ old('bank_account_no', $shop->bank_account_no) }}" class="form-field__input t-code">
                </div>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn--primary">{{ __('portal.actions.save') }}</button>
            </div>
        </form>
    </div>
@endsection
