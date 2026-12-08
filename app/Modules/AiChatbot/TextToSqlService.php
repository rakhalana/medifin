<?php

namespace App\Modules\AiChatbot;

use App\Exceptions\DomainException;
use App\Models\AiChatLog;
use App\Models\User;
use App\Modules\AiChatbot\Contracts\LlmProviderInterface;
use App\Modules\AiChatbot\Providers\GeminiLlmAdapter;
use App\Modules\AiChatbot\Providers\GroqLlmAdapter;
use App\Modules\AiChatbot\Providers\LocalFallbackLlmAdapter;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

/**
 * End-to-end orchestrator for the medif.in AI Text-to-SQL Chatbot.
 *
 * Pipeline:
 * 1. Resolve authoritative RoleScope (visitor / buyer / vendor / admin).
 * 2. Build compact zero-PII view schema prompt.
 * 3. Call primary LLM provider (Groq) -> automatic fallback (Gemini) -> local demo mode if unconfigured.
 * 4. Validate SQL strictly via SqlSafetyValidator.
 * 5. Execute on `pgsql_ai_ro` READ ONLY connection with `SET LOCAL` tenant isolation & timeout.
 * 6. Format concise text response + compact preview table and write `ai_chat_logs`.
 */
class TextToSqlService
{
    public function __construct(
        private readonly RoleScopeResolver $scopeResolver,
        private readonly SchemaPromptBuilder $promptBuilder,
        private readonly SqlSafetyValidator $validator,
        private readonly ReadOnlySqlExecutor $executor,
        private readonly GroqLlmAdapter $groq,
        private readonly GeminiLlmAdapter $gemini,
        private readonly LocalFallbackLlmAdapter $localFallback,
    ) {}

    /**
     * Execute a user question and return a structured safe reply payload.
     *
     * @return array{
     *   reply: string,
     *   columns: list<string>,
     *   rows: list<list<string>>,
     *   row_count: int,
     *   scope: string,
     *   scope_label: string,
     *   provider: string,
     *   status: string
     * }
     */
    public function ask(string $question, ?User $user, string $locale, ?string $ipAddress = null): array
    {
        $startedAt = microtime(true);
        $cleanQuestion = trim(preg_replace('/\s+/', ' ', $question) ?? $question);
        $lang = $locale === 'en' ? 'en' : 'id';
        $scope = $this->scopeResolver->resolve($user);
        $scopeLabel = __('app.ai.scopes.'.$scope->scope);
        $systemPrompt = $this->promptBuilder->buildSqlSystemPrompt($scope, $lang);

        $providers = $this->resolveProviderChain();
        $sqlResult = null;
        $activeProvider = null;
        $lastQuotaError = false;

        foreach ($providers as $provider) {
            try {
                $sqlResult = $provider->generateSql($cleanQuestion, $systemPrompt, $scope, $lang);
                $activeProvider = $provider;
                break;
            } catch (DomainException $e) {
                $lastQuotaError = $lastQuotaError || $e->errorCode === 'LLM_QUOTA_EXCEEDED';
                Log::warning('AI LLM provider failed, checking fallback', [
                    'provider' => $provider->name(),
                    'code' => $e->errorCode,
                ]);
            } catch (Throwable $e) {
                Log::warning('AI LLM transport exception, checking fallback', [
                    'provider' => $provider->name(),
                    'error' => Str::limit($e->getMessage(), 180),
                ]);
            }
        }

        if ($sqlResult === null || $activeProvider === null) {
            $this->log($user, $scope, $cleanQuestion, null, null, null, 'llm_error', 0, $startedAt, $ipAddress);

            return [
                'reply' => $lastQuotaError ? __('app.ai.quota_exceeded') : __('app.ai.provider_unavailable'),
                'columns' => [],
                'rows' => [],
                'row_count' => 0,
                'scope' => $scope->scope,
                'scope_label' => $scopeLabel,
                'provider' => 'none',
                'status' => 'llm_error',
            ];
        }

        if ($sqlResult->sql === null) {
            $this->log($user, $scope, $cleanQuestion, $sqlResult->provider, $sqlResult->model, null, 'out_of_scope', 0, $startedAt, $ipAddress);

            return [
                'reply' => $sqlResult->cannotAnswerReason ?: __('app.ai.out_of_scope'),
                'columns' => [],
                'rows' => [],
                'row_count' => 0,
                'scope' => $scope->scope,
                'scope_label' => $scopeLabel,
                'provider' => $sqlResult->provider,
                'status' => 'out_of_scope',
            ];
        }

        // Layer 2: Static SQL safety verification against role view allowlist
        try {
            $validatedSql = $this->validator->validate($sqlResult->sql, $scope);
        } catch (DomainException) {
            $this->log($user, $scope, $cleanQuestion, $sqlResult->provider, $sqlResult->model, $sqlResult->sql, 'blocked', 0, $startedAt, $ipAddress);

            return [
                'reply' => __('app.ai.blocked'),
                'columns' => [],
                'rows' => [],
                'row_count' => 0,
                'scope' => $scope->scope,
                'scope_label' => $scopeLabel,
                'provider' => $sqlResult->provider,
                'status' => 'blocked',
            ];
        }

        // Layers 3-6: Read-only PostgreSQL transaction + timeout + tenant SET LOCAL + LIMIT + PII scrub
        try {
            $rows = $this->executor->execute($validatedSql, $scope);
        } catch (QueryException $e) {
            $isTimeout = str_contains(strtolower($e->getMessage()), 'statement timeout')
                || str_contains(strtolower($e->getMessage()), 'canceling statement');
            $status = $isTimeout ? 'timeout' : 'blocked';

            $this->log($user, $scope, $cleanQuestion, $sqlResult->provider, $sqlResult->model, $validatedSql, $status, 0, $startedAt, $ipAddress);

            return [
                'reply' => $isTimeout ? __('app.ai.timeout') : __('app.ai.query_failed'),
                'columns' => [],
                'rows' => [],
                'row_count' => 0,
                'scope' => $scope->scope,
                'scope_label' => $scopeLabel,
                'provider' => $sqlResult->provider,
                'status' => $status,
            ];
        }

        // Step 2: Natural semi-formal full-sentence summarization (falls back cleanly if step 2 fails)
        $answerPrompt = $this->promptBuilder->buildAnswerSystemPrompt($lang);
        try {
            $reply = $activeProvider->summarizeAnswer($cleanQuestion, $rows, $answerPrompt, $lang);
        } catch (Throwable) {
            $reply = $this->localFallback->summarizeAnswer($cleanQuestion, $rows, $answerPrompt, $lang);
        }

        $reply = $this->sanitizePlainReply($reply);

        if ($reply === '') {
            $reply = $this->localFallback->summarizeAnswer($cleanQuestion, $rows, $answerPrompt, $lang);
        }

        $table = $this->formatCompactTable($rows);

        $this->log($user, $scope, $cleanQuestion, $sqlResult->provider, $sqlResult->model, $validatedSql, 'ok', count($rows), $startedAt, $ipAddress);

        return [
            'reply' => $reply,
            'columns' => $table['columns'],
            'rows' => $table['rows'],
            'row_count' => count($rows),
            'scope' => $scope->scope,
            'scope_label' => $scopeLabel,
            'provider' => $sqlResult->provider,
            'status' => 'ok',
        ];
    }

    /**
     * Build ordered list of configured LLM providers (primary -> fallback, or demo offline fallback).
     *
     * @return list<LlmProviderInterface>
     */
    private function resolveProviderChain(): array
    {
        $registry = [
            'groq' => $this->groq,
            'gemini' => $this->gemini,
        ];

        $primaryName = strtolower((string) config('medifin.ai.provider', 'groq'));
        $fallbackName = strtolower((string) config('medifin.ai.fallback_provider', 'gemini'));

        $chain = [];
        if (isset($registry[$primaryName]) && $registry[$primaryName]->isConfigured()) {
            $chain[] = $registry[$primaryName];
        }
        if ($fallbackName !== '' && $fallbackName !== $primaryName && isset($registry[$fallbackName]) && $registry[$fallbackName]->isConfigured()) {
            $chain[] = $registry[$fallbackName];
        }

        if ($chain === []) {
            $chain[] = $this->localFallback;
        }

        return $chain;
    }

    /**
     * Format up to 10 preview rows and 6 columns for compact text-only table display.
     *
     * @param  list<array<string, scalar|null>>  $rows
     * @return array{columns: list<string>, rows: list<list<string>>}
     */
    private function formatCompactTable(array $rows): array
    {
        if ($rows === []) {
            return ['columns' => [], 'rows' => []];
        }

        $rawCols = array_slice(array_keys($rows[0]), 0, 6);
        $columns = array_map(
            fn (string $col): string => ucwords(str_replace(['_idr', '_'], [' (Rp)', ' '], $col)),
            $rawCols
        );

        $formattedRows = [];
        foreach (array_slice($rows, 0, 10) as $row) {
            $line = [];
            foreach ($rawCols as $col) {
                $val = $row[$col] ?? null;
                if ($val === null || $val === '') {
                    $line[] = '-';
                } elseif (is_bool($val)) {
                    $line[] = $val ? __('app.ai.bool_yes') : __('app.ai.bool_no');
                } elseif (str_ends_with($col, '_idr') && is_numeric($val)) {
                    $line[] = number_format((int) $val, 0, ',', '.');
                } else {
                    $line[] = Str::limit((string) $val, 42);
                }
            }
            $formattedRows[] = $line;
        }

        return ['columns' => $columns, 'rows' => $formattedRows];
    }

    /**
     * Strip accidental reasoning tags, stray markdown emphasis/backticks, and excessive blank lines
     * while leaving clean plain-text sentences untouched.
     */
    private function sanitizePlainReply(string $reply): string
    {
        $clean = preg_replace('/<think>.*?<\/think>/is', '', $reply) ?? $reply;
        $clean = preg_replace('/```[a-zA-Z0-9_-]*\s*(.*?)\s*```/is', '$1', $clean) ?? $clean;
        $clean = preg_replace('/\*\*(.+?)\*\*/s', '$1', $clean) ?? $clean;
        $clean = preg_replace('/__(.+?)__/s', '$1', $clean) ?? $clean;
        $clean = str_replace('`', '', $clean);
        $clean = str_replace(["\u{2014}", "\u{2013}"], ', ', $clean);
        $clean = str_replace(["\r\n", "\r"], "\n", $clean);
        $clean = preg_replace('/\n{3,}/', "\n\n", $clean) ?? $clean;

        return trim($clean);
    }

    private function log(
        ?User $user,
        RoleScope $scope,
        string $question,
        ?string $provider,
        ?string $model,
        ?string $sql,
        string $status,
        int $rowCount,
        float $startedAt,
        ?string $ipAddress,
    ): void {
        try {
            $durationMs = (int) round((microtime(true) - $startedAt) * 1000);

            AiChatLog::query()->create([
                'user_id' => $user?->id,
                'role_scope' => $scope->scope,
                'question' => Str::limit($question, 390),
                'provider' => $provider,
                'model' => $model,
                'generated_sql' => $sql !== null ? Str::limit($sql, 2000) : null,
                'status' => $status,
                'row_count' => $rowCount,
                'duration_ms' => max(0, $durationMs),
                'ip_address' => $ipAddress,
                'created_at' => now(),
            ]);
        } catch (Throwable) {
            // Do not crash user response if audit insert fails.
        }
    }
}
