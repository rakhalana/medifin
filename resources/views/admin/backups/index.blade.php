@extends('layouts.portal')

@section('title', __('portal.titles.admin_backups'))

@section('content')
    <div class="page-head">
        <div class="page-head__text">
            <h1>{{ __('portal.titles.admin_backups') }}</h1>
            <p class="t-muted">{{ __('portal.hints.backup_note') }}</p>
        </div>
        <form method="POST" action="{{ route('admin.backups.json') }}">
            @csrf
            <button type="submit" class="btn btn--primary btn--sm">
                <x-ui.icon name="download" :size="15" />
                <span>{{ __('portal.actions.export_json') }}</span>
            </button>
        </form>
    </div>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th scope="col">{{ __('portal.fields.table_name') }}</th>
                    <th scope="col" class="t-right">{{ __('portal.fields.row_count') }}</th>
                    <th scope="col" class="t-right">{{ __('portal.fields.actions') }}</th>
                </tr>
            </thead>
            <tbody class="t-num">
                @foreach ($tableCounts as $table => $count)
                    @php
                        $tableLabelKey = 'portal.backup_tables.'.$table;
                        $tableLabel = \Illuminate\Support\Facades\Lang::has($tableLabelKey) ? __($tableLabelKey) : $table;
                    @endphp
                    <tr>
                        <td>
                            <strong>{{ $tableLabel }}</strong>
                            @if ($tableLabel !== $table)
                                <div class="t-caption t-code">{{ $table }}</div>
                            @endif
                        </td>
                        <td class="t-right">{{ number_format($count, 0, ',', '.') }}</td>
                        <td class="t-right">
                            <form method="POST" action="{{ route('admin.backups.csv', $table) }}" class="form-inline">
                                @csrf
                                <button type="submit" class="btn btn--secondary btn--sm">
                                    <x-ui.icon name="download" :size="14" />
                                    <span>CSV</span>
                                </button>
                            </form>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endsection
