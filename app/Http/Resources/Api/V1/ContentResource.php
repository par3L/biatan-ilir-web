<?php

declare(strict_types=1);

namespace App\Http\Resources\Api\V1;

use App\Models\Content;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Editorial content: news, local products, destinations (SRS F-01.3, F-01.4).
 *
 * The heavy `body`/`gallery` fields only travel on the detail endpoint; the
 * listing keeps to the summary so a feed stays light.
 *
 * @mixin Content
 */
class ContentResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $data = [
            'type' => $this->type->value,
            'slug' => $this->slug,
            'title' => $this->title,
            'summary' => $this->summary,
            'image' => $this->image,
            'category' => $this->category,
            'published_at' => $this->published_at?->toIso8601String(),
            'published_label' => $this->published_at?->translatedFormat('d F Y'),
        ];

        // Body, gallery and meta only travel on the single-item detail
        // endpoint, keeping the listing feed lightweight.
        if ($request->routeIs('api.v1.content.show')) {
            $data['body'] = $this->body;
            $data['gallery'] = $this->gallery ?? [];
            $data['meta'] = $this->meta;
        }

        return $data;
    }
}
