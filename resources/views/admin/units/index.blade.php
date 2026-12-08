@extends('layouts.portal')

@section('title', __('portal.titles.admin_units'))

@section('content')
    <div class="page-head">
        <h1>{{ __('portal.titles.admin_units') }}</h1>
    </div>

    <div class="master-split">
        <div>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th scope="col">{{ __('portal.fields.name') }}</th>
                            <th scope="col">{{ __('portal.fields.symbol') }}</th>
                            <th scope="col" class="t-center">{{ __('portal.fields.products_count') }}</th>
                            <th scope="col">{{ __('portal.fields.status') }}</th>
                            <th scope="col" class="t-right">{{ __('portal.fields.actions') }}</th>
                        </tr>
                    </thead>
                    <tbody class="t-num">
                        @forelse ($units as $unit)
                            <tr>
                                <td><strong>{{ $unit->name }}</strong></td>
                                <td class="t-code">{{ $unit->symbol }}</td>
                                <td class="t-center">{{ $unit->products_count }}</td>
                                <td><span class="badge {{ $unit->is_active ? 'badge--success' : 'badge--neutral' }}">{{ $unit->is_active ? __('portal.fields.active') : __('portal.fields.inactive') }}</span></td>
                                <td class="t-right">
                                    <div class="row-actions">
                                        <a href="{{ route('admin.units.index', ['edit' => $unit->id]) }}" class="btn btn--secondary btn--sm">{{ __('portal.actions.edit') }}</a>
                                        <form
                                            method="POST"
                                            action="{{ route('admin.units.destroy', $unit) }}"
                                            x-data
                                            @submit.prevent="$dispatch('open-confirm', { form: $el, title: @js(__('app.confirm.delete_title')), message: @js(__('app.confirm.delete_item_message', ['name' => $unit->name])), confirmLabel: @js(__('portal.actions.delete')), variant: 'danger' })"
                                        >
                                            @csrf @method('DELETE')
                                            <button type="submit" class="btn btn--danger-ghost btn--icon" aria-label="{{ __('portal.actions.delete') }} {{ $unit->name }}"><x-ui.icon name="trash-2" :size="15" /></button>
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
            {{ $units->links() }}
        </div>

        <aside class="card">
            <h2 class="mb-4">{{ $editing ? __('portal.actions.edit') : __('portal.actions.add_new') }}</h2>
            <form method="POST" action="{{ $editing ? route('admin.units.update', $editing) : route('admin.units.store') }}" class="form-section">
                @csrf
                @if ($editing) @method('PATCH') @endif

                <div class="form-field">
                    <label for="un_name" class="form-field__label">{{ __('portal.fields.name') }} *</label>
                    <input id="un_name" type="text" name="name" value="{{ old('name', $editing?->name) }}" required class="form-field__input" placeholder="Unit / Box / Strip / Botol" aria-invalid="{{ $errors->has('name') ? 'true' : 'false' }}" @if ($errors->has('name')) aria-describedby="un_name_err" @endif>
                    @error('name')<span id="un_name_err" class="form-field__error" role="alert">{{ $message }}</span>@enderror
                </div>

                <div class="form-field">
                    <label for="un_symbol" class="form-field__label">{{ __('portal.fields.symbol') }} *</label>
                    <input id="un_symbol" type="text" name="symbol" value="{{ old('symbol', $editing?->symbol) }}" required class="form-field__input t-code" placeholder="unit / box / strip / btl" aria-invalid="{{ $errors->has('symbol') ? 'true' : 'false' }}" @if ($errors->has('symbol')) aria-describedby="un_symbol_err" @endif>
                    @error('symbol')<span id="un_symbol_err" class="form-field__error" role="alert">{{ $message }}</span>@enderror
                </div>

                <label class="checkbox-inline">
                    <input type="checkbox" name="is_active" value="1" @checked((bool) old('is_active', $editing?->is_active ?? true))>
                    <span>{{ __('portal.fields.active') }}</span>
                </label>

                <div class="form-actions">
                    <button type="submit" class="btn btn--primary">{{ $editing ? __('portal.actions.update') : __('portal.actions.save') }}</button>
                    @if ($editing)
                        <a href="{{ route('admin.units.index') }}" class="btn btn--ghost">{{ __('portal.actions.cancel_edit') }}</a>
                    @endif
                </div>
            </form>
        </aside>
    </div>
@endsection
