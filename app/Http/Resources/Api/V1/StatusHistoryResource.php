<?php

declare(strict_types=1);

namespace App\Http\Resources\Api\V1;

use App\Models\StatusHistory;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * one step on a request's timeline. the acting role is named, never the officer
 * personally (srs §4 — request timeline).
 *
 * @mixin StatusHistory
 */
class StatusHistoryResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'status' => $this->to_status->value,
            'status_label' => $this->to_status->label(),
            'actor' => $this->actorLabel(),
            'note' => $this->note,
            'created_at' => $this->created_at?->toIso8601String(),
            'created_label' => $this->created_at?->translatedFormat('d F Y, H:i'),
        ];
    }
}
