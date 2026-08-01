<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\OfficialResource;
use App\Models\VillageOfficial;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * The public village leadership listing (SRS F-02.1, F-02.2).
 *
 * `supervisor_id` lets a client reconstruct the org chart client-side without
 * the API taking a stance on how it should be drawn.
 */
class OfficialController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        $officials = VillageOfficial::query()
            ->active()
            ->orderBy('sort_order')
            ->get();

        return OfficialResource::collection($officials);
    }
}
