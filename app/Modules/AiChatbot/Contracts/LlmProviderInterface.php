<?php

namespace App\Modules\AiChatbot\Contracts;

use App\Modules\AiChatbot\LlmSqlResult;
use App\Modules\AiChatbot\RoleScope;

/**
 * Strategy interface for cloud or local Text-to-SQL LLM providers.
 */
interface LlmProviderInterface
{
    /**
     * Canonical provider identifier (e.g., `groq`, `gemini`, `demo`).
     */
    public function name(): string;

    /**
     * Model identifier used for logging and audit records.
     */
    public function model(): string;

    /**
     * Whether this provider has credentials/configuration available to accept requests.
     */
    public function isConfigured(): bool;

    /**
     * Translate a natural language question into a single PostgreSQL SELECT statement JSON payload.
     */
    public function generateSql(string $question, string $systemPrompt, RoleScope $scope, string $locale): LlmSqlResult;

    /**
     * Summarize PII-free query rows into a concise text answer in the requested locale.
     *
     * @param  list<array<string, scalar|null>>  $rows
     */
    public function summarizeAnswer(string $question, array $rows, string $systemPrompt, string $locale): string;
}
