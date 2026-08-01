<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\JsonResponse;

/**
 * The village profile: identity, narrative profile and location (SRS M-01).
 *
 * These are operator-editable settings with no personal data, so they are
 * served as their stored key/value shape without a dedicated resource.
 */
class VillageController extends Controller
{
    public function show(): JsonResponse
    {
        return response()->json([
            'data' => [
                'identity' => Setting::get('village_identity'),
                'profile' => Setting::get('village_profile'),
                'location' => Setting::get('village_location'),
            ],
        ]);
    }
}
