<?php

namespace App\Modules\Audit;

use App\Models\AuditLog;
use Illuminate\Http\Request;
use Throwable;

/**
 * Records append-only audit trail entries for sensitive authentication,
 * checkout, order lifecycle, and administrative operations.
 */
class AuditLogger
{
    /**
     * Write an audit record without storing sensitive credentials or card secrets.
     *
     * @param  array<string, mixed>|null  $oldValues
     * @param  array<string, mixed>|null  $newValues
     */
    public function record(
        string $action,
        ?int $actorUserId = null,
        ?string $entityType = null,
        int|string|null $entityId = null,
        ?array $oldValues = null,
        ?array $newValues = null,
        ?Request $request = null,
    ): void {
        try {
            $req = $request ?? request();

            AuditLog::query()->create([
                'actor_user_id' => $actorUserId,
                'action' => $action,
                'entity_type' => $entityType,
                'entity_id' => $entityId !== null ? (string) $entityId : null,
                'old_values' => $oldValues !== null ? $this->redact($oldValues) : null,
                'new_values' => $newValues !== null ? $this->redact($newValues) : null,
                'ip_address' => $req instanceof Request ? $req->ip() : null,
                'request_id' => $req instanceof Request ? (string) ($req->attributes->get('request_id') ?? '') : null,
                'created_at' => now(),
            ]);
        } catch (Throwable) {
            // Do not crash core transactions if audit persistence experiences a secondary error.
        }
    }

    /**
     * Strip secret keys recursively before persisting JSON audit payloads.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function redact(array $data): array
    {
        $blocked = ['password', 'password_confirmation', 'card_number', 'cvv', 'token', 'api_key', 'secret'];
        $clean = [];

        foreach ($data as $key => $value) {
            if (in_array(strtolower((string) $key), $blocked, true)) {
                $clean[$key] = '[REDACTED]';

                continue;
            }

            $clean[$key] = is_array($value) ? $this->redact($value) : $value;
        }

        return $clean;
    }
}
