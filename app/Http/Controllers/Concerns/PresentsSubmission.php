<?php

declare(strict_types=1);

namespace App\Http\Controllers\Concerns;

use App\Enums\SubmissionStatus;
use App\Models\Attachment;
use App\Models\FormField;
use App\Models\StatusHistory;
use App\Models\Submission;
use App\Support\PersonalData;

/**
 * shapes a request for the staff screens.
 *
 * shared by the operator queue and the validator desk so both show exactly the
 * same facts about a request — divergence between the two views is how an
 * officer ends up approving something different from what was checked.
 */
trait PresentsSubmission
{
    /**
     * @return array<string, mixed>
     */
    protected function presentForStaff(Submission $submission): array
    {
        $submission->loadMissing([
            'letterType.fields', 'letterType.requirements', 'attachments.requirement',
            'history', 'applicant:id,name,email,phone', 'resident.family', 'document',
        ]);

        $resident = $submission->resident;

        return [
            'ticket_no' => $submission->ticket_no,
            'type' => $submission->letterType->name,
            'type_code' => $submission->letterType->code,
            'purpose' => $submission->purpose,
            'channel' => $submission->channel->label(),
            'status' => $submission->status->value,
            'status_label' => $submission->status->label(),
            'tone' => $submission->status->tone(),
            'icon' => $submission->status->icon(),
            'estimated_days' => $submission->letterType->estimated_days,
            'age_days' => $submission->ageInDays(),
            'overdue' => $submission->isOverdue(),
            'submitted' => $submission->submitted_at?->translatedFormat('d F Y, H:i'),
            'operator_note' => $submission->operator_note,
            'rejection_reason' => $submission->rejection_reason,

            'applicant' => [
                'name' => $resident?->name ?? $submission->applicant->name,
                // officers see the register entry, but the list view still
                // masks the nik; the full number is on the resident's detail
                // page, where the read is logged (f-06.10).
                'nik' => PersonalData::maskNik($resident?->nik),
                'resident_id' => $resident?->id,
                'family_card_no' => $resident?->family?->maskedFamilyCardNo(),
                'birth_place_date' => $resident === null ? null : trim(sprintf(
                    '%s, %s',
                    (string) $resident->birth_place,
                    $resident->birth_date?->translatedFormat('d F Y') ?? '-',
                ), ', '),
                'occupation' => $resident?->occupation,
                'address' => $resident === null ? null : trim("{$resident->address}, {$resident->rt}", ', '),
                'contact' => $submission->applicant->phone,
                'email' => $submission->applicant->email,
                'linked' => $resident !== null,
            ],

            'fields' => $submission->letterType->fields->map(fn (FormField $field): array => [
                'label' => $field->label,
                'value' => $submission->form_data[$field->key] ?? null,
            ]),

            'attachments' => $submission->attachments->map(fn (Attachment $attachment): array => [
                'id' => $attachment->id,
                'requirement' => $attachment->requirement?->name,
                'required' => $attachment->requirement?->required ?? false,
                'name' => $attachment->original_name,
                'size' => $attachment->humanSize(),
                'image' => $attachment->isImage(),
                'status' => $attachment->verification_status->value,
                'status_label' => $attachment->verification_status->label(),
                'tone' => $attachment->verification_status->tone(),
                'note' => $attachment->note,
            ]),

            'missing_requirements' => $submission->missingRequirements(),

            /*
             * which moves are legal from where this request stands, read
             * straight off the state machine.
             *
             * the screens used to decide this for themselves by comparing
             * status strings, and drifted: "Tolak" was offered unconditionally
             * while the workflow allowed rejection from only two of the three
             * states in the operator's queue, so pressing it on a request that
             * was waiting for a fix threw. deriving the buttons from the same
             * source that enforces them keeps the two from disagreeing again.
             */
            'can' => [
                'start' => $submission->status->canTransitionTo(SubmissionStatus::VerifyingDocuments),
                'forward' => $submission->status->canTransitionTo(SubmissionStatus::AwaitingValidation),
                'revision' => $submission->status->canTransitionTo(SubmissionStatus::NeedsRevision),
                'reject' => $submission->status->canTransitionTo(SubmissionStatus::Rejected),
            ],

            'history' => $submission->history->map(fn (StatusHistory $step): array => [
                'label' => $step->to_status->label(),
                'tone' => $step->to_status->tone(),
                'icon' => $step->to_status->icon(),
                'actor' => $step->actorLabel(),
                'note' => $step->note,
                'time' => $step->created_at?->translatedFormat('d F Y, H:i'),
            ]),

            'document' => $submission->document === null ? null : [
                'letter_no' => $submission->document->letter_no,
                'issued_date' => $submission->document->issued_date->translatedFormat('d F Y'),
                'signer' => $submission->document->signer_position,
            ],
        ];
    }

    /**
     * compact row for the queue table.
     *
     * @return array<string, mixed>
     */
    protected function presentRow(Submission $submission): array
    {
        return [
            'ticket_no' => $submission->ticket_no,
            'type' => $submission->letterType->name,
            'applicant' => $submission->resident?->name ?? $submission->applicant->name,
            'status' => $submission->status->value,
            'status_label' => $submission->status->label(),
            'tone' => $submission->status->tone(),
            'icon' => $submission->status->icon(),
            'channel' => $submission->channel->label(),
            'submitted' => $submission->submitted_at?->translatedFormat('d F Y'),
            'age_days' => $submission->ageInDays(),
            'overdue' => $submission->isOverdue(),
        ];
    }
}
