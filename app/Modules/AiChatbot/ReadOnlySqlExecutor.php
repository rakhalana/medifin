<?php

namespace App\Modules\AiChatbot;

use Illuminate\Support\Facades\DB;

/**
 * Executes validated SELECT queries strictly inside a READ ONLY PostgreSQL transaction
 * on the dedicated `pgsql_ai_ro` connection (`medifin_ai_ro` role) with:
 * - `SET LOCAL statement_timeout` (default 3000ms)
 * - Transaction-scoped tenant context (`app.current_user_id` / `app.current_shop_id`)
 * - Forced outer `LIMIT` wrapper (default 25 rows)
 * - Defensive output column PII scrubbing
 */
class ReadOnlySqlExecutor
{
    /**
     * Column name patterns scrubbed defensively before returning rows or passing to an LLM.
     */
    private const PII_COLUMN_PATTERN = '/(password|remember_token|secret|api_key|email|phone|contact_no|address|paypal|card_number|cvv)/i';

    /**
     * Execute the validated SQL query and return sanitized associative rows.
     *
     * @return list<array<string, scalar|null>>
     */
    public function execute(string $validatedSql, RoleScope $scope): array
    {
        $timeoutMs = max(500, min(10000, (int) config('medifin.ai.sql_timeout_ms', 3000)));
        $maxRows = max(1, min(50, (int) config('medifin.ai.sql_max_rows', 25)));

        $conn = DB::connection('pgsql_ai_ro');

        /** @var list<object> $rawRows */
        $rawRows = $conn->transaction(function ($db) use ($validatedSql, $scope, $timeoutMs, $maxRows): array {
            $db->unprepared('SET TRANSACTION READ ONLY');
            $db->select("SELECT set_config('statement_timeout', ?, true)", ["{$timeoutMs}ms"]);

            $userContext = $scope->scope === RoleScope::BUYER && $scope->userId !== null
                ? (string) $scope->userId
                : '';
            $shopContext = $scope->scope === RoleScope::VENDOR && $scope->shopId !== null
                ? (string) $scope->shopId
                : '';

            $db->select("SELECT set_config('app.current_role', ?, true)", [$scope->scope]);
            $db->select("SELECT set_config('app.current_user_id', ?, true)", [$userContext]);
            $db->select("SELECT set_config('app.current_shop_id', ?, true)", [$shopContext]);

            return $db->select("SELECT * FROM ({$validatedSql}) AS _ai_result LIMIT {$maxRows}");
        });

        $sanitized = [];
        foreach ($rawRows as $row) {
            $cleanRow = [];
            foreach ((array) $row as $col => $val) {
                $colName = (string) $col;
                if (preg_match(self::PII_COLUMN_PATTERN, $colName) === 1) {
                    continue;
                }

                if (is_scalar($val) || $val === null) {
                    $cleanRow[$colName] = $val;
                } else {
                    $cleanRow[$colName] = json_encode($val, JSON_UNESCAPED_UNICODE);
                }
            }
            $sanitized[] = $cleanRow;
        }

        return $sanitized;
    }
}
