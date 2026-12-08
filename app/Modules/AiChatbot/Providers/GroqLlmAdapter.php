<?php

namespace App\Modules\AiChatbot\Providers;

use App\Exceptions\DomainException;
use App\Modules\AiChatbot\Contracts\LlmProviderInterface;
use App\Modules\AiChatbot\LlmSqlResult;
use App\Modules\AiChatbot\RoleScope;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Primary cloud LLM adapter using Groq's OpenAI-compatible free-tier Chat Completions API.
 *
 * Supports an ordered list of models (`GROQ_MODEL` + optional `GROQ_FALLBACK_MODELS`)
 * so transient 429/503/timeout failures automatically fall through to the next model.
 */
class GroqLlmAdapter implements LlmProviderInterface
{
    private ?string $activeModel = null;

    /**
     * Return the canonical provider identifier (`groq`).
     */
    public function name(): string
    {
        return 'groq';
    }

    /**
     * Return the winning or configured Groq model identifier.
     */
    public function model(): string
    {
        return $this->activeModel ?: (string) config('medifin.ai.groq.model', 'qwen/qwen3.8-27b');
    }

    /**
     * Determine whether a Groq API key is configured.
     */
    public function isConfigured(): bool
    {
        return filled(config('medifin.ai.groq.api_key'));
    }

    /**
     * Ordered unique list of configured Groq models (primary followed by fallbacks).
     *
     * @return list<string>
     */
    public function candidateModels(): array
    {
        $primary = trim((string) config('medifin.ai.groq.model', 'qwen/qwen3.8-27b'));
        $fallbacks = config('medifin.ai.groq.fallback_models', []);
        $list = array_merge($primary !== '' ? [$primary] : [], is_array($fallbacks) ? $fallbacks : []);

        return array_values(array_unique(array_filter(array_map('trim', $list))));
    }

    /**
     * Generate a read-only PostgreSQL SELECT query via Groq with model fallback rotation.
     */
    public function generateSql(string $question, string $systemPrompt, RoleScope $scope, string $locale): LlmSqlResult
    {
        $lastException = null;
        $sawQuota = false;

        foreach ($this->candidateModels() as $candidate) {
            try {
                $raw = $this->chat(
                    model: $candidate,
                    systemPrompt: $systemPrompt,
                    userPrompt: $question,
                    jsonMode: true,
                    maxTokens: 320,
                );
                $decoded = $this->decodeJson($raw);
                $this->activeModel = $candidate;

                return new LlmSqlResult(
                    sql: is_string($decoded['sql'] ?? null) && trim($decoded['sql']) !== '' ? trim($decoded['sql']) : null,
                    cannotAnswerReason: is_string($decoded['cannot_answer_reason'] ?? null) ? trim($decoded['cannot_answer_reason']) : null,
                    provider: $this->name(),
                    model: $candidate,
                );
            } catch (DomainException $e) {
                $sawQuota = $sawQuota || $e->errorCode === 'LLM_QUOTA_EXCEEDED';
                $lastException = $e;
                Log::warning('Groq model failed, trying next candidate', [
                    'model' => $candidate,
                    'code' => $e->errorCode,
                ]);
            } catch (Throwable $e) {
                $lastException = new DomainException('Groq API transport error.', 'LLM_ERROR', 502);
                Log::warning('Groq transport error, trying next candidate', [
                    'model' => $candidate,
                    'error' => get_class($e),
                ]);
            }
        }

        if ($sawQuota) {
            throw new DomainException('Groq API rate limit exceeded.', 'LLM_QUOTA_EXCEEDED', 429);
        }

        throw $lastException ?? new DomainException('No Groq model configured.', 'LLM_ERROR', 502);
    }

    /**
     * Summarize validated query rows into a natural, plain-text conversational response.
     */
    public function summarizeAnswer(string $question, array $rows, string $systemPrompt, string $locale): string
    {
        $preview = array_slice($rows, 0, 12);
        $userPrompt = "Question: {$question}\nRow count: ".count($rows)."\nRows JSON: ".json_encode($preview, JSON_UNESCAPED_UNICODE);

        return trim($this->chat(
            model: $this->model(),
            systemPrompt: $systemPrompt,
            userPrompt: $userPrompt,
            jsonMode: false,
            maxTokens: 420,
            temperature: 0.25,
        ));
    }

    private function chat(string $model, string $systemPrompt, string $userPrompt, bool $jsonMode, int $maxTokens, float $temperature = 0.0): string
    {
        $baseUrl = rtrim((string) config('medifin.ai.groq.base_url', 'https://api.groq.com/openai/v1'), '/');
        $apiKey = (string) config('medifin.ai.groq.api_key', '');
        $timeout = max(5, min(30, (int) config('medifin.ai.http_timeout_seconds', 12)));

        $body = [
            'model' => $model,
            'temperature' => $temperature,
            'max_tokens' => $maxTokens,
            'messages' => [
                ['role' => 'system', 'content' => $systemPrompt],
                ['role' => 'user', 'content' => $userPrompt],
            ],
        ];

        if ($jsonMode) {
            $body['response_format'] = ['type' => 'json_object'];
        }

        $response = Http::withToken($apiKey)
            ->acceptJson()
            ->timeout($timeout)
            ->post("{$baseUrl}/chat/completions", $body);

        if ($response->status() === 429) {
            throw new DomainException('Groq API rate limit exceeded.', 'LLM_QUOTA_EXCEEDED', 429);
        }

        if (! $response->successful()) {
            throw new DomainException('Groq API error (HTTP '.$response->status().').', 'LLM_ERROR', 502);
        }

        $content = $response->json('choices.0.message.content');
        if (! is_string($content) || trim($content) === '') {
            throw new DomainException('Empty response from Groq API.', 'LLM_ERROR', 502);
        }

        return $content;
    }

    /**
     * @return array<string, mixed>
     */
    private function decodeJson(string $raw): array
    {
        $cleaned = trim($raw);
        if (preg_match('/```(?:json)?\s*(.*?)\s*```/is', $cleaned, $m) === 1) {
            $cleaned = trim($m[1]);
        }

        $decoded = json_decode($cleaned, true);
        if (! is_array($decoded)) {
            throw new DomainException('Invalid JSON returned by Groq.', 'LLM_INVALID_JSON', 502);
        }

        return $decoded;
    }
}
