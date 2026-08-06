<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use RuntimeException;

/**
 * append-only audit record (srs nf-18).
 *
 * @property int $id
 * @property int|null $actor_id
 * @property string|null $actor_name
 * @property string|null $actor_role
 * @property string $action
 * @property string|null $entity
 * @property int|null $entity_id
 * @property string|null $description
 * @property array<string, mixed>|null $old_values
 * @property array<string, mixed>|null $new_values
 * @property string|null $ip
 * @property string|null $user_agent
 * @property Carbon|null $created_at
 */
#[Table('audit_logs')]
#[Fillable([
    'actor_id', 'actor_name', 'actor_role', 'action', 'entity', 'entity_id',
    'description', 'old_values', 'new_values', 'ip', 'user_agent',
])]
class AuditLog extends Model
{
    /**
     * the trail records when something happened, never when the row was edited.
     */
    public const UPDATED_AT = null;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'old_values' => 'array',
            'new_values' => 'array',
            'created_at' => 'datetime',
        ];
    }

    /**
     * the audit trail must not be rewritable (srs nf-18).
     */
    protected static function booted(): void
    {
        static::updating(function (): never {
            throw new RuntimeException('Log audit bersifat append-only dan tidak dapat diubah.');
        });

        static::deleting(function (): never {
            throw new RuntimeException('Log audit bersifat append-only dan tidak dapat dihapus.');
        });
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }
}
