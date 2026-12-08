<?php

namespace App\Modules\Settings;

use App\Models\StoreSetting;
use Illuminate\Support\Facades\Cache;
use Throwable;

/**
 * Provides cached access to dynamic platform settings managed by Administrator.
 *
 * Gracefully falls back to config/medifin.php defaults if the database or table
 * is unavailable (e.g., during migrations or transient DB outages).
 */
class StoreSettingsService
{
    private const CACHE_KEY = 'medifin.store_settings';

    private const CACHE_TTL_SECONDS = 300;

    /**
     * Retrieve all settings as a key-value map.
     *
     * @return array<string, mixed>
     */
    public function all(): array
    {
        try {
            return Cache::remember(self::CACHE_KEY, self::CACHE_TTL_SECONDS, function (): array {
                return StoreSetting::query()
                    ->get()
                    ->mapWithKeys(fn (StoreSetting $row): array => [
                        $row->key => $this->castValue($row->value, $row->type),
                    ])
                    ->all();
            });
        } catch (Throwable) {
            return [];
        }
    }

    /**
     * Retrieve a single setting value with a default fallback.
     */
    public function get(string $key, mixed $default = null): mixed
    {
        $settings = $this->all();

        return array_key_exists($key, $settings) ? $settings[$key] : $default;
    }

    /**
     * Save or update a setting and clear the cache.
     */
    public function set(string $key, mixed $value, string $type = 'string', ?int $actorId = null, ?string $description = null): void
    {
        $storedValue = match ($type) {
            'boolean' => $value ? '1' : '0',
            default => (string) $value,
        };

        $payload = [
            'value' => $storedValue,
            'type' => $type,
            'updated_by' => $actorId,
        ];

        if ($description !== null) {
            $payload['description'] = $description;
        }

        StoreSetting::query()->updateOrCreate(['key' => $key], $payload);
        $this->flush();
    }

    /**
     * Active VAT/PPN tax rate percentage (default 11.0).
     */
    public function taxRatePercent(): float
    {
        $rate = (float) $this->get('tax_rate_percent', config('medifin.tax_rate_percent_default', 11.0));

        return max(0.0, min(100.0, $rate));
    }

    /**
     * Active idle auto-logout threshold in minutes (clamped 1..240).
     */
    public function idleTimeoutMinutes(): int
    {
        $minutes = (int) $this->get('session_idle_minutes', config('medifin.session_idle_minutes_default', 30));

        return max(1, min(240, $minutes));
    }

    /**
     * Warning lead time before automatic idle logout, in seconds.
     */
    public function idleWarningLeadSeconds(): int
    {
        $timeoutMinutes = $this->idleTimeoutMinutes();
        if ($timeoutMinutes <= 2) {
            return 30;
        }

        $leadMinutes = (int) $this->get(
            'session_idle_warning_minutes',
            config('medifin.session_idle_warning_minutes_default', 2)
        );

        return max(30, min(($timeoutMinutes - 1) * 60, $leadMinutes * 60));
    }

    /**
     * Whether the AI Text-to-SQL chatbot is enabled globally.
     */
    public function isAiChatbotEnabled(): bool
    {
        return (bool) $this->get('ai_chatbot_enabled', config('medifin.ai.enabled', true));
    }

    /**
     * Default platform locale ('id' or 'en').
     */
    public function defaultLocale(): string
    {
        $locale = (string) $this->get('default_locale', config('app.locale', 'id'));

        return in_array($locale, config('medifin.supported_locales', ['id', 'en']), true)
            ? $locale
            : 'id';
    }

    /**
     * Flush cached settings.
     */
    public function flush(): void
    {
        Cache::forget(self::CACHE_KEY);
    }

    private function castValue(?string $value, string $type): mixed
    {
        if ($value === null) {
            return null;
        }

        return match ($type) {
            'integer' => (int) $value,
            'float' => (float) $value,
            'boolean' => in_array(strtolower($value), ['1', 'true', 'yes', 'on'], true),
            default => $value,
        };
    }
}
