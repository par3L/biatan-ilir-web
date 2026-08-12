<?php

declare(strict_types=1);

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\IssuedDocument;
use App\Models\LetterType;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * the archive of issued letters and the outgoing-letter register
 * (srs m-07 — f-07.1, f-07.2, f-07.6).
 */
class ArchiveController extends Controller
{
    public function index(Request $request): Response
    {
        $archive = fn () => IssuedDocument::query()
            ->with('submission.letterType:id,name,code', 'submission.resident:id,name', 'submission.applicant:id,name')
            ->when(
                $request->filled('search'),
                fn ($query) => $query->where(function ($q) use ($request): void {
                    $search = '%'.$request->string('search')->toString().'%';
                    $q->where('letter_no', 'like', $search)
                        ->orWhereHas('submission.resident', fn ($r) => $r->where('name', 'like', $search))
                        ->orWhereHas('submission', fn ($s) => $s->where('ticket_no', 'like', $search));
                }),
            )
            ->when(
                $request->filled('type'),
                fn ($query) => $query->whereHas(
                    'submission.letterType',
                    fn ($q) => $q->where('slug', $request->string('type')->toString()),
                ),
            )
            ->when($request->filled('from'), fn ($q) => $q->whereDate('issued_date', '>=', $request->date('from')))
            ->when($request->filled('to'), fn ($q) => $q->whereDate('issued_date', '<=', $request->date('to')))
            ->when($request->filled('year'), fn ($q) => $q->where('year', $request->integer('year')))
            ->orderByDesc('issued_date')
            ->orderByDesc('sequence')
            ->paginate(20)
            ->withQueryString()
            ->through(fn (IssuedDocument $document): array => [
                'letter_no' => $document->letter_no,
                'ticket_no' => $document->submission->ticket_no,
                'type' => $document->submission->letterType->name,
                'classification' => $document->classification_code,
                'applicant' => $document->submission->resident?->name ?? $document->submission->applicant->name,
                'signer' => $document->signer_position,
                'issued_date' => $document->issued_date->translatedFormat('d F Y'),
                'valid' => $document->isValid(),
                'status' => $document->validity_status,
            ]);

        return Inertia::render('staff/Archive', [
            /*
         * deferred: this list is the expensive part of the screen, while the
         * filters and counters around it are cheap. inertia renders the shell
         * first and fetches this on its own straight after, which is what gives
         * the list its skeleton — on first load and on every page or filter
         * change alike. the query lives in a closure so it only runs for that
         * follow-up request.
         */
            'archive' => Inertia::defer($archive),
            'types' => LetterType::query()->orderBy('sort_order')->get(['slug', 'name']),
            'years' => IssuedDocument::query()
                ->distinct()
                ->orderByDesc('year')
                ->pluck('year'),
            'filter' => $request->only(['search', 'type', 'from', 'to', 'year']),
            'summary' => [
                'total' => IssuedDocument::count(),
                'this_year' => IssuedDocument::where('year', now()->year)->count(),
                'valid' => IssuedDocument::query()->valid()->count(),
            ],
        ]);
    }
}
