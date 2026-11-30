<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Support\TenantContext;
use Illuminate\Database\Eloquent\Model;

class AuditService
{
    /**
     * Keys automatically scrubbed from audit payload diffs.
     *
     * @var list<string>
     */
    private const REDACTED_KEYS = [
        'password',
        'remember_token',
        'two_factor_secret',
        'two_factor_recovery_codes',
        'whatsapp_access_token',
        'whatsapp_app_secret',
        'whatsapp_verify_token',
        'razorpay_key_secret',
        'razorpay_webhook_secret',
        'phone_encrypted',
        'whatsapp_encrypted',
        'guardian_phone_encrypted',
        'health_notes_encrypted',
    ];

    /**
     * @param  array<string, mixed>  $oldValues
     * @param  array<string, mixed>  $newValues
     * @param  array<string, mixed>  $metadata
     */
    public function log(
        string $event,
        ?Model $auditable = null,
        array $oldValues = [],
        array $newValues = [],
        array $metadata = [],
        ?int $schoolId = null,
    ): AuditLog {
        $resolvedSchoolId = $schoolId
            ?? ($auditable?->getAttribute('school_id') !== null ? (int) $auditable->getAttribute('school_id') : null)
            ?? app(TenantContext::class)->id();

        $impersonatorId = app()->bound('session') ? session('impersonator_id') : null;
        $request = app()->bound('request') ? request() : null;

        return AuditLog::query()->create([
            'school_id' => $resolvedSchoolId,
            'actor_id' => auth()->id(),
            'impersonator_id' => is_numeric($impersonatorId) ? (int) $impersonatorId : null,
            'event' => $event,
            'auditable_type' => $auditable !== null ? $auditable::class : null,
            'auditable_id' => $auditable !== null ? (int) $auditable->getKey() : null,
            'old_values' => $this->redact($oldValues),
            'new_values' => $this->redact($newValues),
            'metadata' => $metadata === [] ? null : $metadata,
            'ip_address' => $request?->ip(),
            'user_agent' => $request?->userAgent(),
            'created_at' => now(),
        ]);
    }

    /**
     * @param  array<string, mixed>  $values
     * @return array<string, mixed>|null
     */
    private function redact(array $values): ?array
    {
        if ($values === []) {
            return null;
        }

        $sanitized = [];
        foreach ($values as $key => $value) {
            if (in_array($key, self::REDACTED_KEYS, true)) {
                $sanitized[$key] = '[REDACTED]';

                continue;
            }

            $sanitized[$key] = $value;
        }

        return $sanitized;
    }
}
