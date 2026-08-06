<?php

declare(strict_types=1);

namespace App\Http\Resources\Api\V1;

use App\Models\VillageStatistic;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * a published statistic. its source and last-updated date always travel with
 * it — a number without provenance is not published (srs br-02).
 *
 * @mixin VillageStatistic
 */
class StatisticResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'label' => $this->label,
            'value' => $this->value,
            'unit' => $this->unit,
            'delta' => $this->delta,
            'category' => $this->category,
            'source' => $this->source,
            'updated_on' => $this->updated_on->toDateString(),
            'updated_label' => $this->updated_on->translatedFormat('d F Y'),
        ];
    }
}
