<?php

declare(strict_types=1);

namespace App\Http\Controllers\Publikasi;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

/**
 * editing of the portal's landing page by staff publikasi (srs f-01.1).
 *
 * covers everything a visitor sees above and between the data sections: the
 * hero — its heading, standfirst, backdrop image, the two calls to action and
 * the three highlight facts — plus the short introductions that head each
 * section further down.
 *
 * the copy lives in settings rather than in the vue template so the office can
 * change it without a deploy. the portal reads every value with a fallback, so
 * clearing a field returns that piece to its built-in default instead of
 * leaving a hole in the page.
 */
class HomePageController extends Controller
{
    /** where hero images are written on the public disk. */
    private const IMAGE_DIRECTORY = 'hero';

    public function __construct(private readonly AuditLogger $audit) {}

    public function edit(): Response
    {
        $hero = Setting::get('home_hero');
        $sections = Setting::get('home_sections');

        return Inertia::render('publikasi/HomePage', [
            'hero' => [
                'eyebrow' => $hero['eyebrow'] ?? '',
                'headline' => $hero['headline'] ?? '',
                'description' => $hero['description'] ?? '',
                'image' => isset($hero['image']) ? Storage::disk('public')->url($hero['image']) : null,
                'primary_label' => $hero['primary_label'] ?? '',
                'primary_href' => $hero['primary_href'] ?? '',
                'secondary_label' => $hero['secondary_label'] ?? '',
                'secondary_href' => $hero['secondary_href'] ?? '',
                'highlights' => array_values((array) ($hero['highlights'] ?? [])),
            ],
            'sections' => [
                'statistics' => $this->section($sections, 'statistics'),
                'services' => $this->section($sections, 'services'),
                'news' => $this->section($sections, 'news'),
                'potential' => $this->section($sections, 'potential'),
            ],
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'hero.eyebrow' => ['nullable', 'string', 'max:160'],
            'hero.headline' => ['nullable', 'string', 'max:200'],
            'hero.description' => ['nullable', 'string', 'max:1000'],
            'hero.primary_label' => ['nullable', 'string', 'max:60'],
            // internal paths only: an absolute url here would turn the village's
            // own main call to action into an off-site redirect.
            'hero.primary_href' => ['nullable', 'string', 'max:200', 'regex:/^\/[A-Za-z0-9\-\/_]*$/'],
            'hero.secondary_label' => ['nullable', 'string', 'max:60'],
            'hero.secondary_href' => ['nullable', 'string', 'max:200', 'regex:/^\/[A-Za-z0-9\-\/_]*$/'],
            'hero.highlights' => ['array', 'max:4'],
            'hero.highlights.*.label' => ['required', 'string', 'max:60'],
            'hero.highlights.*.value' => ['required', 'string', 'max:200'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'remove_image' => ['boolean'],
            'sections' => ['array'],
            'sections.*.eyebrow' => ['nullable', 'string', 'max:80'],
            'sections.*.title' => ['nullable', 'string', 'max:160'],
            'sections.*.description' => ['nullable', 'string', 'max:600'],
        ], [
            'hero.primary_href.regex' => 'Tautan harus berupa alamat di dalam situs ini, mis. /profile.',
            'hero.secondary_href.regex' => 'Tautan harus berupa alamat di dalam situs ini, mis. /services.',
        ]);

        $current = Setting::get('home_hero');
        $image = $current['image'] ?? null;

        if ($request->boolean('remove_image')) {
            $this->deleteImage($image);
            $image = null;
        }

        if ($request->hasFile('image')) {
            $this->deleteImage($image);
            $stored = $request->file('image')->store(self::IMAGE_DIRECTORY, 'public');
            $image = $stored === false ? $image : $stored;
        }

        Setting::set('home_hero', [
            ...$current,
            'eyebrow' => $data['hero']['eyebrow'] ?? '',
            'headline' => $data['hero']['headline'] ?? '',
            'description' => $data['hero']['description'] ?? '',
            'primary_label' => $data['hero']['primary_label'] ?? '',
            'primary_href' => $data['hero']['primary_href'] ?? '',
            'secondary_label' => $data['hero']['secondary_label'] ?? '',
            'secondary_href' => $data['hero']['secondary_href'] ?? '',
            'highlights' => array_values($data['hero']['highlights'] ?? []),
            'image' => $image,
        ]);

        Setting::set('home_sections', [
            ...Setting::get('home_sections'),
            ...array_map(
                fn (array $section): array => [
                    'eyebrow' => $section['eyebrow'] ?? '',
                    'title' => $section['title'] ?? '',
                    'description' => $section['description'] ?? '',
                ],
                $data['sections'] ?? [],
            ),
        ]);

        $this->audit->log('settings.update', description: 'Halaman depan portal diperbarui oleh Staff Publikasi.');
        $this->toast('Halaman depan diperbarui.');

        return back();
    }

    /**
     * @param  array<string, mixed>  $sections
     * @return array<string, string>
     */
    private function section(array $sections, string $key): array
    {
        $section = (array) ($sections[$key] ?? []);

        return [
            'eyebrow' => $section['eyebrow'] ?? '',
            'title' => $section['title'] ?? '',
            'description' => $section['description'] ?? '',
        ];
    }

    private function deleteImage(?string $path): void
    {
        if ($path !== null && $path !== '' && Storage::disk('public')->exists($path)) {
            Storage::disk('public')->delete($path);
        }
    }
}
