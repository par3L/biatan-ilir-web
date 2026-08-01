<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Enums\ContentType;
use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\ContentResource;
use App\Models\Content;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * Public editorial content: news, local products and destinations
 * (SRS F-01.3, F-01.4, F-01.6). Only published items are ever exposed.
 */
class ContentController extends Controller
{
    /**
     * A paginated feed for one content type, newest first, optionally filtered
     * by category.
     */
    public function index(Request $request, ContentType $type): AnonymousResourceCollection
    {
        $content = Content::query()
            ->published()
            ->type($type)
            ->when(
                $request->filled('category'),
                fn ($query) => $query->where('category', $request->string('category')->toString()),
            )
            ->orderByDesc('published_at')
            ->orderBy('sort_order')
            ->paginate(min($request->integer('per_page', 12), 50))
            ->withQueryString();

        return ContentResource::collection($content);
    }

    /**
     * A single published article, product or destination by slug. Drafts must
     * never be reachable by guessing a slug.
     */
    public function show(ContentType $type, Content $content): ContentResource
    {
        abort_unless(
            $content->type === $type
                && $content->status === 'published'
                && ($content->published_at === null || $content->published_at->isPast()),
            404,
        );

        return new ContentResource($content);
    }
}
