<?php

declare(strict_types=1);

namespace App\Http\Resources\Api\V1;

use App\Models\LetterType;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A letter the office can issue (SRS F-04.1).
 *
 * @mixin LetterType
 */
class LetterTypeResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'code' => $this->code,
            'slug' => $this->slug,
            'name' => $this->name,
            'description' => $this->description,
            'legal_basis' => $this->legal_basis,
            'classification_code' => $this->classification_code,
            'estimated_days' => $this->estimated_days,
            'fee' => $this->fee,
            'fee_label' => $this->feeLabel(),
            'responsible_unit' => $this->responsible_unit,
            'icon' => $this->icon,
            // Only expanded on the detail endpoint, where they are eager loaded.
            'requirements' => DocumentRequirementResource::collection($this->whenLoaded('requirements')),
            'fields' => FormFieldResource::collection($this->whenLoaded('fields')),
        ];
    }
}
