<?php

declare(strict_types=1);

return [
    /*
    |--------------------------------------------------------------------------
    | Application Identity & Demo Flags
    |--------------------------------------------------------------------------
    */
    'brand' => 'medif.in',
    'demo_mode' => filter_var(env('APP_DEMO_MODE', false), FILTER_VALIDATE_BOOLEAN),
    'allow_demo_in_production' => filter_var(env('APP_DEMO_IN_PRODUCTION', false), FILTER_VALIDATE_BOOLEAN),
    'demo_default_password' => (string) env('DEMO_DEFAULT_PASSWORD', 'MedifinDemo!2026'),
    'admin_bootstrap' => [
        'username' => (string) env('ADMIN_INIT_USERNAME', 'admin'),
        'email' => env('ADMIN_INIT_EMAIL'),
        'name' => (string) env('ADMIN_INIT_NAME', 'Administrator medif.in'),
        'password' => env('ADMIN_INIT_PASSWORD'),
    ],
    'supported_locales' => ['id', 'en'],

    /*
    |--------------------------------------------------------------------------
    | Tax & Session Defaults (overridden at runtime via store_settings table)
    |--------------------------------------------------------------------------
    */
    'tax_rate_percent_default' => (float) env('TAX_RATE_PERCENT_DEFAULT', 11.0),
    'session_idle_minutes_default' => (int) env('SESSION_IDLE_MINUTES_DEFAULT', 30),
    'session_idle_warning_minutes_default' => (int) env('SESSION_IDLE_WARNING_MINUTES_DEFAULT', 2),

    /*
    |--------------------------------------------------------------------------
    | Storage Disks (local/public for dev; s3 for Neon Object Storage in prod)
    |--------------------------------------------------------------------------
    */
    'public_disk' => (string) env('FILESYSTEM_PUBLIC_DISK', 'public'),
    'private_disk' => (string) env('FILESYSTEM_DISK', 'local'),

    /*
    |--------------------------------------------------------------------------
    | Payment Adapter
    |--------------------------------------------------------------------------
    */
    'payment_driver' => (string) env('PAYMENT_DRIVER', 'simulated'),

    /*
    |--------------------------------------------------------------------------
    | AI Chatbot Text-to-SQL Configuration
    |--------------------------------------------------------------------------
    */
    'ai' => [
        'enabled' => (bool) env('AI_CHATBOT_ENABLED', true),
        'provider' => (string) env('AI_LLM_PROVIDER', 'groq'),
        'fallback_provider' => env('AI_LLM_FALLBACK_PROVIDER', 'gemini'),
        'sql_timeout_ms' => (int) env('AI_SQL_TIMEOUT_MS', 3000),
        'sql_max_rows' => (int) env('AI_SQL_MAX_ROWS', 25),
        'http_timeout_seconds' => (int) env('AI_HTTP_TIMEOUT_SECONDS', 12),
        'groq' => [
            'api_key' => env('GROQ_API_KEY'),
            'model' => (string) env('GROQ_MODEL', 'qwen/qwen3.8-27b'),
            'fallback_models' => array_values(array_filter(array_map(
                'trim',
                explode(',', (string) env('GROQ_FALLBACK_MODELS', ''))
            ))),
            'base_url' => (string) env('GROQ_BASE_URL', 'https://api.groq.com/openai/v1'),
        ],
        'gemini' => [
            'api_key' => env('GEMINI_API_KEY'),
            'model' => (string) env('GEMINI_MODEL', 'gemini-3.5-flash-lite'),
            'fallback_models' => array_values(array_filter(array_map(
                'trim',
                explode(',', (string) env('GEMINI_FALLBACK_MODELS', 'gemini-3.1-flash-lite,gemini-4-hydrogen'))
            ))),
            'base_url' => (string) env('GEMINI_BASE_URL', 'https://generativelanguage.googleapis.com/v1beta'),
        ],
        'rate_limits' => [
            'visitor_per_hour' => (int) env('AI_RATE_VISITOR_HOUR', 10),
            'buyer_per_hour' => (int) env('AI_RATE_BUYER_HOUR', 20),
            'vendor_per_hour' => (int) env('AI_RATE_VENDOR_HOUR', 40),
            'admin_per_hour' => (int) env('AI_RATE_ADMIN_HOUR', 40),
        ],
    ],
];
