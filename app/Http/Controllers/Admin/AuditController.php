<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * read-only view of the audit trail (srs nf-18).
 */
class AuditController extends Controller
{
    /**
     * page sizes the operator may pick from.
     *
     * an allow-list rather than a free number: `per_page` comes straight off
     * the query string, and an unbounded one would let anybody ask the server
     * to hydrate the entire trail in a single response.
     */
    private const PAGE_SIZES = [30, 60, 120];

    public function __invoke(Request $request): Response
    {
        return Inertia::render('admin/Audit', [
            /*
             * deferred: the log is the expensive part of this screen while the
             * filters beside it are cheap. inertia renders the shell first and
             * fetches this on its own straight after, which is what gives the
             * table its skeleton — on first load and on every page or filter
             * change alike.
             */
            'log' => Inertia::defer(fn () => $this->logPage($request)),
            'actions' => AuditLog::query()->distinct()->orderBy('action')->pluck('action'),
            'entities' => AuditLog::query()->whereNotNull('entity')->distinct()->orderBy('entity')->pluck('entity'),
            'filter' => $request->only(['action', 'entity', 'from', 'to', 'per_page']),
            'pageSizes' => self::PAGE_SIZES,
        ]);
    }

    /**
     * the requested page size, clamped to the allow-list.
     */
    private function perPage(Request $request): int
    {
        $requested = $request->integer('per_page');

        return in_array($requested, self::PAGE_SIZES, true) ? $requested : self::PAGE_SIZES[0];
    }

    /**
     * one page of the audit log, already presented for the table.
     *
     * a method rather than an inline closure so the return type can be written
     * down: the paginator's value template is invariant, and `through()` swaps
     * each model for an array, so without a declared type phpstan cannot accept
     * the closure's own inferred shape.
     *
     * @return LengthAwarePaginator<int, array<string, mixed>>
     */
    private function logPage(Request $request)
    {
        return AuditLog::query()
            ->with('actor:id,name')
            ->when($request->filled('action'), fn ($q) => $q->where('action', 'like', $request->string('action')->toString().'%'))
            ->when($request->filled('entity'), fn ($q) => $q->where('entity', $request->string('entity')->toString()))
            ->when($request->filled('from'), fn ($q) => $q->whereDate('created_at', '>=', $request->date('from')))
            ->when($request->filled('to'), fn ($q) => $q->whereDate('created_at', '<=', $request->date('to')))
            // ordered by id as well as time: audit entries written inside the
            // same second would otherwise come back in an order the database
            // is free to change between requests, which makes a row drift
            // across page boundaries as the operator pages through.
            ->latest('created_at')
            ->latest('id')
            ->paginate($this->perPage($request))
            ->withQueryString()
            ->through($this->presentLogRow(...));
    }

    /**
     * present an audit entry for the table.
     *
     * @return array<string, mixed>
     */
    private function presentLogRow(AuditLog $row): array
    {
        return [
            'id' => $row->id,
            'time' => $row->created_at?->translatedFormat('d F Y, H:i:s'),
            'actor' => $row->actor_name ?? 'Sistem',
            'role' => $row->actor_role,
            'action' => $row->action,
            'entity' => $row->entity,
            'entity_id' => $row->entity_id,
            'description' => $row->description,
            'ip' => $row->ip,
            'old_values' => $row->old_values,
            'new_values' => $row->new_values,
        ];
    }
}
