@extends('layouts.portal')

@section('title', __('portal.titles.admin_regions'))

@section('content')
    <div class="page-head">
        <h1>{{ __('portal.titles.admin_regions') }}</h1>
    </div>

    <nav class="filter-pills" aria-label="{{ __('portal.titles.admin_regions') }}">
        <a href="{{ route('admin.regions.index', ['tab' => 'cities']) }}" class="filter-pills__item {{ $tab === 'cities' ? 'is-active' : '' }}" @if ($tab === 'cities') aria-current="page" @endif>
            {{ __('portal.fields.city') }} ({{ $cities->total() }})
        </a>
        <a href="{{ route('admin.regions.index', ['tab' => 'provinces']) }}" class="filter-pills__item {{ $tab === 'provinces' ? 'is-active' : '' }}" @if ($tab === 'provinces') aria-current="page" @endif>
            {{ __('portal.fields.province') }} ({{ $provinces->count() }})
        </a>
    </nav>

    @if ($tab === 'provinces')
        <div class="master-split">
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th scope="col">{{ __('portal.fields.code') }}</th>
                            <th scope="col">{{ __('portal.fields.province') }}</th>
                            <th scope="col" class="t-center">{{ __('portal.fields.cities_count') }}</th>
                            <th scope="col">{{ __('portal.fields.status') }}</th>
                            <th scope="col" class="t-right">{{ __('portal.fields.actions') }}</th>
                        </tr>
                    </thead>
                    <tbody class="t-num">
                        @forelse ($provinces as $prov)
                            <tr>
                                <td class="t-code">{{ $prov->code }}</td>
                                <td><strong>{{ $prov->name }}</strong></td>
                                <td class="t-center">{{ $prov->cities_count }}</td>
                                <td><span class="badge {{ $prov->is_active ? 'badge--success' : 'badge--neutral' }}">{{ $prov->is_active ? __('portal.fields.active') : __('portal.fields.inactive') }}</span></td>
                                <td class="t-right">
                                    <div class="row-actions">
                                        <a href="{{ route('admin.regions.index', ['tab' => 'provinces', 'edit_province' => $prov->id]) }}" class="btn btn--secondary btn--sm">{{ __('portal.actions.edit') }}</a>
                                        <form
                                            method="POST"
                                            action="{{ route('admin.regions.provinces.destroy', $prov) }}"
                                            x-data
                                            @submit.prevent="$dispatch('open-confirm', { form: $el, title: @js(__('app.confirm.delete_title')), message: @js(__('app.confirm.delete_item_message', ['name' => $prov->name])), confirmLabel: @js(__('portal.actions.delete')), variant: 'danger' })"
                                        >
                                            @csrf @method('DELETE')
                                            <button type="submit" class="btn btn--danger-ghost btn--icon" aria-label="{{ __('portal.actions.delete') }} {{ $prov->name }}"><x-ui.icon name="trash-2" :size="15" /></button>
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

            <aside class="card">
                <h2 class="mb-4">{{ $editProvince ? __('portal.actions.edit') : __('portal.actions.add_new') }} {{ __('portal.fields.province') }}</h2>
                <form method="POST" action="{{ $editProvince ? route('admin.regions.provinces.update', $editProvince) : route('admin.regions.provinces.store') }}" class="form-section">
                    @csrf
                    @if ($editProvince) @method('PATCH') @endif
                    <div class="form-field">
                        <label for="pr_code" class="form-field__label">{{ __('portal.fields.code') }} *</label>
                        <input id="pr_code" type="text" name="code" value="{{ old('code', $editProvince?->code) }}" required class="form-field__input t-code" placeholder="64" aria-invalid="{{ $errors->has('code') ? 'true' : 'false' }}" @if ($errors->has('code')) aria-describedby="pr_code_err" @endif>
                        @error('code')<span id="pr_code_err" class="form-field__error" role="alert">{{ $message }}</span>@enderror
                    </div>
                    <div class="form-field">
                        <label for="pr_name" class="form-field__label">{{ __('portal.fields.name') }} *</label>
                        <input id="pr_name" type="text" name="name" value="{{ old('name', $editProvince?->name) }}" required class="form-field__input" placeholder="Kalimantan Timur" aria-invalid="{{ $errors->has('name') ? 'true' : 'false' }}" @if ($errors->has('name')) aria-describedby="pr_name_err" @endif>
                        @error('name')<span id="pr_name_err" class="form-field__error" role="alert">{{ $message }}</span>@enderror
                    </div>
                    <label class="checkbox-inline">
                        <input type="checkbox" name="is_active" value="1" @checked((bool) old('is_active', $editProvince?->is_active ?? true))>
                        <span>{{ __('portal.fields.active') }}</span>
                    </label>
                    <div class="form-actions">
                        <button type="submit" class="btn btn--primary">{{ $editProvince ? __('portal.actions.update') : __('portal.actions.save') }}</button>
                        @if ($editProvince)
                            <a href="{{ route('admin.regions.index', ['tab' => 'provinces']) }}" class="btn btn--ghost">{{ __('portal.actions.cancel_edit') }}</a>
                        @endif
                    </div>
                </form>
            </aside>
        </div>
    @else
        <div class="master-split">
            <div>
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th scope="col">{{ __('portal.fields.city') }}</th>
                                <th scope="col">{{ __('portal.fields.province') }}</th>
                                <th scope="col">{{ __('portal.fields.type') }}</th>
                                <th scope="col" class="t-center">{{ __('portal.fields.shops_count') }}</th>
                                <th scope="col">{{ __('portal.fields.status') }}</th>
                                <th scope="col" class="t-right">{{ __('portal.fields.actions') }}</th>
                            </tr>
                        </thead>
                        <tbody class="t-num">
                            @forelse ($cities as $c)
                                <tr>
                                    <td><strong>{{ $c->name }}</strong></td>
                                    <td>{{ $c->province->name }}</td>
                                    <td><span class="badge badge--neutral">{{ __('portal.fields.'.$c->type) }}</span></td>
                                    <td class="t-center">{{ $c->shops_count }}</td>
                                    <td><span class="badge {{ $c->is_active ? 'badge--success' : 'badge--neutral' }}">{{ $c->is_active ? __('portal.fields.active') : __('portal.fields.inactive') }}</span></td>
                                    <td class="t-right">
                                        <div class="row-actions">
                                            <a href="{{ route('admin.regions.index', ['tab' => 'cities', 'edit_city' => $c->id]) }}" class="btn btn--secondary btn--sm">{{ __('portal.actions.edit') }}</a>
                                            <form
                                                method="POST"
                                                action="{{ route('admin.regions.cities.destroy', $c) }}"
                                                x-data
                                                @submit.prevent="$dispatch('open-confirm', { form: $el, title: @js(__('app.confirm.delete_title')), message: @js(__('app.confirm.delete_item_message', ['name' => $c->name])), confirmLabel: @js(__('portal.actions.delete')), variant: 'danger' })"
                                            >
                                                @csrf @method('DELETE')
                                                <button type="submit" class="btn btn--danger-ghost btn--icon" aria-label="{{ __('portal.actions.delete') }} {{ $c->name }}"><x-ui.icon name="trash-2" :size="15" /></button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="cell-empty">{{ __('portal.hints.no_data') }}</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                {{ $cities->links() }}
            </div>

            <aside class="card">
                <h2 class="mb-4">{{ $editCity ? __('portal.actions.edit') : __('portal.actions.add_new') }} {{ __('portal.fields.city') }}</h2>
                <form method="POST" action="{{ $editCity ? route('admin.regions.cities.update', $editCity) : route('admin.regions.cities.store') }}" class="form-section">
                    @csrf
                    @if ($editCity) @method('PATCH') @endif
                    <div class="form-field">
                        <label for="ct_prov" class="form-field__label">{{ __('portal.fields.province') }} *</label>
                        <select id="ct_prov" name="province_id" required class="form-field__select">
                            @foreach ($provinces as $prov)
                                <option value="{{ $prov->id }}" @selected((int) old('province_id', $editCity?->province_id) === $prov->id)>{{ $prov->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-field">
                        <label for="ct_name" class="form-field__label">{{ __('portal.fields.name') }} *</label>
                        <input id="ct_name" type="text" name="name" value="{{ old('name', $editCity?->name) }}" required class="form-field__input" placeholder="Balikpapan" aria-invalid="{{ $errors->has('name') ? 'true' : 'false' }}" @if ($errors->has('name')) aria-describedby="ct_name_err" @endif>
                        @error('name')<span id="ct_name_err" class="form-field__error" role="alert">{{ $message }}</span>@enderror
                    </div>
                    <div class="form-field">
                        <label for="ct_type" class="form-field__label">{{ __('portal.fields.type') }} *</label>
                        <select id="ct_type" name="type" required class="form-field__select">
                            <option value="kota" @selected(old('type', $editCity?->type) === 'kota')>{{ __('portal.fields.kota') }}</option>
                            <option value="kabupaten" @selected(old('type', $editCity?->type) === 'kabupaten')>{{ __('portal.fields.kabupaten') }}</option>
                        </select>
                    </div>
                    <label class="checkbox-inline">
                        <input type="checkbox" name="is_active" value="1" @checked((bool) old('is_active', $editCity?->is_active ?? true))>
                        <span>{{ __('portal.fields.active') }}</span>
                    </label>
                    <div class="form-actions">
                        <button type="submit" class="btn btn--primary">{{ $editCity ? __('portal.actions.update') : __('portal.actions.save') }}</button>
                        @if ($editCity)
                            <a href="{{ route('admin.regions.index', ['tab' => 'cities']) }}" class="btn btn--ghost">{{ __('portal.actions.cancel_edit') }}</a>
                        @endif
                    </div>
                </form>
            </aside>
        </div>
    @endif
@endsection
