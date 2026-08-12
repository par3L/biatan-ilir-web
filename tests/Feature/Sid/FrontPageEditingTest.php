<?php

declare(strict_types=1);

use App\Enums\OfficialPosition;
use App\Enums\Role;
use App\Models\LetterType;
use App\Models\Setting;
use App\Models\Submission;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->publikasi = User::factory()->create(['role' => Role::Publikasi]);
    $this->citizen = User::factory()->create(['role' => Role::Citizen]);
});

it('lets staff publikasi rewrite the hero and shows it on the portal', function () {
    $this->actingAs($this->publikasi)
        ->post('/publikasi/home', [
            'hero' => [
                'headline' => 'Kampung Biatan Ilir menyambut Anda',
                'description' => 'Deskripsi baru dari kantor kampung.',
                'primary_label' => 'Profil kampung',
                'primary_href' => '/profile',
                'secondary_label' => 'Ajukan surat',
                'secondary_href' => '/services',
                'highlights' => [
                    ['label' => 'Luas', 'value' => '120 hektare'],
                ],
            ],
            'sections' => [
                'services' => ['eyebrow' => 'Layanan', 'title' => 'Surat yang tersedia', 'description' => ''],
            ],
        ])
        ->assertRedirect();

    expect(Setting::get('home_hero')['headline'])->toBe('Kampung Biatan Ilir menyambut Anda');

    $this->get('/')->assertInertia(fn ($page) => $page
        ->component('portal/Home')
        ->where('hero.headline', 'Kampung Biatan Ilir menyambut Anda')
        ->where('hero.highlights.0.label', 'Luas')
        ->where('sections.services.title', 'Surat yang tersedia'));
});

it('refuses an off-site link in a hero button', function () {
    $this->actingAs($this->publikasi)
        ->post('/publikasi/home', [
            'hero' => ['primary_href' => 'https://situs-lain.example/phishing'],
        ])
        ->assertSessionHasErrors('hero.primary_href');
});

it('stores and clears the hero image', function () {
    Storage::fake('public');

    $this->actingAs($this->publikasi)
        ->post('/publikasi/home', [
            'hero' => ['headline' => 'Dengan gambar'],
            'image' => UploadedFile::fake()->image('hero.jpg', 1200, 600),
        ])
        ->assertRedirect();

    $stored = Setting::get('home_hero')['image'];
    expect($stored)->not->toBeNull();
    Storage::disk('public')->assertExists($stored);

    $this->actingAs($this->publikasi)
        ->post('/publikasi/home', [
            'hero' => ['headline' => 'Tanpa gambar'],
            'remove_image' => true,
        ])
        ->assertRedirect();

    expect(Setting::get('home_hero')['image'])->toBeNull();
    Storage::disk('public')->assertMissing($stored);
});

it('forbids a citizen from editing the front page or the catalogue', function () {
    $this->actingAs($this->citizen)->get('/publikasi/home')->assertForbidden();
    $this->actingAs($this->citizen)->post('/publikasi/home', [])->assertForbidden();
    $this->actingAs($this->citizen)->get('/publikasi/letter-types')->assertForbidden();
});

it('creates a letter service with its requirements and questions', function () {
    $this->actingAs($this->publikasi)
        ->post('/publikasi/letter-types', [
            'code' => 'SKU',
            'name' => 'Surat Keterangan Usaha',
            'description' => 'Untuk keperluan perizinan usaha mikro.',
            'estimated_days' => 2,
            'fee' => 0,
            'signer_position' => OfficialPosition::VillageHead->value,
            'active' => true,
            'sort_order' => 5,
            'requirements' => [
                ['name' => 'Fotokopi KTP', 'note' => 'Masih berlaku', 'required' => true],
            ],
            'fields' => [
                ['key' => 'nama_usaha', 'label' => 'Nama usaha', 'type' => 'text', 'required' => true, 'hint' => '', 'options' => ''],
                ['key' => 'jenis', 'label' => 'Jenis usaha', 'type' => 'select', 'required' => true, 'hint' => '', 'options' => 'Dagang, Jasa'],
            ],
        ])
        ->assertRedirect('/publikasi/letter-types');

    $type = LetterType::query()->where('code', 'SKU')->firstOrFail();

    // the slug is derived when not supplied, so the office never types a url.
    expect($type->slug)->toBe('surat-keterangan-usaha')
        ->and($type->requirements()->count())->toBe(1)
        ->and($type->fields()->count())->toBe(2)
        ->and($type->fields()->where('key', 'jenis')->value('options'))->toBe(['Dagang', 'Jasa']);

    // and it is immediately offered to citizens
    $this->get('/services')->assertInertia(fn ($page) => $page
        ->component('services/Index')
        ->where('services', fn ($services) => collect($services)->contains('slug', 'surat-keterangan-usaha')));
});

it('hides a service from the portal without deleting it', function () {
    $type = LetterType::factory()->create(['active' => true]);

    $this->actingAs($this->publikasi)
        ->post("/publikasi/letter-types/{$type->id}/toggle")
        ->assertRedirect();

    expect($type->fresh()->active)->toBeFalse();
});

it('refuses to delete a service that citizens have already requested', function () {
    $type = LetterType::factory()->create();
    Submission::factory()->create([
        'letter_type_id' => $type->id,
        'applicant_id' => $this->citizen->id,
    ]);

    $this->actingAs($this->publikasi)
        ->delete("/publikasi/letter-types/{$type->id}")
        ->assertRedirect();

    expect(LetterType::query()->whereKey($type->id)->exists())->toBeTrue();
});

it('deletes a service that has never been requested', function () {
    $type = LetterType::factory()->create();

    $this->actingAs($this->publikasi)
        ->delete("/publikasi/letter-types/{$type->id}")
        ->assertRedirect('/publikasi/letter-types');

    expect(LetterType::query()->whereKey($type->id)->exists())->toBeFalse();
});
