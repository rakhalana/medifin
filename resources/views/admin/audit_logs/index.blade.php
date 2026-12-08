@extends('layouts.portal')

@section('title', __('portal.titles.admin_audit_logs'))

@section('content')
    <div class="page-head">
        <h1>{{ __('portal.titles.admin_audit_logs') }}</h1>
    </div>

    <nav class="filter-pills" aria-label="{{ __('portal.titles.admin_audit_logs') }}">
        <a href="{{ route('admin.audit_logs.index', ['tab' => 'system']) }}" class="filter-pills__item {{ $tab === 'system' ? 'is-active' : '' }}" @if ($tab === 'system') aria-current="page" @endif>
            {{ __('portal.titles.system_logs') }} ({{ $systemLogs->total() }})
        </a>
        <a href="{{ route('admin.audit_logs.index', ['tab' => 'ai']) }}" class="filter-pills__item {{ $tab === 'ai' ? 'is-active' : '' }}" @if ($tab === 'ai') aria-current="page" @endif>
            {{ __('portal.titles.ai_logs') }} ({{ $aiLogs->total() }})
        </a>
    </nav>

    @if ($tab === 'ai')
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th scope="col">{{ __('portal.fields.timestamp') }}</th>
                        <th scope="col">{{ __('portal.fields.actor') }} / {{ __('portal.fields.scope') }}</th>
                        <th scope="col">{{ __('portal.fields.question_sql') }}</th>
                        <th scope="col">{{ __('portal.fields.status') }}</th>
                        <th scope="col" class="t-right">{{ __('portal.fields.rows_latency') }}</th>
                    </tr>
                </thead>
                <tbody class="t-num">
                    @forelse ($aiLogs as $log)
                        @php
                            $scopeKey = 'app.ai.scopes.'.$log->role_scope;
                            $statusKey = 'portal.ai_statuses.'.$log->status;
                        @endphp
                        <tr>
                            <td class="t-caption">{{ $log->created_at?->format('d/m/Y H:i:s') }}</td>
                            <td>
                                <strong>{{ $log->user?->username ?? __('app.ai.scopes.visitor') }}</strong>
                                <div class="t-caption mt-1">
                                    <span class="badge badge--neutral">{{ \Illuminate\Support\Facades\Lang::has($scopeKey) ? __($scopeKey) : $log->role_scope }}</span>
                                </div>
                            </td>
                            <td>
                                <div>{{ $log->question }}</div>
                                @if ($log->generated_sql)
                                    <div class="code-snippet mt-1">{{ $log->generated_sql }}</div>
                                @endif
                            </td>
                            <td>
                                <span class="badge {{ $log->status === 'ok' ? 'badge--success' : ($log->status === 'blocked' ? 'badge--danger' : 'badge--warning') }}">
                                    {{ \Illuminate\Support\Facades\Lang::has($statusKey) ? __($statusKey) : $log->status }}
                                </span>
                            </td>
                            <td class="t-right">{{ $log->row_count }} / {{ $log->duration_ms }}ms</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="cell-empty">{{ __('portal.hints.ai_logs_empty') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $aiLogs->links() }}
    @else
        <form method="GET" action="{{ route('admin.audit_logs.index') }}" class="filter-bar">
            <input type="hidden" name="tab" value="system">
            <div class="form-field filter-bar__field filter-bar__field--wide">
                <label for="al_action" class="form-field__label">{{ __('portal.fields.action') }}</label>
                <select id="al_action" name="action" class="form-field__select">
                    <option value="">{{ __('app.common.all') }}</option>
                    @foreach ($actions as $act)
                        <option value="{{ $act }}" @selected($activeAction === $act)>{{ $act }}</option>
                    @endforeach
                </select>
            </div>
            <button type="submit" class="btn btn--secondary">{{ __('portal.actions.filter') }}</button>
            @if ($activeAction !== '')
                <a href="{{ route('admin.audit_logs.index') }}" class="btn btn--ghost">{{ __('portal.actions.reset') }}</a>
            @endif
        </form>

        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th scope="col">{{ __('portal.fields.timestamp') }}</th>
                        <th scope="col">{{ __('portal.fields.actor') }}</th>
                        <th scope="col">{{ __('portal.fields.action') }}</th>
                        <th scope="col">{{ __('portal.fields.entity') }}</th>
                        <th scope="col">{{ __('portal.fields.detail') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($systemLogs as $log)
                        <tr>
                            <td class="t-caption t-num">{{ $log->created_at?->format('d/m/Y H:i:s') }}</td>
                            <td>
                                <strong>{{ $log->actor?->username ?? __('portal.fields.system_or_guest') }}</strong>
                                <div class="t-caption">{{ $log->ip_address }}</div>
                            </td>
                            <td><span class="badge badge--neutral t-code">{{ $log->action }}</span></td>
                            <td class="t-code t-caption">{{ $log->entity_type ? $log->entity_type.'#'.$log->entity_id : '-' }}</td>
                            <td>
                                @if ($log->new_values || $log->old_values)
                                    <div class="code-snippet">{{ json_encode(array_filter(['old' => $log->old_values, 'new' => $log->new_values]), JSON_UNESCAPED_UNICODE) }}</div>
                                @else
                                    <span class="t-caption">-</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="cell-empty">{{ __('portal.hints.no_data') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $systemLogs->links() }}
    @endif
@endsection
