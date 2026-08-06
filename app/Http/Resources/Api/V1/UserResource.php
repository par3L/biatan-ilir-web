<?php

declare(strict_types=1);

namespace App\Http\Resources\Api\V1;

use App\Models\User;
use App\Support\PersonalData;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * the authenticated citizen's own profile. the nik is masked and never returned
 * in full over the api (srs §5.3, data minimisation).
 *
 * @mixin User
 */
class UserResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'role' => $this->role->value,
            'role_label' => $this->role->label(),
            'account_status' => $this->account_status->value,
            'account_status_label' => $this->account_status->label(),
            'active' => $this->isActive(),
            'phone' => $this->phone,
            'nik_masked' => $this->nik === null ? null : PersonalData::maskNik($this->nik),
            'linked_resident' => $this->resident_id !== null,
            'email_verified' => $this->email_verified_at !== null,
        ];
    }
}
