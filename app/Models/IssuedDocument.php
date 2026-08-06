<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * an issued letter — the archival record (srs §5.1, f-07.1).
 *
 * an issued letter is immutable: a correction is made by revoking it and
 * issuing a new letter that references the old number (br-10).
 *
 * @property int $id
 * @property int $submission_id
 * @property string $letter_no
 * @property string $classification_code
 * @property int $year
 * @property int $sequence
 * @property string $letter_body
 * @property string $document_hash
 * @property string $qr_token
 * @property int|null $signer_id
 * @property string $signer_name
 * @property string $signer_position
 * @property Carbon $issued_date
 * @property Carbon|null $valid_until
 * @property string $validity_status
 * @property string|null $revocation_reason
 * @property Carbon|null $revoked_at
 * @property-read Submission $submission
 */
#[Table('issued_documents')]
#[Fillable([
    'submission_id', 'letter_no', 'classification_code', 'year', 'sequence', 'letter_body',
    'document_hash', 'qr_token', 'signer_id', 'signer_name',
    'signer_position', 'issued_date', 'valid_until',
])]
#[Hidden(['qr_token'])]
class IssuedDocument extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'issued_date' => 'date',
            'valid_until' => 'date',
            'revoked_at' => 'datetime',
            'year' => 'integer',
            'sequence' => 'integer',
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
    public function signer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'signer_id');
    }

    public function isValid(): bool
    {
        if ($this->validity_status !== 'valid') {
            return false;
        }

        return $this->valid_until === null || $this->valid_until->isFuture();
    }

    /**
     * absolute url encoded in the qr code, resolving to the public
     * verification page (srs f-04.13).
     */
    public function verificationUrl(): string
    {
        return route('verify.show', ['token' => $this->qr_token]);
    }

    /**
     * @param  Builder<$this>  $query
     */
    public function scopeValid(Builder $query): void
    {
        $query->where('validity_status', 'valid');
    }
}
