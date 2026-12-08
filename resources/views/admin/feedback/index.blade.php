@extends('layouts.portal')

@section('title', __('portal.titles.admin_feedback'))

@section('content')
    <div class="page-head">
        <h1>{{ __('portal.titles.admin_feedback') }}</h1>
    </div>

    <nav class="filter-pills" aria-label="{{ __('app.guestbook.type_filters') }}">
        <a href="{{ route('admin.feedback.index') }}" class="filter-pills__item {{ $activeType === '' ? 'is-active' : '' }}" @if ($activeType === '') aria-current="page" @endif>{{ __('app.common.all') }}</a>
        <a href="{{ route('admin.feedback.index', ['type' => 'guestbook']) }}" class="filter-pills__item {{ $activeType === 'guestbook' ? 'is-active' : '' }}" @if ($activeType === 'guestbook') aria-current="page" @endif>{{ __('app.guestbook.type_guestbook') }}</a>
        <a href="{{ route('admin.feedback.index', ['type' => 'feedback']) }}" class="filter-pills__item {{ $activeType === 'feedback' ? 'is-active' : '' }}" @if ($activeType === 'feedback') aria-current="page" @endif>{{ __('app.guestbook.type_feedback') }}</a>
    </nav>

    <form method="GET" action="{{ route('admin.feedback.index') }}" class="filter-bar">
        @if ($activeType !== '')<input type="hidden" name="type" value="{{ $activeType }}">@endif
        <div class="form-field filter-bar__grow">
            <label for="af_q" class="form-field__label">{{ __('app.nav.search_button') }}</label>
            <input id="af_q" type="search" name="q" value="{{ $search }}" class="form-field__input" placeholder="{{ __('portal.placeholders.search_feedback') }}">
        </div>
        <button type="submit" class="btn btn--secondary">{{ __('portal.actions.filter') }}</button>
        @if ($search !== '')
            <a href="{{ route('admin.feedback.index', $activeType !== '' ? ['type' => $activeType] : []) }}" class="btn btn--ghost">{{ __('portal.actions.reset') }}</a>
        @endif
    </form>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th scope="col">{{ __('portal.fields.type') }}</th>
                    <th scope="col">{{ __('portal.fields.name') }}</th>
                    <th scope="col">{{ __('app.guestbook.message') }}</th>
                    <th scope="col">{{ __('portal.fields.timestamp') }}</th>
                    <th scope="col" class="t-right">{{ __('portal.fields.actions') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($entries as $entry)
                    <tr>
                        <td>
                            <span class="badge {{ $entry->type === 'feedback' ? 'badge--brand' : 'badge--neutral' }}">
                                {{ $entry->type === 'feedback' ? __('app.guestbook.type_feedback') : __('app.guestbook.type_guestbook') }}
                            </span>
                            @if ($entry->rating)
                                <div class="t-caption t-num mt-1">Rating: {{ $entry->rating }}/5</div>
                            @endif
                        </td>
                        <td>
                            <strong>{{ $entry->author_name }}</strong>
                            @if ($entry->author_email)
                                <div class="t-caption">{{ $entry->author_email }}</div>
                            @endif
                        </td>
                        <td class="col-message">{{ $entry->message }}</td>
                        <td class="t-caption t-num">{{ $entry->created_at->format('d M Y, H:i') }}</td>
                        <td class="t-right">
                            <form
                                method="POST"
                                action="{{ route('admin.feedback.destroy', $entry) }}"
                                class="form-inline"
                                x-data
                                @submit.prevent="$dispatch('open-confirm', { form: $el, title: @js(__('app.confirm.delete_title')), message: @js(__('app.confirm.delete_item_message', ['name' => $entry->author_name])), confirmLabel: @js(__('portal.actions.delete')), variant: 'danger' })"
                            >
                                @csrf @method('DELETE')
                                <button type="submit" class="btn btn--danger-ghost btn--sm" aria-label="{{ __('portal.actions.delete') }} {{ $entry->author_name }}">
                                    <x-ui.icon name="trash-2" :size="14" />
                                    <span>{{ __('portal.actions.delete') }}</span>
                                </button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="cell-empty">{{ __('portal.hints.no_data') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{ $entries->links() }}
@endsection
