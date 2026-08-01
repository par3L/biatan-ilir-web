<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\ContentType;
use Database\Factories\ContentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Editorial content for the public portal: news, local products and
 * destinations (SRS F-01.3, F-01.4, F-01.6).
 *
 * @property int $id
 * @property ContentType $type
 * @property string $slug
 * @property string $title
 * @property string $summary
 * @property string $body
 * @property string|null $image
 * @property array<int, string>|null $gallery
 * @property array<string, mixed>|null $meta
 * @property string|null $category
 * @property string $status
 * @property int|null $author_id
 * @property Carbon|null $published_at
 * @property int $sort_order
 */
#[Table('contents')]
#[Fillable([
    'type', 'slug', 'title', 'summary', 'body', 'image', 'gallery', 'meta',
    'category', 'status', 'author_id', 'published_at', 'sort_order',
])]
class Content extends Model
{
    /** @use HasFactory<ContentFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => ContentType::class,
            'gallery' => 'array',
            'meta' => 'array',
            'published_at' => 'datetime',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    /**
     * Only published content is ever exposed on the public portal.
     *
     * @param  Builder<$this>  $query
     */
    public function scopePublished(Builder $query): void
    {
        $query->where('status', 'published')
            ->where(function (Builder $q): void {
                $q->whereNull('published_at')->orWhere('published_at', '<=', now());
            });
    }

    /**
     * @param  Builder<$this>  $query
     */
    public function scopeType(Builder $query, ContentType $type): void
    {
        $query->where('type', $type->value);
    }
}
