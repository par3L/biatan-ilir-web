<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\StatisticResource;
use App\Models\VillageStatistic;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * public village statistics (srs f-01.2). every figure carries its source and
 * last-updated date (br-02).
 */
class StatisticController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $statistics = VillageStatistic::query()
            ->public()
            ->when(
                $request->filled('category'),
                fn ($query) => $query->where('category', $request->string('category')->toString()),
            )
            ->orderBy('sort_order')
            ->get();

        return StatisticResource::collection($statistics);
    }
}
