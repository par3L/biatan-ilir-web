<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Request;

/**
 * writes the audit trail (srs nf-18).
 *
 * every crud action on personal data, every status change and every export
 * passes through here so the trail cannot be forgotten at a call site.
 */
final class AuditLogger
{
    /**
     * attribute names that must never reach the audit trail in the clear.
     * the point of the trail is accountability, not a second copy of the
     * confidential data it protects.
     */
    private const REDACTED = [
        'nik', 'nik_hash', 'family_card_no', 'family_card_no_hash', 'password', 'remember_token',
        'two_factor_secret', 'two_factor_recovery_codes', 'qr_token',
    ];

    /**
     * @param  array<string, mixed>|null  $oldValues
     * @param  array<string, mixed>|null  $newValues
     */
    public function log(
        string $action,
        ?Model $entity = null,
        ?string $description = null,
        ?array $oldValues = null,
        ?array $newValues = null,
    ): AuditLog {
        $actor = Auth::user();

        return AuditLog::create([
            'actor_id' => $actor?->getKey(),
            'actor_name' => $actor?->name,
            'actor_role' => $actor?->role->value,
            'action' => $action,
            'entity' => $entity === null ? null : class_basename($entity),
            'entity_id' => $entity?->getKey(),
            'description' => $description,
            'old_values' => $this->redact($oldValues),
            'new_values' => $this->redact($newValues),
            'ip' => Request::ip(),
            'user_agent' => mb_substr((string) Request::userAgent(), 0, 255),
        ]);
    }

    /**
     * record that a full confidential identifier was displayed (srs f-06.10).
     */
    public function logDataAccess(Model $entity, string $description): AuditLog
    {
        return $this->log('access.personal_data', $entity, $description);
    }

    /**
     * record a personal-data export together with its stated purpose (br-07).
     */
    public function logExport(string $entity, int $rows, string $purpose): AuditLog
    {
        return $this->log(
            action: 'export.data',
            description: sprintf('%s — %d baris. Tujuan: %s', $entity, $rows, $purpose),
        );
    }

    /**
     * @param  array<string, mixed>|null  $values
     * @return array<string, mixed>|null
     */
    private function redact(?array $values): ?array
    {
        if ($values === null) {
            return null;
        }

        foreach ($values as $key => $value) {
            if (in_array($key, self::REDACTED, true)) {
                $values[$key] = '[dirahasiakan]';
            }
        }

        return $values;
    }
}
