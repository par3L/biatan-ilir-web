<?php

declare(strict_types=1);

namespace App\Http\Resources\Api\V1;

use App\Models\FormField;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * a configurable field on a request form (srs f-04.2).
 *
 * @mixin FormField
 */
class FormFieldResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'key' => $this->key,
            'label' => $this->label,
            'type' => $this->type,
            'required' => $this->required,
            'options' => $this->options,
            'hint' => $this->hint,
        ];
    }
}
