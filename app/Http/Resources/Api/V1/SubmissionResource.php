<?php

declare(strict_types=1);

namespace App\Http\Resources\Api\V1;

use App\Models\FormField;
use App\Models\Submission;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * a citizen's letter request.
 *
 * the listing carries a compact summary; a single-item response — any endpoint
 * that eager-loads the `attachments` relation — additionally exposes the
 * answered form, attachments, timeline and, once issued, the letter record.
 *
 * @mixin Submission
 */
class SubmissionResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $data = [
            'ticket_no' => $this->ticket_no,
            'letter_type' => [
                'name' => $this->letterType->name,
                'slug' => $this->letterType->slug,
                'code' => $this->letterType->code,
            ],
            'purpose' => $this->purpose,
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'status_description' => $this->status->description(),
            'locked' => $this->status->isLocked(),
            'estimated_days' => $this->letterType->estimated_days,
            'created_at' => $this->created_at?->toIso8601String(),
            'submitted_at' => $this->submitted_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];

        // detail-shaped responses eager-load the attachments; the listing does
        // not, keeping the history feed light.
        if (! $this->resource->relationLoaded('attachments')) {
            return $data;
        }

        return [
            ...$data,
            'operator_note' => $this->operator_note,
            'rejection_reason' => $this->rejection_reason,
            'form' => $this->letterType->fields->map(fn (FormField $field): array => [
                'key' => $field->key,
                'label' => $field->label,
                'value' => $this->form_data[$field->key] ?? null,
            ])->all(),
            'missing_requirements' => $this->missingRequirements(),
            'ready_to_submit' => $this->isReadyToSubmit(),
            'attachments' => AttachmentResource::collection($this->attachments),
            'history' => StatusHistoryResource::collection($this->history),
            'document' => $this->document === null
                ? null
                : new IssuedDocumentResource($this->document),
        ];
    }
}
