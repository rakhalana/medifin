<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Modules\Audit\AuditLogger;
use App\Modules\Settings\StoreSettingsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Admin Master Module 11: Dynamic Tax (VAT/PPN), Idle Auto-Logout, Locale, and AI Chatbot Settings.
 */
class SettingController extends Controller
{
    public function __construct(
        private readonly StoreSettingsService $settings,
        private readonly AuditLogger $audit,
    ) {}

    /**
     * Render dynamic store settings (VAT rate, idle timeout, default locale, AI toggle).
     */
    public function edit(): View
    {
        return view('admin.settings.edit', [
            'values' => [
                'tax_rate_percent' => $this->settings->taxRatePercent(),
                'session_idle_minutes' => $this->settings->idleTimeoutMinutes(),
                'session_idle_warning_minutes' => (int) $this->settings->get('session_idle_warning_minutes', config('medifin.session_idle_warning_minutes_default', 2)),
                'default_locale' => $this->settings->defaultLocale(),
                'ai_chatbot_enabled' => $this->settings->isAiChatbotEnabled(),
                'support_email' => (string) $this->settings->get('support_email', 'support@medif.in'),
            ],
        ]);
    }

    /**
     * Validate, persist, and flush cache for platform settings.
     */
    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'tax_rate_percent' => ['required', 'numeric', 'min:0', 'max:50'],
            'session_idle_minutes' => ['required', 'integer', 'min:1', 'max:240'],
            'session_idle_warning_minutes' => ['required', 'integer', 'min:1', 'max:60'],
            'default_locale' => ['required', Rule::in(['id', 'en'])],
            'ai_chatbot_enabled' => ['nullable', 'boolean'],
            'support_email' => ['required', 'email', 'max:160'],
        ]);

        $old = [
            'tax_rate_percent' => $this->settings->taxRatePercent(),
            'session_idle_minutes' => $this->settings->idleTimeoutMinutes(),
            'default_locale' => $this->settings->defaultLocale(),
            'ai_chatbot_enabled' => $this->settings->isAiChatbotEnabled(),
        ];

        $actorId = $request->user()->id;
        $aiEnabled = (bool) ($validated['ai_chatbot_enabled'] ?? false);

        $this->settings->set('tax_rate_percent', (float) $validated['tax_rate_percent'], 'float', $actorId);
        $this->settings->set('session_idle_minutes', (int) $validated['session_idle_minutes'], 'integer', $actorId);
        $this->settings->set('session_idle_warning_minutes', (int) $validated['session_idle_warning_minutes'], 'integer', $actorId);
        $this->settings->set('default_locale', $validated['default_locale'], 'string', $actorId);
        $this->settings->set('ai_chatbot_enabled', $aiEnabled, 'boolean', $actorId);
        $this->settings->set('support_email', trim($validated['support_email']), 'string', $actorId);

        $this->audit->record(
            action: 'admin_settings_updated',
            actorUserId: $actorId,
            entityType: 'store_settings',
            entityId: 'global',
            oldValues: $old,
            newValues: [
                'tax_rate_percent' => (float) $validated['tax_rate_percent'],
                'session_idle_minutes' => (int) $validated['session_idle_minutes'],
                'default_locale' => $validated['default_locale'],
                'ai_chatbot_enabled' => $aiEnabled,
            ],
            request: $request,
        );

        return redirect()->route('admin.settings.edit')
            ->with('success', __('portal.messages.settings_saved'));
    }
}
