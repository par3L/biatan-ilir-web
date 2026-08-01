<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Read-only view of the audit trail (SRS NF-18).
 */
class AuditController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $log = AuditLog::query()
            ->with('actor:id,name')
            ->when($request->filled('action'), fn ($q) => $q->where('action', 'like', $request->string('action')->toString().'%'))
            ->when($request->filled('entity'), fn ($q) => $q->where('entity', $request->string('entity')->toString()))
            ->when($request->filled('from'), fn ($q) => $q->whereDate('created_at', '>=', $request->date('from')))
            ->when($request->filled('to'), fn ($q) => $q->whereDate('created_at', '<=', $request->date('to')))
            ->latest('created_at')
            ->paginate(30)
            ->withQueryString()
            ->through(fn (AuditLog $row): array => [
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
            ]);

        return Inertia::render('admin/Audit', [
            'log' => $log,
            'actions' => AuditLog::query()->distinct()->orderBy('action')->pluck('action'),
            'entities' => AuditLog::query()->whereNotNull('entity')->distinct()->orderBy('entity')->pluck('entity'),
            'filter' => $request->only(['action', 'entity', 'from', 'to']),
        ]);
    }
}
