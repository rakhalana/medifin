@extends('layouts.portal')

@section('title', __('portal.titles.admin_users'))

@section('content')
    <div class="page-head">
        <div class="page-head__text">
            <h1>{{ __('portal.titles.admin_users') }}</h1>
        </div>
        <a href="{{ route('admin.users.create') }}" class="btn btn--primary btn--sm">
            <x-ui.icon name="plus" :size="16" />
            <span>{{ __('portal.actions.add_user') }}</span>
        </a>
    </div>

    <form method="GET" action="{{ route('admin.users.index') }}" class="filter-bar">
        <div class="form-field filter-bar__grow">
            <label for="au_q" class="form-field__label">{{ __('app.nav.search_button') }}</label>
            <input id="au_q" type="search" name="q" value="{{ $filters['q'] }}" class="form-field__input" placeholder="{{ __('portal.placeholders.search_users') }}">
        </div>
        <div class="form-field filter-bar__field">
            <label for="au_role" class="form-field__label">{{ __('app.account.role') }}</label>
            <select id="au_role" name="role" class="form-field__select">
                <option value="">{{ __('app.common.all') }}</option>
                @foreach (['admin', 'vendor', 'buyer'] as $r)
                    <option value="{{ $r }}" @selected($filters['role'] === $r)>{{ __('app.roles.'.$r) }}</option>
                @endforeach
            </select>
        </div>
        <button type="submit" class="btn btn--secondary">{{ __('portal.actions.filter') }}</button>
        @if ($filters['q'] !== '' || $filters['role'] !== '')
            <a href="{{ route('admin.users.index') }}" class="btn btn--ghost">{{ __('portal.actions.reset') }}</a>
        @endif
    </form>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th scope="col">{{ __('portal.fields.code') }} / {{ __('portal.fields.name') }}</th>
                    <th scope="col">{{ __('app.account.role') }}</th>
                    <th scope="col">{{ __('app.auth.city') }}</th>
                    <th scope="col" class="t-center">{{ __('portal.fields.orders_count') }}</th>
                    <th scope="col">{{ __('portal.fields.status') }}</th>
                    <th scope="col" class="t-right">{{ __('portal.fields.actions') }}</th>
                </tr>
            </thead>
            <tbody class="t-num">
                @forelse ($users as $u)
                    <tr>
                        <td>
                            <strong>{{ $u->name }}</strong>
                            <div class="t-caption">
                                <span class="t-code">{{ $u->user_code }}</span> &middot; {{ $u->username }} &middot; {{ $u->email }}
                            </div>
                        </td>
                        <td>
                            <span class="badge {{ $u->isAdmin() ? 'badge--brand' : ($u->isVendor() ? 'badge--info' : 'badge--neutral') }}">
                                {{ __('app.roles.'.$u->role) }}
                            </span>
                            @if ($u->shop)
                                <div class="t-caption mt-1">{{ $u->shop->name }} ({{ __('app.status.'.$u->shop->status) }})</div>
                            @endif
                        </td>
                        <td>{{ $u->city?->name ?? '-' }}</td>
                        <td class="t-center">{{ $u->orders_count }}</td>
                        <td>
                            <span class="badge {{ $u->is_active ? 'badge--success' : 'badge--danger' }}">
                                {{ $u->is_active ? __('portal.fields.active') : __('portal.fields.inactive') }}
                            </span>
                        </td>
                        <td class="t-right">
                            <div class="row-actions">
                                <a href="{{ route('admin.users.edit', $u) }}" class="btn btn--secondary btn--sm">{{ __('portal.actions.edit') }}</a>
                                @if ($u->id !== auth()->id())
                                    <form method="POST" action="{{ route('admin.users.toggle', $u) }}">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="btn btn--ghost btn--sm">
                                            {{ $u->is_active ? __('portal.actions.deactivate') : __('portal.actions.activate') }}
                                        </button>
                                    </form>
                                    <form
                                        method="POST"
                                        action="{{ route('admin.users.destroy', $u) }}"
                                        x-data
                                        @submit.prevent="$dispatch('open-confirm', { form: $el, title: @js(__('app.confirm.delete_title')), message: @js(__('app.confirm.delete_item_message', ['name' => $u->name])), confirmLabel: @js(__('portal.actions.delete')), variant: 'danger' })"
                                    >
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn--danger-ghost btn--icon" aria-label="{{ __('portal.actions.delete') }} {{ $u->name }}">
                                            <x-ui.icon name="trash-2" :size="15" />
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="cell-empty">{{ __('portal.hints.no_data') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{ $users->links() }}
@endsection
