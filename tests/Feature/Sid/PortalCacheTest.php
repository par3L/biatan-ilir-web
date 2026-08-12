<?php

declare(strict_types=1);

use App\Enums\OfficialPosition;
use App\Enums\Role;
use App\Models\LetterType;
use App\Models\User;
use App\Models\VillageStatistic;
use App\Support\PortalCache;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;

/**
 * the portal caches its reference data, so the thing that must be guaranteed is
 * that an edit is never stale: writing a statistic or a letter type has to drop
 * the cached copy so the very next visitor sees the change.
 */
uses(RefreshDatabase::class);

it('invalidates the statistics cache when a statistic is saved', function () {
    $this->get('/');
    expect(Cache::has(PortalCache::STATISTICS))->toBeTrue();

    VillageStatistic::create([
        'label' => 'Jumlah RT',
        'value' => '12',
        'source' => 'Data kampung',
        'updated_on' => now(),
        'category' => 'wilayah',
        'public' => true,
        'sort_order' => 99,
    ]);

    expect(Cache::has(PortalCache::STATISTICS))->toBeFalse();
});

it('invalidates the home services cache when a letter type changes', function () {
    $publikasi = User::factory()->create(['role' => Role::Publikasi]);
    $type = LetterType::factory()->create(['active' => true]);

    $this->get('/');
    expect(Cache::has(PortalCache::HOME_SERVICES))->toBeTrue();

    $this->actingAs($publikasi)->post("/publikasi/letter-types/{$type->id}/toggle");

    expect(Cache::has(PortalCache::HOME_SERVICES))->toBeFalse();
});

it('shows a newly published service on the landing page after the cache is warm', function () {
    $publikasi = User::factory()->create(['role' => Role::Publikasi]);

    // warm the cache with the current catalogue
    $this->get('/');

    $this->actingAs($publikasi)->post('/publikasi/letter-types', [
        'code' => 'SKTM',
        'name' => 'Surat Keterangan Tidak Mampu',
        'estimated_days' => 1,
        'fee' => 0,
        'signer_position' => OfficialPosition::VillageHead->value,
        'active' => true,
        'sort_order' => 1,
    ]);

    $this->get('/')->assertInertia(fn ($page) => $page
        ->component('portal/Home')
        ->where('services', fn ($services) => collect($services)->contains('code', 'SKTM')));
});
