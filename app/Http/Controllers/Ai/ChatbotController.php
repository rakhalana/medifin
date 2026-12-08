<?php

namespace App\Http\Controllers\Ai;

use App\Http\Controllers\Controller;
use App\Modules\AiChatbot\RoleScopeResolver;
use App\Modules\AiChatbot\TextToSqlService;
use App\Modules\Settings\StoreSettingsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;

/**
 * Handles AJAX Text-to-SQL questions from the floating role-aware AI Chatbot widget.
 *
 * Accessible to guests (public catalog scope) and authenticated users (buyer/vendor/admin).
 * Protected by CSRF (web middleware), global Admin kill-switch, and per-role hourly rate limits.
 */
class ChatbotController extends Controller
{
    public function __construct(
        private readonly StoreSettingsService $settings,
        private readonly RoleScopeResolver $scopeResolver,
        private readonly TextToSqlService $chatbot,
    ) {}

    /**
     * Process an incoming AI Chatbot question under CSRF, rate limiting, and role-scoped SQL execution.
     */
    public function __invoke(Request $request): JsonResponse
    {
        $requestId = $request->attributes->get('request_id');

        if (! $this->settings->isAiChatbotEnabled()) {
            return response()->json([
                'success' => false,
                'error' => [
                    'code' => 'CHATBOT_DISABLED',
                    'message' => __('app.ai.disabled'),
                ],
                'request_id' => $requestId,
            ], 503);
        }

        $validated = $request->validate([
            'question' => ['required', 'string', 'min:2', 'max:300'],
        ]);

        $user = $request->user();
        $scope = $this->scopeResolver->resolve($user);
        $rateKey = $user !== null
            ? 'ai-chat:user:'.$user->id.':'.$scope->scope
            : 'ai-chat:ip:'.($request->ip() ?? 'unknown');

        if (RateLimiter::tooManyAttempts($rateKey, $scope->hourlyRateLimit)) {
            $retryAfter = max(1, RateLimiter::availableIn($rateKey));

            return response()->json([
                'success' => false,
                'error' => [
                    'code' => 'AI_RATE_LIMITED',
                    'message' => __('app.ai.rate_limited', ['limit' => $scope->hourlyRateLimit]),
                    'retry_after' => $retryAfter,
                ],
                'request_id' => $requestId,
            ], 429)->header('Retry-After', (string) $retryAfter);
        }

        RateLimiter::hit($rateKey, 3600);

        $result = $this->chatbot->ask(
            question: $validated['question'],
            user: $user,
            locale: app()->getLocale(),
            ipAddress: $request->ip(),
        );

        return response()->json([
            'success' => true,
            'data' => $result,
            'request_id' => $requestId,
        ]);
    }
}
