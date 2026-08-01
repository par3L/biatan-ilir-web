<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\LetterTypeResource;
use App\Models\LetterType;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * The public service catalogue (SRS F-04.1).
 *
 * Each service lists its requirements, processing time, cost and the office
 * responsible — everything a citizen needs before deciding to apply.
 */
class ServiceController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        $services = LetterType::query()
            ->active()
            ->with('requirements')
            ->orderBy('sort_order')
            ->get();

        return LetterTypeResource::collection($services);
    }

    public function show(LetterType $letterType): LetterTypeResource
    {
        abort_unless($letterType->active, 404);

        $letterType->load(['requirements', 'fields']);

        return new LetterTypeResource($letterType);
    }
}
