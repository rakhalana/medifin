<?php

namespace App\Modules\Backup;

use App\Support\Csv;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Pure-PHP portable database backup exporter (JSON snapshot & CSV per table).
 *
 * Works identically on Render free tier, Neon Serverless PostgreSQL, and local Docker
 * without relying on host `pg_dump` binary versions. Sensitive auth secrets
 * (`password`, `remember_token`) are strictly excluded from exports.
 */
class DataExportBackupService
{
    /**
     * Allowlisted tables and optional excluded sensitive columns.
     *
     * @var array<string, list<string>>
     */
    public const EXPORTABLE_TABLES = [
        'provinces' => [],
        'cities' => [],
        'categories' => [],
        'brands' => [],
        'units' => [],
        'payment_methods' => [],
        'store_settings' => [],
        'users' => ['password', 'remember_token'],
        'shops' => [],
        'products' => [],
        'checkout_groups' => [],
        'orders' => [],
        'order_items' => [],
        'payments' => [],
        'order_reports' => [],
        'feedback_entries' => [],
        'audit_logs' => [],
        'ai_chat_logs' => [],
    ];

    /**
     * Return row counts for every exportable table.
     *
     * @return array<string, int>
     */
    public function tableCounts(): array
    {
        $counts = [];
        foreach (array_keys(self::EXPORTABLE_TABLES) as $table) {
            $counts[$table] = (int) DB::table($table)->count();
        }

        return $counts;
    }

    /**
     * Generate a full JSON snapshot of all allowlisted tables with secret columns stripped.
     */
    public function buildJsonSnapshot(): string
    {
        $tables = [];

        foreach (self::EXPORTABLE_TABLES as $table => $excludedColumns) {
            $rows = DB::table($table)->get()->map(function (object $row) use ($excludedColumns): array {
                $arr = (array) $row;
                foreach ($excludedColumns as $col) {
                    unset($arr[$col]);
                }

                return $arr;
            })->all();

            $tables[$table] = $rows;
        }

        return (string) json_encode([
            'app' => config('medifin.brand', 'medif.in'),
            'exported_at' => now()->toIso8601String(),
            'driver' => DB::getDriverName(),
            'redacted_columns' => ['users.password', 'users.remember_token'],
            'tables' => $tables,
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    }

    /**
     * Generate a CSV export for a single allowlisted table.
     */
    public function buildTableCsv(string $table): string
    {
        if (! array_key_exists($table, self::EXPORTABLE_TABLES)) {
            throw new InvalidArgumentException("Table '{$table}' is not allowed for backup export.");
        }

        $excluded = self::EXPORTABLE_TABLES[$table];
        $rows = DB::table($table)->get();

        $stream = fopen('php://temp', 'r+');
        if ($stream === false) {
            return '';
        }

        if ($rows->isNotEmpty()) {
            $first = (array) $rows->first();
            foreach ($excluded as $col) {
                unset($first[$col]);
            }
            $headers = array_keys($first);
            fputcsv($stream, $headers);

            foreach ($rows as $row) {
                $arr = (array) $row;
                $line = [];
                foreach ($headers as $h) {
                    $line[] = Csv::sanitizeCell($arr[$h] ?? null);
                }
                fputcsv($stream, $line);
            }
        }

        rewind($stream);
        $csv = (string) stream_get_contents($stream);
        fclose($stream);

        return $csv;
    }
}
