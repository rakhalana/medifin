<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AiChatLog;
use App\Models\AuditLog;
use App\Modules\Audit\AuditLogger;
use App\Modules\Backup\DataExportBackupService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

/**
 * Admin Master Module 12: Security Audit Logs, AI Chatbot Logs, and Portable Database Backup Export.
 */
class AuditAndBackupController extends Controller
{
    public function __construct(
        private readonly DataExportBackupService $backupService,
        private readonly AuditLogger $audit,
    ) {}

    /**
     * Display paginated security audit logs and AI chatbot logs.
     */
    public function auditLogs(Request $request): View
    {
        $tab = $request->query('tab') === 'ai' ? 'ai' : 'system';
        $action = trim((string) $request->query('action', ''));

        $systemLogs = AuditLog::query()
            ->with('actor:id,username,role')
            ->when($action !== '', fn ($q) => $q->where('action', $action))
            ->orderByDesc('created_at')
            ->paginate(20, ['*'], 'sys_page')
            ->withQueryString();

        $aiLogs = AiChatLog::query()
            ->with('user:id,username,role')
            ->orderByDesc('created_at')
            ->paginate(20, ['*'], 'ai_page')
            ->withQueryString();

        $actions = AuditLog::query()
            ->select('action')
            ->distinct()
            ->orderBy('action')
            ->pluck('action');

        return view('admin.audit_logs.index', [
            'tab' => $tab,
            'systemLogs' => $systemLogs,
            'aiLogs' => $aiLogs,
            'actions' => $actions,
            'activeAction' => $action,
        ]);
    }

    /**
     * Display portable database backup export table counts and actions.
     */
    public function backups(): View
    {
        return view('admin.backups.index', [
            'tableCounts' => $this->backupService->tableCounts(),
        ]);
    }

    /**
     * Stream a full JSON backup snapshot with sensitive columns redacted.
     */
    public function exportJson(Request $request): Response
    {
        $json = $this->backupService->buildJsonSnapshot();
        $filename = 'medifin-backup-'.now()->format('Ymd-His').'.json';

        $this->audit->record(
            action: 'admin_backup_exported',
            actorUserId: $request->user()->id,
            entityType: 'backup',
            entityId: 'json',
            newValues: ['filename' => $filename, 'bytes' => strlen($json)],
            request: $request,
        );

        return response($json, 200, [
            'Content-Type' => 'application/json; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /**
     * Stream a formula-sanitized CSV export for an allowlisted database table.
     */
    public function exportTableCsv(Request $request, string $table): Response
    {
        if (! array_key_exists($table, DataExportBackupService::EXPORTABLE_TABLES)) {
            abort(404);
        }

        $csv = $this->backupService->buildTableCsv($table);
        $filename = "medifin-{$table}-".now()->format('Ymd-His').'.csv';

        $this->audit->record(
            action: 'admin_backup_exported',
            actorUserId: $request->user()->id,
            entityType: 'backup',
            entityId: $table,
            newValues: ['filename' => $filename, 'format' => 'csv'],
            request: $request,
        );

        return response($csv, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
