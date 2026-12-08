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
 * Fallback cloud LLM adapter using Google Gemini API (AI Studio free tier).
 *
 * Authenticates strictly via the `x-goog-api-key` header (never query strings, so keys
 * cannot leak into URLs or exception logs) and cycles through ordered fallback models
 * (`GEMINI_MODEL` + `GEMINI_FALLBACK_MODELS`) on 429/503/timeout/invalid JSON.
 * Only zero-PII view schemas and scrubbed query rows are transmitted.
 */
class GeminiLlmAdapter implements LlmProviderInterface
{
    private ?string $activeModel = null;

    /**
     * Return the canonical provider identifier (`gemini`).
     */
    public function name(): string
    {
        return 'gemini';
    }

    /**
     * Return the winning or configured Gemini model identifier.
     */
    public function model(): string
    {
        return $this->activeModel ?: (string) config('medifin.ai.gemini.model', 'gemini-3.5-flash-lite');
    }

    /**
     * Determine whether a Gemini API key is configured.
     */
    public function isConfigured(): bool
    {
        return filled(config('medifin.ai.gemini.api_key'));
    }

    /**
     * Ordered unique list of configured Gemini models (primary followed by fallbacks).
     *
     * @return list<string>
     */
    public function candidateModels(): array
    {
        $primary = trim((string) config('medifin.ai.gemini.model', 'gemini-3.5-flash-lite'));
        $fallbacks = config('medifin.ai.gemini.fallback_models', []);
        $list = array_merge($primary !== '' ? [$primary] : [], is_array($fallbacks) ? $fallbacks : []);

        return array_values(array_unique(array_filter(array_map('trim', $list))));
    }

    /**
     * Generate a read-only PostgreSQL SELECT query via Gemini with model fallback rotation.
     */
    public function generateSql(string $question, string $systemPrompt, RoleScope $scope, string $locale): LlmSqlResult
    {
        $lastException = null;
        $sawQuota = false;

        foreach ($this->candidateModels() as $candidate) {
            try {
                $raw = $this->generate(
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
                Log::warning('Gemini model failed, trying next candidate', [
                    'model' => $candidate,
                    'code' => $e->errorCode,
                ]);
            } catch (Throwable $e) {
                $lastException = new DomainException('Gemini API transport error.', 'LLM_ERROR', 502);
                Log::warning('Gemini transport error, trying next candidate', [
                    'model' => $candidate,
                    'error' => get_class($e),
                ]);
            }
        }

        if ($sawQuota) {
            throw new DomainException('Gemini API rate limit exceeded.', 'LLM_QUOTA_EXCEEDED', 429);
        }

        throw $lastException ?? new DomainException('No Gemini model configured.', 'LLM_ERROR', 502);
    }

    /**
     * Summarize validated query rows into a natural, plain-text conversational response.
     */
    public function summarizeAnswer(string $question, array $rows, string $systemPrompt, string $locale): string
    {
        $preview = array_slice($rows, 0, 12);
        $userPrompt = "Question: {$question}\nRow count: ".count($rows)."\nRows JSON: ".json_encode($preview, JSON_UNESCAPED_UNICODE);

        return trim($this->generate(
            model: $this->model(),
            systemPrompt: $systemPrompt,
            userPrompt: $userPrompt,
            jsonMode: false,
            maxTokens: 420,
            temperature: 0.25,
        ));
    }

    private function generate(string $model, string $systemPrompt, string $userPrompt, bool $jsonMode, int $maxTokens, float $temperature = 0.0): string
    {
        $baseUrl = rtrim((string) config('medifin.ai.gemini.base_url', 'https://generativelanguage.googleapis.com/v1beta'), '/');
        $apiKey = (string) config('medifin.ai.gemini.api_key', '');
        $encodedModel = rawurlencode($model);
        $timeout = max(5, min(30, (int) config('medifin.ai.http_timeout_seconds', 12)));

        $generationConfig = [
            'temperature' => $temperature,
            'maxOutputTokens' => $maxTokens,
        ];

        if ($jsonMode) {
            $generationConfig['responseMimeType'] = 'application/json';
        }

        $response = Http::withHeaders(['x-goog-api-key' => $apiKey])
            ->acceptJson()
            ->timeout($timeout)
            ->post("{$baseUrl}/models/{$encodedModel}:generateContent", [
                'systemInstruction' => [
                    'parts' => [['text' => $systemPrompt]],
                ],
                'contents' => [
                    [
                        'role' => 'user',
                        'parts' => [['text' => $userPrompt]],
                    ],
                ],
                'generationConfig' => $generationConfig,
            ]);

        if ($response->status() === 429) {
            throw new DomainException('Gemini API rate limit exceeded.', 'LLM_QUOTA_EXCEEDED', 429);
        }

        if (! $response->successful()) {
            throw new DomainException('Gemini API error (HTTP '.$response->status().').', 'LLM_ERROR', 502);
        }

        $content = $response->json('candidates.0.content.parts.0.text');
        if (! is_string($content) || trim($content) === '') {
            throw new DomainException('Empty response from Gemini API.', 'LLM_ERROR', 502);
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
            throw new DomainException('Invalid JSON returned by Gemini.', 'LLM_INVALID_JSON', 502);
        }

        return $decoded;
    }
}
