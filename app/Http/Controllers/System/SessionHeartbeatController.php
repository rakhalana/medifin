<?php

namespace App\Http\Controllers\System;

use App\Http\Controllers\Controller;
use App\Modules\Settings\StoreSettingsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Extends the authenticated user's active session timestamp when they click "Extend Session".
 */
class SessionHeartbeatController extends Controller
{
    public function __construct(
        private readonly StoreSettingsService $settings,
    ) {}

    /**
     * Refresh the session activity timestamp and return active idle-timeout thresholds.
     */
    public function __invoke(Request $request): JsonResponse
    {
        $request->session()->put('medifin_last_activity_at', time());

        return response()->json([
            'success' => true,
            'data' => [
                'timeout_seconds' => $this->settings->idleTimeoutMinutes() * 60,
                'warning_lead_seconds' => $this->settings->idleWarningLeadSeconds(),
                'refreshed_at' => now()->toIso8601String(),
            ],
            'request_id' => $request->attributes->get('request_id'),
        ]);
    }
}
