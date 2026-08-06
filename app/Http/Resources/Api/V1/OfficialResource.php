<?php

declare(strict_types=1);

namespace App\Http\Resources\Api\V1;

use App\Models\VillageOfficial;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * a village officer on the public leadership page. only official service
 * contacts are exposed — never a personal number (srs br-03).
 *
 * @mixin VillageOfficial
 */
class OfficialResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'position' => $this->position,
            'supervisor_id' => $this->supervisor_id,
            'photo' => $this->photo,
            'main_duties' => $this->main_duties,
            'term' => $this->term,
            'office_contact' => $this->office_contact,
            'office_email' => $this->office_email,
        ];
    }
}
