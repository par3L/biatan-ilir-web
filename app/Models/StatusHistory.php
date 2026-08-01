<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\SubmissionStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * One step on a request's timeline (SRS F-04.7).
 *
 * @property int $id
 * @property int $submission_id
 * @property SubmissionStatus|null $from_status
 * @property SubmissionStatus $to_status
 * @property int|null $actor_id
 * @property string|null $actor_role
 * @property string|null $actor_position
 * @property string|null $note
 * @property Carbon|null $created_at
 */
#[Table('status_histories')]
#[Fillable([
    'submission_id', 'from_status', 'to_status', 'actor_id',
    'actor_role', 'actor_position', 'note',
])]
class StatusHistory extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'from_status' => SubmissionStatus::class,
            'to_status' => SubmissionStatus::class,
        ];
    }

    /**
     * @return BelongsTo<Submission, $this>
     */
    public function submission(): BelongsTo
    {
        return $this->belongsTo(Submission::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }

    /**
     * The timeline names the role that acted, never the officer personally
     * (SRS §4 — request timeline).
     */
    public function actorLabel(): string
    {
        if ($this->actor_position !== null && $this->actor_position !== '') {
            return $this->actor_position;
        }

        return match ($this->actor_role) {
            'citizen', 'rt' => 'Pemohon',
            'verification' => 'Staff Verifikasi',
            'official' => 'Staff Pejabat',
            'publikasi' => 'Staff Publikasi',
            'super_admin' => 'Administrator',
            default => 'Sistem',
        };
    }
}
