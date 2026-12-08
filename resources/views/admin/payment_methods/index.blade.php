@extends('layouts.portal')

@section('title', __('portal.titles.admin_payment_methods'))

@section('content')
    <div class="page-head">
        <h1>{{ __('portal.titles.admin_payment_methods') }}</h1>
    </div>

    <div class="master-split">
        <div>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th scope="col">{{ __('portal.fields.code') }} / {{ __('portal.fields.name') }}</th>
                            <th scope="col">{{ __('portal.fields.type') }}</th>
                            <th scope="col">{{ __('portal.fields.bank_name') }}</th>
                            <th scope="col">{{ __('portal.fields.status') }}</th>
                            <th scope="col" class="t-right">{{ __('portal.fields.actions') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($methods as $pm)
                            @php $pmTypeKey = 'portal.payment_method_types.'.$pm->type; @endphp
                            <tr>
                                <td>
                                    <strong>{{ $pm->name }}</strong>
                                    <div class="t-caption t-code">{{ $pm->code }}</div>
                                </td>
                                <td><span class="badge badge--neutral">{{ \Illuminate\Support\Facades\Lang::has($pmTypeKey) ? __($pmTypeKey) : $pm->type }}</span></td>
                                <td>{{ $pm->bank_name ?: '-' }}</td>
                                <td><span class="badge {{ $pm->is_active ? 'badge--success' : 'badge--neutral' }}">{{ $pm->is_active ? __('portal.fields.active') : __('portal.fields.inactive') }}</span></td>
                                <td class="t-right">
                                    <div class="row-actions">
                                        <a href="{{ route('admin.payment_methods.index', ['edit' => $pm->id]) }}" class="btn btn--secondary btn--sm">{{ __('portal.actions.edit') }}</a>
                                        @if ($pm->code !== 'cod')
                                            <form
                                                method="POST"
                                                action="{{ route('admin.payment_methods.destroy', $pm) }}"
                                                x-data
                                                @submit.prevent="$dispatch('open-confirm', { form: $el, title: @js(__('app.confirm.delete_title')), message: @js(__('app.confirm.delete_item_message', ['name' => $pm->name])), confirmLabel: @js(__('portal.actions.delete')), variant: 'danger' })"
                                            >
                                                @csrf @method('DELETE')
                                                <button type="submit" class="btn btn--danger-ghost btn--icon" aria-label="{{ __('portal.actions.delete') }} {{ $pm->name }}"><x-ui.icon name="trash-2" :size="15" /></button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="cell-empty">{{ __('portal.hints.no_data') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            {{ $methods->links() }}
        </div>

        <aside class="card">
            <h2 class="mb-4">{{ $editing ? __('portal.actions.edit') : __('portal.actions.add_new') }}</h2>
            <form method="POST" action="{{ $editing ? route('admin.payment_methods.update', $editing) : route('admin.payment_methods.store') }}" class="form-section">
                @csrf
                @if ($editing) @method('PATCH') @endif
                <div class="form-field">
                    <label for="pm_code" class="form-field__label">{{ __('portal.fields.code') }} *</label>
                    <input id="pm_code" type="text" name="code" value="{{ old('code', $editing?->code) }}" required class="form-field__input t-code" placeholder="card_cimb" aria-invalid="{{ $errors->has('code') ? 'true' : 'false' }}" @if ($errors->has('code')) aria-describedby="pm_code_err" @endif>
                    @error('code')<span id="pm_code_err" class="form-field__error" role="alert">{{ $message }}</span>@enderror
                </div>
                <div class="form-field">
                    <label for="pm_type" class="form-field__label">{{ __('portal.fields.type') }} *</label>
                    <select id="pm_type" name="type" required class="form-field__select">
                        <option value="prepaid_card" @selected(old('type', $editing?->type) === 'prepaid_card')>{{ __('portal.payment_method_types.prepaid_card') }}</option>
                        <option value="prepaid_paypal" @selected(old('type', $editing?->type) === 'prepaid_paypal')>{{ __('portal.payment_method_types.prepaid_paypal') }}</option>
                        <option value="postpaid_cod" @selected(old('type', $editing?->type) === 'postpaid_cod')>{{ __('portal.payment_method_types.postpaid_cod') }}</option>
                    </select>
                </div>
                <div class="form-field">
                    <label for="pm_name" class="form-field__label">{{ __('portal.fields.name') }} *</label>
                    <input id="pm_name" type="text" name="name" value="{{ old('name', $editing?->name) }}" required class="form-field__input" aria-invalid="{{ $errors->has('name') ? 'true' : 'false' }}" @if ($errors->has('name')) aria-describedby="pm_name_err" @endif>
                    @error('name')<span id="pm_name_err" class="form-field__error" role="alert">{{ $message }}</span>@enderror
                </div>
                <div class="form-field">
                    <label for="pm_bank" class="form-field__label">{{ __('portal.fields.bank_name') }}</label>
                    <input id="pm_bank" type="text" name="bank_name" value="{{ old('bank_name', $editing?->bank_name) }}" class="form-field__input">
                </div>
                <label class="checkbox-inline">
                    <input type="checkbox" name="is_active" value="1" @checked((bool) old('is_active', $editing?->is_active ?? true))>
                    <span>{{ __('portal.fields.active') }}</span>
                </label>
                <div class="form-actions">
                    <button type="submit" class="btn btn--primary">{{ $editing ? __('portal.actions.update') : __('portal.actions.save') }}</button>
                    @if ($editing)
                        <a href="{{ route('admin.payment_methods.index') }}" class="btn btn--ghost">{{ __('portal.actions.cancel_edit') }}</a>
                    @endif
                </div>
            </form>
        </aside>
    </div>
@endsection
