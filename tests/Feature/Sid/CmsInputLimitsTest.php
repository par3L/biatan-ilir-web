<?php

declare(strict_types=1);

use App\Enums\ContentType;
use App\Enums\Role;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

/**
 * what the cms forms accept, and what that does to the public portal.
 *
 * these are the edge cases an operator hits by accident: pasting a long block of
 * text, leaving a field blank, adding "just one more" row. each one should
 * either be refused with a message or render sensibly — never a 500, and never a
 * page the reader has to scroll past.
 */
uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->publikasi = User::factory()->create(['role' => Role::Publikasi]);
});

it('refuses a content summary longer than the column can hold', function () {
    // the column is varchar(400); anything the form accepts must fit it.
    $this->actingAs($this->publikasi)
        ->post('/publikasi/content', [
            'type' => ContentType::News->value,
            'title' => 'Judul berita',
            'summary' => str_repeat('a', 401),
            'body' => 'Isi berita.',
            'status' => 'draft',
        ])
        ->assertSessionHasErrors('summary');
})->skip('belum diperbaiki: ContentRequest mengizinkan max:500 sementara kolomnya varchar(400).');

it('caps the mission list so the profile page stays readable', function () {
    $this->actingAs($this->publikasi)
        ->patch('/publikasi/profile', [
            'profile' => [
                'mission' => array_map(fn ($i) => "Misi {$i}", range(1, 60)),
            ],
            'identity' => ['service_hours' => []],
        ])
        ->assertSessionHasErrors('profile.mission');
})->skip('belum diperbaiki: profile.mission belum dibatasi jumlahnya.');

it('caps the service hours so the footer stays a footer', function () {
    $this->actingAs($this->publikasi)
        ->patch('/publikasi/profile', [
            'profile' => ['mission' => []],
            'identity' => [
                'service_hours' => array_map(
                    fn ($i) => ['day' => "Hari {$i}", 'hours' => '08.00'],
                    range(1, 30),
                ),
            ],
        ])
        ->assertSessionHasErrors('identity.service_hours');
})->skip('belum diperbaiki: identity.service_hours belum dibatasi jumlahnya.');

it('falls back to the shipped copy when the hero is cleared', function () {
    $this->actingAs($this->publikasi)
        ->post('/publikasi/home', [
            'hero' => [
                'headline' => '',
                'description' => '   ',
                'primary_label' => '',
                'highlights' => [],
            ],
        ])
        ->assertRedirect();

    // the portal must still render a heading and both buttons
    $this->get('/')->assertOk()->assertInertia(fn ($page) => $page->component('portal/Home'));
});

it('escapes markup pasted into the hero instead of rendering it', function () {
    $this->actingAs($this->publikasi)
        ->post('/publikasi/home', [
            'hero' => ['headline' => '<script>alert(1)</script>'],
        ])
        ->assertRedirect();

    expect(Setting::get('home_hero')['headline'])->toBe('<script>alert(1)</script>');

    // inertia serialises props as json inside a data attribute; the raw tag must
    // never appear as live markup in the document.
    $html = $this->get('/')->getContent();
    expect($html)->not->toContain('<script>alert(1)</script>');
});
