<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\LetterType;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The public service catalogue (SRS F-04.1).
 *
 * Every service states its requirements, processing time, cost — "Gratis" in
 * so many words when nothing is charged — and the office responsible.
 */
class PublicServiceController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('services/Index', [
            'services' => LetterType::query()
                ->active()
                ->with('requirements:id,letter_type_id,name,required')
                ->orderBy('sort_order')
                ->get()
                ->map(fn (LetterType $type): array => [
                    'code' => $type->code,
                    'slug' => $type->slug,
                    'name' => $type->name,
                    'description' => $type->description,
                    'estimated_days' => $type->estimated_days,
                    'fee' => $type->feeLabel(),
                    'icon' => $type->icon,
                    'requirement_count' => $type->requirements->count(),
                ]),
        ]);
    }

    public function show(LetterType $letterType): Response
    {
        abort_unless($letterType->active, 404);

        $letterType->load(['requirements', 'fields']);

        return Inertia::render('services/Detail', [
            'service' => [
                'code' => $letterType->code,
                'slug' => $letterType->slug,
                'name' => $letterType->name,
                'description' => $letterType->description,
                'legal_basis' => $letterType->legal_basis,
                'estimated_days' => $letterType->estimated_days,
                'fee' => $letterType->feeLabel(),
                'unit' => $letterType->responsible_unit,
                'icon' => $letterType->icon,
                'requirements' => $letterType->requirements->map(fn ($req): array => [
                    'name' => $req->name,
                    'note' => $req->note,
                    'required' => $req->required,
                ]),
                'fields' => $letterType->fields->map(fn ($field): array => [
                    'label' => $field->label,
                    'required' => $field->required,
                ]),
            ],
        ]);
    }
}
