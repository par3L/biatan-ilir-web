<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\ContentType;
use App\Models\Content;
use App\Models\LetterType;
use App\Models\Setting;
use App\Models\VillageOfficial;
use App\Models\VillageStatistic;
use App\Support\PortalCache;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

/**
 * the public village profile (srs m-01, m-02).
 *
 * everything here is readable without an account and contains no personal data
 * (srs b-05, §5.3).
 */
class PortalController extends Controller
{
    public function home(): Response
    {
        $hero = Setting::get('home_hero');

        return Inertia::render('portal/Home', [
            // editable from the dashboard (publikasi/home). the image is turned
            // into a url here so the page never has to know about disks.
            'hero' => [
                ...$hero,
                'image' => isset($hero['image']) && $hero['image'] !== ''
                    ? Storage::disk('public')->url($hero['image'])
                    : null,
            ],
            'sections' => Setting::get('home_sections'),
            'profile' => Setting::get('village_profile'),
            'statistics' => $this->statistics()->take(4)->values(),
            'services' => $this->homeServices(),
            'news' => $this->contentSummaries(ContentType::News, 3),
            'tourism' => $this->contentSummaries(ContentType::Tourism, 3),
            'products' => $this->contentSummaries(ContentType::Product, 4),
        ]);
    }

    public function profile(): Response
    {
        return Inertia::render('portal/Profile', [
            'profile' => Setting::get('village_profile'),
            'location' => Setting::get('village_location'),
            'statistics' => $this->statistics(),
        ]);
    }

    public function location(): Response
    {
        return Inertia::render('portal/Location', [
            'location' => Setting::get('village_location'),
            'statistics' => $this->statistics()
                ->where('category', 'wilayah')
                ->values(),
        ]);
    }

    public function structure(): Response
    {
        $officials = VillageOfficial::query()
            ->active()
            ->orderBy('sort_order')
            ->get(['id', 'name', 'position', 'supervisor_id', 'photo', 'main_duties', 'term', 'office_contact', 'office_email']);

        return Inertia::render('portal/Structure', [
            'officials' => $officials,
            'contact' => Setting::get('village_identity'),
        ]);
    }

    public function products(Request $request): Response
    {
        return Inertia::render('portal/Products', [
            'products' => $this->contentList(ContentType::Product, $request),
            'categories' => $this->categories(ContentType::Product),
            'filter' => ['category' => $request->string('category')->toString()],
        ]);
    }

    public function productDetail(Content $content): Response
    {
        return Inertia::render('portal/ProductDetail', [
            'product' => $this->publishedContent($content, ContentType::Product),
            'others' => $this->contentSummaries(ContentType::Product, 3, except: $content->id),
        ]);
    }

    public function tourism(Request $request): Response
    {
        return Inertia::render('portal/Tourism', [
            'tourism' => $this->contentList(ContentType::Tourism, $request),
            'categories' => $this->categories(ContentType::Tourism),
            'filter' => ['category' => $request->string('category')->toString()],
        ]);
    }

    public function tourismDetail(Content $content): Response
    {
        return Inertia::render('portal/TourismDetail', [
            'destination' => $this->publishedContent($content, ContentType::Tourism),
            'others' => $this->contentSummaries(ContentType::Tourism, 2, except: $content->id),
        ]);
    }

    public function news(Request $request): Response
    {
        $news = Content::query()
            ->published()
            ->type(ContentType::News)
            ->when(
                $request->filled('search'),
                fn ($query) => $query->where(function ($q) use ($request): void {
                    $search = '%'.$request->string('search')->toString().'%';
                    $q->where('title', 'like', $search)->orWhere('summary', 'like', $search);
                }),
            )
            ->latest('published_at')
            ->paginate(9)
            ->withQueryString();

        return Inertia::render('portal/News', [
            'news' => $news,
            'filter' => ['search' => $request->string('search')->toString()],
        ]);
    }

    public function newsDetail(Content $content): Response
    {
        return Inertia::render('portal/NewsDetail', [
            'article' => $this->publishedContent($content, ContentType::News),
            'others' => $this->contentSummaries(ContentType::News, 3, except: $content->id),
        ]);
    }

    /**
     * published content of the expected type, or a 404. drafts must never be
     * reachable by guessing a slug.
     */
    private function publishedContent(Content $content, ContentType $type): Content
    {
        abort_unless(
            $content->type === $type
                && $content->status === 'published'
                && ($content->published_at === null || $content->published_at->isPast()),
            404,
        );

        return $content;
    }

    /**
     * @return LengthAwarePaginator<int, Content>
     */
    private function contentList(ContentType $type, Request $request)
    {
        return Content::query()
            ->published()
            ->type($type)
            ->when(
                $request->filled('category'),
                fn ($query) => $query->where('category', $request->string('category')->toString()),
            )
            ->orderBy('sort_order')
            ->paginate(9)
            ->withQueryString();
    }

    /**
     * compact content cards for the portal, newest first.
     *
     * @return list<array<string, string|null>>
     */
    private function contentSummaries(ContentType $type, int $count, ?int $except = null): array
    {
        return array_values(
            Content::query()
                ->published()
                ->type($type)
                ->when($except !== null, fn ($query) => $query->whereKeyNot($except))
                ->orderByDesc('published_at')
                ->orderBy('sort_order')
                ->take($count)
                ->get(['id', 'type', 'slug', 'title', 'summary', 'image', 'category', 'published_at'])
                ->map(fn (Content $content): array => [
                    'slug' => $content->slug,
                    'title' => $content->title,
                    'summary' => $content->summary,
                    'image' => $content->image,
                    'category' => $content->category,
                    'date' => $content->published_at?->translatedFormat('d F Y'),
                ])
                ->all(),
        );
    }

    /**
     * @return list<string>
     */
    private function categories(ContentType $type): array
    {
        return array_values(
            Content::query()
                ->published()
                ->type($type)
                ->whereNotNull('category')
                ->distinct()
                ->orderBy('category')
                ->pluck('category')
                ->all(),
        );
    }

    /**
     * statistics always travel with their source and last-updated date (br-02).
     *
     * kept as a collection because callers filter and slice it. the value type
     * is `mixed` rather than the exact array shape: PHPStan's collection is
     * invariant, so a shaped generic here trips a false covariance error.
     *
     * @return Collection<int, mixed>
     */
    private function statistics(): Collection
    {
        // cached: read on every portal visit, edited only from the dashboard.
        // PortalCache invalidates the key when a statistic is saved.
        $rows = PortalCache::remember(
            PortalCache::STATISTICS,
            fn (): array => VillageStatistic::query()
                ->public()
                ->orderBy('sort_order')
                ->get()
                ->map(fn (VillageStatistic $stat): array => [
                    'label' => $stat->label,
                    'value' => $stat->value,
                    'unit' => $stat->unit,
                    'delta' => $stat->delta,
                    'source' => $stat->source,
                    'category' => $stat->category,
                    'updated' => $stat->updated_on->translatedFormat('d F Y'),
                ])
                ->all(),
        );

        return collect($rows);
    }

    /**
     * the six services shown on the landing page, cached.
     *
     * @return array<int, array<string, mixed>>
     */
    private function homeServices(): array
    {
        return PortalCache::remember(
            PortalCache::HOME_SERVICES,
            fn (): array => LetterType::query()
                ->active()
                ->orderBy('sort_order')
                ->take(6)
                ->get(['id', 'code', 'slug', 'name', 'description', 'estimated_days', 'fee', 'icon'])
                ->map(fn (LetterType $type): array => [
                    ...$type->only(['code', 'slug', 'name', 'description', 'estimated_days', 'icon']),
                    'fee' => $type->feeLabel(),
                ])
                ->all(),
        );
    }
}
