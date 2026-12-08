@extends('layouts.portal')

@section('title', __('portal.titles.admin_vendors'))

@section('content')
    @php $statuses = ['', 'pending', 'approved', 'rejected', 'suspended']; @endphp

    <div class="page-head">
        <h1>{{ __('portal.titles.admin_vendors') }}</h1>
    </div>

    <nav class="filter-pills" aria-label="{{ __('portal.fields.status') }}">
        @foreach ($statuses as $st)
            <a
                href="{{ route('admin.vendors.index', array_filter(['status' => $st, 'q' => $search])) }}"
                class="filter-pills__item {{ $activeStatus === $st ? 'is-active' : '' }}"
                @if ($activeStatus === $st) aria-current="true" @endif
            >
                {{ $st === '' ? __('app.common.all') : __('app.status.'.$st) }}
            </a>
        @endforeach
    </nav>

    <form method="GET" action="{{ route('admin.vendors.index') }}" class="filter-bar">
        @if ($activeStatus !== '')<input type="hidden" name="status" value="{{ $activeStatus }}">@endif
        <div class="form-field filter-bar__grow">
            <label for="av_q" class="form-field__label">{{ __('app.nav.search_button') }}</label>
            <input id="av_q" type="search" name="q" value="{{ $search }}" class="form-field__input" placeholder="{{ __('portal.placeholders.search_vendors') }}">
        </div>
        <button type="submit" class="btn btn--secondary">{{ __('portal.actions.filter') }}</button>
    </form>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th scope="col">{{ __('portal.fields.shop') }}</th>
                    <th scope="col">{{ __('portal.fields.owner') }}</th>
                    <th scope="col">{{ __('app.auth.city') }}</th>
                    <th scope="col" class="t-center">{{ __('portal.fields.products_count') }} / {{ __('portal.fields.orders_count') }}</th>
                    <th scope="col">{{ __('portal.fields.status') }}</th>
                    <th scope="col" class="t-right">{{ __('portal.fields.actions') }}</th>
                </tr>
            </thead>
            <tbody class="t-num">
                @forelse ($shops as $shop)
                    <tr>
                        <td>
                            <strong>{{ $shop->name }}</strong>
                            <div class="t-caption t-code">{{ $shop->slug }}</div>
                        </td>
                        <td>
                            <div>{{ $shop->owner->name }}</div>
                            <div class="t-caption">{{ $shop->owner->email }}</div>
                        </td>
                        <td>{{ $shop->city->name }}</td>
                        <td class="t-center">{{ $shop->products_count }} / {{ $shop->orders_count }}</td>
                        <td><x-ui.order-badge :status="$shop->status" /></td>
                        <td class="t-right">
                            <div class="row-actions">
                                @if ($shop->status === 'pending')
                                    <form method="POST" action="{{ route('admin.vendors.approve', $shop) }}">
                                        @csrf @method('PATCH')
                                        <button type="submit" class="btn btn--primary btn--sm">{{ __('portal.actions.approve') }}</button>
                                    </form>
                                @endif
                                <a href="{{ route('admin.vendors.show', $shop) }}" class="btn btn--secondary btn--sm">{{ __('portal.actions.detail') }}</a>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="cell-empty">{{ __('portal.hints.no_data') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{ $shops->links() }}
@endsection
