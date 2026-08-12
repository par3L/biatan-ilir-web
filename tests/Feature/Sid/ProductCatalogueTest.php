<?php

declare(strict_types=1);

use App\Enums\ContentType;
use App\Models\Content;
use App\Models\User;

/**
 * the product catalogue behind /products (srs f-01.7).
 *
 * products are editorial content, so they share the cms with news and tourism
 * rather than having a second, near-identical editor of their own. what these
 * cases pin is that the shared editor really does cover a product end to end —
 * created, published, listed, edited and removed — and that it is reachable by
 * staff publikasi and the super administrator and by nobody else.
 */
function product(array $attributes = []): Content
{
    return Content::create([
        'type' => ContentType::Product,
        'slug' => 'produk-'.uniqid(),
        'title' => 'Kopi Robusta Biatan',
        'summary' => 'Kopi robusta hasil kebun warga Kampung Biatan Ilir.',
        'body' => 'Ditanam dan diolah oleh kelompok tani setempat.',
        'status' => 'published',
        'published_at' => now(),
        ...$attributes,
    ]);
}

it('lets staff publikasi create a product that appears on the portal', function (): void {
    $editor = User::factory()->publikasi()->create();

    $this->actingAs($editor)
        ->post('/publikasi/content', [
            'type' => 'product',
            'title' => 'Keripik Pisang Biatan',
            'summary' => 'Keripik pisang produksi kelompok usaha kampung.',
            'body' => 'Diolah dari pisang kepok kebun warga.',
            'category' => 'Makanan olahan',
            'status' => 'published',
            'meta' => [
                ['key' => 'Pelaku usaha', 'value' => 'Kelompok Usaha Bersama Melati'],
                ['key' => 'Harga', 'value' => 'Rp 15.000 / bungkus'],
            ],
        ])
        ->assertRedirect('/publikasi/content');

    $created = Content::query()->where('title', 'Keripik Pisang Biatan')->firstOrFail();

    expect($created->type)->toBe(ContentType::Product)
        ->and($created->meta)->toMatchArray(['Pelaku usaha' => 'Kelompok Usaha Bersama Melati']);

    $this->get('/products')
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('portal/Products')
            ->where('products.data', fn ($rows) => collect($rows)
                ->contains(fn (array $row): bool => $row['title'] === 'Keripik Pisang Biatan')));
});

it('lets the super administrator edit and remove a product', function (): void {
    $admin = User::factory()->superAdmin()->create();
    $item = product();

    $this->actingAs($admin)
        ->post("/publikasi/content/{$item->id}", [
            'type' => 'product',
            'title' => 'Kopi Robusta Biatan Ilir',
            'summary' => $item->summary,
            'body' => $item->body,
            'status' => 'published',
        ])
        ->assertRedirect();

    expect($item->fresh()->title)->toBe('Kopi Robusta Biatan Ilir');

    $this->actingAs($admin)
        ->delete("/publikasi/content/{$item->id}")
        ->assertRedirect();

    expect(Content::query()->whereKey($item->id)->exists())->toBeFalse();
});

it('keeps an unpublished product off the portal but visible in the cms', function (): void {
    $editor = User::factory()->publikasi()->create();
    $item = product(['title' => 'Belum Terbit']);

    $this->actingAs($editor)
        ->post("/publikasi/content/{$item->id}/publish")
        ->assertRedirect();

    expect($item->fresh()->status)->toBe('draft');

    $this->get('/products')
        ->assertOk()
        ->assertInertia(fn ($page) => $page->where('products.data', fn ($rows) => collect($rows)
            ->doesntContain(fn (array $row): bool => $row['title'] === 'Belum Terbit')));

    // a draft is still reachable from the editor's own list
    $this->actingAs($editor)
        ->get('/publikasi/content?type=product&status=draft')
        ->assertOk();
});

it('returns 404 for a product url that is still a draft', function (): void {
    $item = product(['slug' => 'draft-produk', 'status' => 'draft', 'published_at' => null]);

    $this->get("/products/{$item->slug}")->assertNotFound();
});

it('keeps the catalogue editor closed to accounts without content rights', function (): void {
    $citizen = User::factory()->citizen()->create();
    $operator = User::factory()->verification()->create();

    foreach ([$citizen, $operator] as $user) {
        $this->actingAs($user)->get('/publikasi/content')->assertForbidden();
        $this->actingAs($user)
            ->post('/publikasi/content', [
                'type' => 'product',
                'title' => 'Sisipan',
                'summary' => 'Ringkasan singkat.',
                'body' => 'Isi.',
                'status' => 'published',
            ])
            ->assertForbidden();
    }
});
