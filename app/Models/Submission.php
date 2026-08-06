<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\OfficialPosition;
use App\Enums\SubmissionChannel;
use App\Enums\SubmissionStatus;
use App\Policies\SubmissionPolicy;
use App\Services\SubmissionWorkflow;
use Database\Factories\SubmissionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * a citizen's request for a letter.
 *
 * status is only ever changed through {@see SubmissionWorkflow} so
 * the state machine, the timeline and the audit trail stay consistent.
 *
 * @property int $id
 * @property string $ticket_no
 * @property int $applicant_id
 * @property int|null $resident_id
 * @property int $letter_type_id
 * @property array<string, mixed> $form_data
 * @property string $purpose
 * @property SubmissionStatus $status
 * @property SubmissionChannel $channel
 * @property int|null $created_by_id
 * @property int|null $verifier_id
 * @property int|null $validator_id
 * @property OfficialPosition|null $assigned_position
 * @property Carbon|null $submitted_at
 * @property Carbon|null $completed_at
 * @property string|null $operator_note
 * @property string|null $rejection_reason
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read LetterType $letterType
 * @property-read User $applicant
 * @property-read IssuedDocument|null $document
 * @property-read Collection<int, Attachment> $attachments
 * @property-read Collection<int, StatusHistory> $history
 */
#[Table('submissions')]
#[Fillable([
    'applicant_id', 'resident_id', 'letter_type_id', 'form_data', 'purpose',
    'channel', 'created_by_id',
])]
#[UsePolicy(SubmissionPolicy::class)]
class Submission extends Model
{
    /** @use HasFactory<SubmissionFactory> */
    use HasFactory;

    /**
     * a new request starts as an unsent draft. `status` is deliberately absent
     * from the fillable list: it may only change through the workflow service.
     *
     * @var array<string, string>
     */
    protected $attributes = [
        'status' => SubmissionStatus::Draft->value,
        'channel' => SubmissionChannel::Online->value,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'form_data' => 'array',
            'status' => SubmissionStatus::class,
            'channel' => SubmissionChannel::class,
            'assigned_position' => OfficialPosition::class,
            'submitted_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'ticket_no';
    }

    /**
     * every request carries a ticket number from the moment it exists, so no
     * caller can create one the citizen cannot refer to (srs f-04.6).
     */
    protected static function booted(): void
    {
        static::creating(function (self $submission): void {
            $submission->ticket_no ??= self::generateTicketNo();
        });
    }

    /**
     * human-readable ticket number, unique per request.
     */
    public static function generateTicketNo(): string
    {
        do {
            $candidate = sprintf('BI-%s-%s', now()->format('ymd'), Str::upper(Str::random(5)));
        } while (self::where('ticket_no', $candidate)->exists());

        return $candidate;
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function applicant(): BelongsTo
    {
        return $this->belongsTo(User::class, 'applicant_id');
    }

    /**
     * @return BelongsTo<Resident, $this>
     */
    public function resident(): BelongsTo
    {
        return $this->belongsTo(Resident::class);
    }

    /**
     * @return BelongsTo<LetterType, $this>
     */
    public function letterType(): BelongsTo
    {
        return $this->belongsTo(LetterType::class);
    }

    /**
     * @return HasMany<Attachment, $this>
     */
    public function attachments(): HasMany
    {
        return $this->hasMany(Attachment::class);
    }

    /**
     * @return HasMany<StatusHistory, $this>
     */
    public function history(): HasMany
    {
        return $this->hasMany(StatusHistory::class)->orderBy('created_at');
    }

    /**
     * @return HasOne<IssuedDocument, $this>
     */
    public function document(): HasOne
    {
        return $this->hasOne(IssuedDocument::class);
    }

    /**
     * required attachments that are still missing (srs f-05.3).
     *
     * @return list<string>
     */
    public function missingRequirements(): array
    {
        $uploaded = $this->attachments->pluck('requirement_id')->filter()->all();

        return array_values(
            $this->letterType->requirements
                ->where('required', true)
                ->reject(fn (DocumentRequirement $req): bool => in_array($req->id, $uploaded, true))
                ->map(fn (DocumentRequirement $req): string => $req->name)
                ->all(),
        );
    }

    public function isReadyToSubmit(): bool
    {
        return $this->missingRequirements() === [];
    }

    /**
     * working days elapsed since submission, used to flag sla breaches
     * (srs f-08.1, br-11).
     */
    public function ageInDays(): ?int
    {
        return $this->submitted_at === null ? null : (int) $this->submitted_at->diffInDays(now());
    }

    public function isOverdue(): bool
    {
        if ($this->submitted_at === null || $this->status->isFinal()) {
            return false;
        }

        return (int) $this->submitted_at->diffInDays(now()) > $this->letterType->estimated_days;
    }

    /**
     * @param  Builder<$this>  $query
     * @param  list<SubmissionStatus>  $statuses
     */
    public function scopeWithStatus(Builder $query, array $statuses): void
    {
        $query->whereIn('status', array_map(fn (SubmissionStatus $s): string => $s->value, $statuses));
    }

    /**
     * requests routed to a specific signing office, so an official only sees
     * their own validation queue (srs f-08.3).
     *
     * @param  Builder<$this>  $query
     */
    public function scopeForPosition(Builder $query, OfficialPosition $position): void
    {
        $query->where('assigned_position', $position->value);
    }
}
