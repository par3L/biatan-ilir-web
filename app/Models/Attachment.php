<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\AttachmentStatus;
use App\Http\Controllers\AttachmentController;
use App\Policies\AttachmentPolicy;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * An uploaded supporting document.
 *
 * Files live on a private disk and are only ever streamed through
 * {@see AttachmentController} after a policy check — there
 * is no public URL to an identity document.
 *
 * @property int $id
 * @property int $submission_id
 * @property int|null $requirement_id
 * @property string $original_name
 * @property string $path
 * @property string $disk
 * @property string $mime_type
 * @property int $size
 * @property string|null $file_hash
 * @property AttachmentStatus $verification_status
 * @property string|null $note
 * @property int|null $uploaded_by_id
 * @property-read Submission $submission
 * @property-read DocumentRequirement|null $requirement
 */
#[Table('attachments')]
#[Fillable([
    'submission_id', 'requirement_id', 'original_name', 'path', 'disk',
    'mime_type', 'size', 'file_hash', 'uploaded_by_id',
])]
#[UsePolicy(AttachmentPolicy::class)]
class Attachment extends Model
{
    /**
     * A freshly uploaded file starts unchecked. Declared here so a just-created
     * model reflects the same default as the column, before any reload.
     *
     * @var array<string, string>
     */
    protected $attributes = [
        'verification_status' => AttachmentStatus::Pending->value,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'verification_status' => AttachmentStatus::class,
            'size' => 'integer',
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
     * @return BelongsTo<DocumentRequirement, $this>
     */
    public function requirement(): BelongsTo
    {
        return $this->belongsTo(DocumentRequirement::class, 'requirement_id');
    }

    public function humanSize(): string
    {
        $kb = $this->size / 1024;

        return $kb < 1024
            ? number_format($kb, 0, ',', '.').' KB'
            : number_format($kb / 1024, 1, ',', '.').' MB';
    }

    public function isImage(): bool
    {
        return str_starts_with($this->mime_type, 'image/');
    }
}
