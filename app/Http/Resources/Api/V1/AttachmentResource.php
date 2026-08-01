<?php

declare(strict_types=1);

namespace App\Http\Resources\Api\V1;

use App\Models\Attachment;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Metadata for an uploaded document. The file itself is never inlined — it is
 * streamed through a separate, policy-checked download endpoint (SRS M-05).
 *
 * @mixin Attachment
 */
class AttachmentResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'requirement_id' => $this->requirement_id,
            'requirement' => $this->whenLoaded('requirement', fn () => $this->requirement?->name),
            'original_name' => $this->original_name,
            'mime_type' => $this->mime_type,
            'size' => $this->size,
            'size_label' => $this->humanSize(),
            'is_image' => $this->isImage(),
            'status' => $this->verification_status->value,
            'status_label' => $this->verification_status->label(),
            'note' => $this->note,
            'download_url' => route('api.v1.attachments.download', ['attachment' => $this->id]),
        ];
    }
}
