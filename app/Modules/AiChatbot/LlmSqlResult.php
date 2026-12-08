<?php

namespace App\Modules\AiChatbot;

/**
 * Structured output returned by an LLM provider during Step 1 (Natural Language -> SQL).
 */
final class LlmSqlResult
{
    public function __construct(
        public readonly ?string $sql,
        public readonly ?string $cannotAnswerReason,
        public readonly string $provider,
        public readonly string $model,
    ) {}
}
