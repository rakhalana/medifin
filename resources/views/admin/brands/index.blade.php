@extends('layouts.portal')

@section('title', __('portal.titles.admin_brands'))

@section('content')
    <div class="page-head">
        <h1>{{ __('portal.titles.admin_brands') }}</h1>
    </div>

    <div class="master-split">
        <div>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th scope="col">{{ __('portal.fields.name') }}</th>
                            <th scope="col">{{ __('portal.fields.country') }}</th>
                            <th scope="col" class="t-center">{{ __('portal.fields.products_count') }}</th>
                            <th scope="col">{{ __('portal.fields.status') }}</th>
                            <th scope="col" class="t-right">{{ __('portal.fields.actions') }}</th>
                        </tr>
                    </thead>
                    <tbody class="t-num">
                        @forelse ($brands as $brand)
                            <tr>
                                <td>
                                    <strong>{{ $brand->name }}</strong>
                                    <div class="t-caption t-code">{{ $brand->slug }}</div>
                                </td>
                                <td>{{ $brand->country ?: '-' }}</td>
                                <td class="t-center">{{ $brand->products_count }}</td>
                                <td><span class="badge {{ $brand->is_active ? 'badge--success' : 'badge--neutral' }}">{{ $brand->is_active ? __('portal.fields.active') : __('portal.fields.inactive') }}</span></td>
                                <td class="t-right">
                                    <div class="row-actions">
                                        <a href="{{ route('admin.brands.index', ['edit' => $brand->id]) }}" class="btn btn--secondary btn--sm">{{ __('portal.actions.edit') }}</a>
                                        <form
                                            method="POST"
                                            action="{{ route('admin.brands.destroy', $brand) }}"
                                            x-data
                                            @submit.prevent="$dispatch('open-confirm', { form: $el, title: @js(__('app.confirm.delete_title')), message: @js(__('app.confirm.delete_item_message', ['name' => $brand->name])), confirmLabel: @js(__('portal.actions.delete')), variant: 'danger' })"
                                        >
                                            @csrf @method('DELETE')
                                            <button type="submit" class="btn btn--danger-ghost btn--icon" aria-label="{{ __('portal.actions.delete') }} {{ $brand->name }}"><x-ui.icon name="trash-2" :size="15" /></button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="cell-empty">{{ __('portal.hints.no_data') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            {{ $brands->links() }}
        </div>

        <aside class="card">
            <h2 class="mb-4">{{ $editing ? __('portal.actions.edit') : __('portal.actions.add_new') }}</h2>
            <form method="POST" action="{{ $editing ? route('admin.brands.update', $editing) : route('admin.brands.store') }}" class="form-section">
                @csrf
                @if ($editing) @method('PATCH') @endif

                <div class="form-field">
                    <label for="b_name" class="form-field__label">{{ __('portal.fields.name') }} *</label>
                    <input id="b_name" type="text" name="name" value="{{ old('name', $editing?->name) }}" required class="form-field__input" aria-invalid="{{ $errors->has('name') ? 'true' : 'false' }}" @if ($errors->has('name')) aria-describedby="b_name_err" @endif>
                    @error('name')<span id="b_name_err" class="form-field__error" role="alert">{{ $message }}</span>@enderror
                </div>

                <div class="form-field">
                    <label for="b_country" class="form-field__label">{{ __('portal.fields.country') }}</label>
                    <input id="b_country" type="text" name="country" value="{{ old('country', $editing?->country) }}" class="form-field__input" placeholder="Indonesia / Japan / Germany" aria-invalid="{{ $errors->has('country') ? 'true' : 'false' }}" @if ($errors->has('country')) aria-describedby="b_country_err" @endif>
                    @error('country')<span id="b_country_err" class="form-field__error" role="alert">{{ $message }}</span>@enderror
                </div>

                <label class="checkbox-inline">
                    <input type="checkbox" name="is_active" value="1" @checked((bool) old('is_active', $editing?->is_active ?? true))>
                    <span>{{ __('portal.fields.active') }}</span>
                </label>

                <div class="form-actions">
                    <button type="submit" class="btn btn--primary">{{ $editing ? __('portal.actions.update') : __('portal.actions.save') }}</button>
                    @if ($editing)
                        <a href="{{ route('admin.brands.index') }}" class="btn btn--ghost">{{ __('portal.actions.cancel_edit') }}</a>
                    @endif
                </div>
            </form>
        </aside>
    </div>
@endsection
