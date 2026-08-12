<?php

declare(strict_types=1);

namespace App\Http\Controllers\Publikasi;

use App\Enums\ContentType;
use App\Http\Controllers\Controller;
use App\Http\Requests\ContentRequest;
use App\Models\Content;
use App\Services\AuditLogger;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

/**
 * the content management screen for staff publikasi (srs f-01.7).
 *
 * covers every editorial type — news, products and tourism — as configurable
 * data. drafts are invisible on the public portal until published, so an item
 * can be prepared in advance and released with a single toggle.
 *
 * cover images live on the public disk (`storage/app/public`, exposed at
 * `/storage`). run `php artisan storage:link` once so uploads are reachable.
 */
class ContentController extends Controller
{
    private const IMAGE_DIRECTORY = 'content';

    public function __construct(private readonly AuditLogger $audit) {}

    public function index(Request $request): Response
    {
        $type = $request->string('type')->toString();
        $status = $request->string('status')->toString();

        return Inertia::render('publikasi/Content', [
            /*
         * deferred: this list is the expensive part of the screen, while the
         * filters and counters around it are cheap. inertia renders the shell
         * first and fetches this on its own straight after, which is what gives
         * the list its skeleton — on first load and on every page or filter
         * change alike. the query lives in a closure so it only runs for that
         * follow-up request.
         */
            'items' => Inertia::defer(fn () => $this->contentPage($request, $type, $status)),
            'types' => $this->typeOptions(),
            'filter' => [
                'type' => $type,
                'status' => $status,
                'search' => $request->string('search')->toString(),
            ],
            'counts' => [
                'total' => Content::count(),
                'published' => Content::where('status', 'published')->count(),
                'draft' => Content::where('status', 'draft')->count(),
            ],
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('publikasi/ContentForm', [
            'content' => null,
            'types' => $this->typeOptions(),
        ]);
    }

    public function store(ContentRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $content = new Content([
            'type' => $data['type'],
            'title' => $data['title'],
            'slug' => $this->uniqueSlug($data['slug'] ?? null, $data['title']),
            'summary' => $data['summary'],
            'body' => $data['body'],
            'category' => $data['category'] ?? null,
            'meta' => $request->metaMap(),
            'author_id' => $request->user()->id,
        ]);

        $this->applyStatus($content, $data['status'], $data['published_at'] ?? null);
        $content->image = $this->storeImage($request->file('image'));
        $content->save();

        $this->audit->log('content.create', $content, "Konten \"{$content->title}\" dibuat.");
        $this->toast('Konten dibuat.');

        return to_route('publikasi.content.index');
    }

    public function edit(Content $content): Response
    {
        return Inertia::render('publikasi/ContentForm', [
            'content' => [
                'id' => $content->id,
                'type' => $content->type->value,
                'title' => $content->title,
                'slug' => $content->slug,
                'summary' => $content->summary,
                'body' => $content->body,
                'category' => $content->category,
                'status' => $content->status,
                'published_at' => $content->published_at?->format('Y-m-d\TH:i'),
                'image' => $content->image,
                // only the flat key/value facts are editable here. structured
                // meta (arrays/objects such as a tourism `facilities` list) is
                // hidden from the simple editor and preserved untouched on save,
                // so editing a product or destination never flattens it.
                'meta' => collect($content->meta ?? [])
                    ->filter(fn (mixed $value): bool => is_scalar($value))
                    ->map(fn (mixed $value, string $key): array => [
                        'key' => $key,
                        'value' => (string) $value,
                    ])
                    ->values()
                    ->all(),
            ],
            'types' => $this->typeOptions(),
        ]);
    }

    public function update(ContentRequest $request, Content $content): RedirectResponse
    {
        $data = $request->validated();

        // merge the edited flat facts over any structured meta we hid from the
        // editor, so richer product/tourism fields survive an edit.
        $mergedMeta = $this->mergeMeta($content->meta, $request->metaMap());

        $content->fill([
            'type' => $data['type'],
            'title' => $data['title'],
            'slug' => $this->uniqueSlug($data['slug'] ?? null, $data['title'], $content),
            'summary' => $data['summary'],
            'body' => $data['body'],
            'category' => $data['category'] ?? null,
            'meta' => $mergedMeta,
        ]);

        $this->applyStatus($content, $data['status'], $data['published_at'] ?? null);

        if ($request->boolean('remove_image') || $request->hasFile('image')) {
            $this->deleteImage($content->image);
            $content->image = $this->storeImage($request->file('image'));
        }

        $content->save();

        $this->audit->log('content.update', $content, "Konten \"{$content->title}\" diperbarui.");
        $this->toast('Perubahan tersimpan.');

        return to_route('publikasi.content.index');
    }

    /**
     * flip an item between published and draft in one click (srs f-01.7).
     */
    public function togglePublish(Content $content): RedirectResponse
    {
        if ($content->status === 'published') {
            $content->forceFill(['status' => 'draft'])->save();
            $this->audit->log('content.unpublish', $content, "Konten \"{$content->title}\" disembunyikan dari portal.");
            $this->toast('Konten disembunyikan dari portal.', 'info');

            return back();
        }

        $content->forceFill([
            'status' => 'published',
            'published_at' => $content->published_at ?? now(),
        ])->save();

        $this->audit->log('content.publish', $content, "Konten \"{$content->title}\" dipublikasikan.");
        $this->toast('Konten dipublikasikan.');

        return back();
    }

    public function destroy(Content $content): RedirectResponse
    {
        $this->deleteImage($content->image);
        $title = $content->title;
        $content->delete();

        $this->audit->log('content.delete', description: "Konten \"{$title}\" dihapus.");
        $this->toast('Konten dihapus.', 'info');

        return to_route('publikasi.content.index');
    }

    /**
     * set status and keep `published_at` consistent: a published item always has
     * a date, a draft never carries a stale one. the value goes through
     * `setAttribute` so the model's datetime cast parses the incoming string.
     */
    private function applyStatus(Content $content, string $status, ?string $publishedAt): void
    {
        if ($status === 'published') {
            $content->status = 'published';
            $content->setAttribute('published_at', $publishedAt ?? $content->published_at ?? now());

            return;
        }

        $content->status = 'draft';
        $content->setAttribute('published_at', $publishedAt);
    }

    /**
     * overlay the editor's flat key/value facts on top of any structured meta
     * (arrays/objects) the simple editor cannot represent, keeping the latter
     * intact. returns null when nothing remains.
     *
     * @param  array<string, mixed>|null  $existing
     * @param  array<string, string>|null  $edited
     * @return array<string, mixed>|null
     */
    private function mergeMeta(?array $existing, ?array $edited): ?array
    {
        $structured = array_filter($existing ?? [], fn (mixed $value): bool => ! is_scalar($value));
        $merged = [...$structured, ...($edited ?? [])];

        return $merged === [] ? null : $merged;
    }

    /**
     * a slug unique across content, derived from the title when none is given.
     */
    private function uniqueSlug(?string $slug, string $title, ?Content $ignore = null): string
    {
        $base = Str::slug($slug !== null && $slug !== '' ? $slug : $title);
        $candidate = $base === '' ? Str::random(8) : $base;
        $suffix = 2;

        while (
            Content::where('slug', $candidate)
                ->when($ignore !== null, fn ($q) => $q->whereKeyNot($ignore->id))
                ->exists()
        ) {
            $candidate = $base.'-'.$suffix++;
        }

        return $candidate;
    }

    /**
     * store a cover image on the public disk and return its public url, or null.
     */
    private function storeImage(?UploadedFile $file): ?string
    {
        if ($file === null) {
            return null;
        }

        $path = $file->store(self::IMAGE_DIRECTORY, 'public');

        return $path === false ? null : Storage::disk('public')->url($path);
    }

    /**
     * remove a previously uploaded cover image. externally-set URLs (not on our
     * public disk) are left untouched.
     */
    private function deleteImage(?string $url): void
    {
        if ($url === null || ! str_contains($url, '/storage/'.self::IMAGE_DIRECTORY.'/')) {
            return;
        }

        $path = Str::after($url, '/storage/');
        Storage::disk('public')->delete($path);
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    private function typeOptions(): array
    {
        return array_map(
            fn (ContentType $type): array => ['value' => $type->value, 'label' => $type->label()],
            ContentType::cases(),
        );
    }

    /**
     * one page of the content list, already presented for the table.
     *
     * a method rather than an inline closure so the return type can be written
     * down: the paginator's value template is invariant, and `through()` swaps
     * each model for an array, so without a declared type phpstan cannot accept
     * the closure's own inferred shape.
     *
     * @return LengthAwarePaginator<int, array<string, mixed>>
     */
    private function contentPage(Request $request, string $type, string $status)
    {
        return Content::query()
            ->when($type !== '' && $type !== 'all', fn ($query) => $query->where('type', $type))
            ->when($status !== '' && $status !== 'all', fn ($query) => $query->where('status', $status))
            ->when($request->filled('search'), function ($query) use ($request): void {
                $search = '%'.$request->string('search')->toString().'%';
                $query->where(fn ($q) => $q->where('title', 'like', $search)->orWhere('summary', 'like', $search));
            })
            ->orderByDesc('updated_at')
            ->paginate(12)
            ->withQueryString()
            ->through($this->presentContentRow(...));
    }

    /**
     * present a content item for the table.
     *
     * @return array<string, mixed>
     */
    private function presentContentRow(Content $content): array
    {
        return [
            'id' => $content->id,
            'type' => $content->type->value,
            'type_label' => $content->type->label(),
            'title' => $content->title,
            'slug' => $content->slug,
            'category' => $content->category,
            'status' => $content->status,
            'published' => $content->status === 'published',
            'image' => $content->image,
            'published_at' => $content->published_at?->translatedFormat('d F Y'),
            'updated' => $content->updated_at?->diffForHumans(),
        ];
    }
}
