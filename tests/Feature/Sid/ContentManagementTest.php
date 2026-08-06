<?php

declare(strict_types=1);

use App\Enums\ContentType;
use App\Models\Content;
use App\Models\Setting;
use App\Models\User;

/**
 * staff publikasi content management (srs f-01.7). a published item reaches the
 * public portal; a draft never does; and only publishing staff may touch it.
 */
it('lets Staff Publikasi create and publish a news item that reaches the portal', function (): void {
    $publikasi = User::factory()->publikasi()->create();

    $this->actingAs($publikasi)
        ->post('/publikasi/content', [
            'type' => 'news',
            'title' => 'Pengumuman kegiatan gotong royong',
            'summary' => 'Warga diajak bergotong royong membersihkan saluran air.',
            'body' => 'Isi lengkap pengumuman kegiatan gotong royong desa.',
            'status' => 'published',
        ])
        ->assertRedirect('/publikasi/content');

    $content = Content::where('title', 'Pengumuman kegiatan gotong royong')->firstOrFail();

    expect($content->status)->toBe('published')
        ->and($content->type)->toBe(ContentType::News)
        ->and($content->slug)->not->toBeEmpty();

    // the public portal serves it.
    $this->get("/news/{$content->slug}")->assertOk();
});

it('keeps a draft off the public portal until it is published', function (): void {
    $publikasi = User::factory()->publikasi()->create();
    $content = Content::factory()->draft()->type(ContentType::News)->create();

    $this->get("/news/{$content->slug}")->assertNotFound();

    $this->actingAs($publikasi)
        ->post("/publikasi/content/{$content->id}/publish")
        ->assertRedirect();

    expect($content->fresh()->status)->toBe('published');
    $this->get("/news/{$content->slug}")->assertOk();
});

it('validates required content fields', function (): void {
    $publikasi = User::factory()->publikasi()->create();

    $this->actingAs($publikasi)
        ->post('/publikasi/content', ['type' => 'news', 'status' => 'draft'])
        ->assertSessionHasErrors(['title', 'summary', 'body']);
});

it('forbids non-publishing roles from the content CMS', function (): void {
    $verification = User::factory()->verification()->create();
    $citizen = User::factory()->citizen()->create();

    $this->actingAs($verification)->get('/publikasi/content')->assertForbidden();
    $this->actingAs($citizen)->get('/publikasi/content')->assertForbidden();
});

it('also lets the super administrator manage content', function (): void {
    $admin = User::factory()->superAdmin()->create();

    $this->actingAs($admin)->get('/publikasi/content')->assertOk();
});

it('lets Staff Publikasi edit the front-page profile copy', function (): void {
    $publikasi = User::factory()->publikasi()->create();

    $this->actingAs($publikasi)
        ->patch('/publikasi/profile', [
            'profile' => [
                'vision' => 'Visi desa yang diperbarui.',
                'mission' => ['Misi pertama', 'Misi kedua'],
            ],
            'identity' => [
                'phone' => '(0554) 000-9999',
            ],
        ])
        ->assertRedirect();

    expect(Setting::get('village_profile')['vision'])
        ->toBe('Visi desa yang diperbarui.');
});
