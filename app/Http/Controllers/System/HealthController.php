<?php

namespace App\Http\Controllers\System;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Lightweight health check endpoint for Render readiness probes and uptime monitoring.
 */
class HealthController extends Controller
{
    /**
     * Report application and PostgreSQL database connectivity status.
     */
    public function __invoke(): JsonResponse
    {
        try {
            DB::select('SELECT 1');

            return response()->json([
                'status' => 'ok',
                'app' => config('medifin.brand', 'medif.in'),
                'database' => 'connected',
                'timestamp' => now()->toIso8601String(),
            ]);
        } catch (Throwable) {
            return response()->json([
                'status' => 'degraded',
                'app' => config('medifin.brand', 'medif.in'),
                'database' => 'unavailable',
                'timestamp' => now()->toIso8601String(),
            ], 503);
        }
    }
}
