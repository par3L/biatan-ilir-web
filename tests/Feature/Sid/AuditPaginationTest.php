<?php

declare(strict_types=1);

use App\Models\AuditLog;
use App\Models\User;
use Tests\TestCase;

/**
 * paging the audit trail (srs nf-18).
 *
 * the trail only grows, so it is the one screen guaranteed to outrun a single
 * page. two properties make paging through it trustworthy: the page size cannot
 * be dictated from the query string, and a row cannot drift between pages while
 * an auditor reads them.
 */
/** ask for one page of the log the way the Deferred component does. */
function logPage(User $actor, string $query = ''): array
{
    /** @var TestCase $test */
    $test = test();

    // `withHeaders` sticks to the test instance, so the inertia headers set for
    // the partial request below would still be attached the next time this
    // helper asks for the shell — and the shell would come back as json.
    $test->flushHeaders();

    $shell = $test->actingAs($actor)->get('/admin/audit');
    $shell->assertOk();

    $partial = $test->actingAs($actor)->withHeaders([
        'X-Inertia' => 'true',
        'X-Inertia-Version' => (string) ($shell->viewData('page')['version'] ?? ''),
        'X-Inertia-Partial-Component' => 'admin/Audit',
        'X-Inertia-Partial-Data' => 'log',
    ])->get('/admin/audit'.$query);

    $partial->assertOk();

    return $partial->json('props.log');
}

beforeEach(function (): void {
    $this->admin = User::factory()->superAdmin()->create();
});

it('defers the log so the shell renders before the query runs', function (): void {
    $response = $this->actingAs($this->admin)->get('/admin/audit');

    // the expensive prop is absent from the first response on purpose: the
    // table's skeleton is what the operator sees while it is fetched.
    expect($response->viewData('page')['props'])->not->toHaveKey('log');
});

it('splits the trail into pages of thirty by default', function (): void {
    entries(45);

    $log = logPage($this->admin);

    expect($log['per_page'])->toBe(30)
        ->and($log['total'])->toBe(45)
        ->and($log['data'])->toHaveCount(30);
});

it('lets the operator widen the page to an offered size', function (): void {
    entries(45);

    expect(logPage($this->admin, '?per_page=120')['data'])->toHaveCount(45);
});

it('ignores a page size that was not offered', function (): void {
    entries(45);

    // `per_page` arrives from the query string, so an unbounded value would let
    // anybody ask the server to hydrate the whole trail into one response.
    foreach (['5000', '0', '-1', 'semua', '31'] as $attempt) {
        expect(logPage($this->admin, "?per_page={$attempt}")['per_page'])->toBe(30);
    }
});

it('never shows the same entry on two pages', function (): void {
    // every row shares one timestamp: ordering by time alone leaves the tie for
    // the database to break, and it is free to break it differently per query.
    $at = now()->subDay();

    for ($i = 0; $i < 60; $i++) {
        AuditLog::create([
            'action' => 'probe.event',
            'description' => "baris {$i}",
            'ip' => '127.0.0.1',
            'created_at' => $at,
            'updated_at' => $at,
        ]);
    }

    $first = array_column(logPage($this->admin, '?page=1')['data'], 'id');
    $second = array_column(logPage($this->admin, '?page=2')['data'], 'id');

    expect($first)->toHaveCount(30)
        ->and($second)->toHaveCount(30)
        ->and(array_intersect($first, $second))->toBe([])
        ->and(array_unique([...$first, ...$second]))->toHaveCount(60);
});

it('keeps the filter applied while paging', function (): void {
    entries(40, 'resident.update');
    entries(5, 'export.data');

    $log = logPage($this->admin, '?action=export.data&page=1');

    expect($log['total'])->toBe(5)
        // the filter has to survive into the page links, or page two silently
        // widens back to the whole trail.
        ->and($log['links'][1]['url'])->toContain('action=export.data');
});

it('keeps the trail closed to accounts without audit rights', function (): void {
    $this->actingAs(User::factory()->verification()->create())
        ->get('/admin/audit')
        ->assertForbidden();
});

/** write n audit entries. */
function entries(int $count, string $action = 'probe.event'): void
{
    for ($i = 0; $i < $count; $i++) {
        AuditLog::create([
            'action' => $action,
            'description' => "baris {$i}",
            'ip' => '127.0.0.1',
        ]);
    }
}
