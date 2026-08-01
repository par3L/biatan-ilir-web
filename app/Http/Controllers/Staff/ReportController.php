<?php

declare(strict_types=1);

namespace App\Http\Controllers\Staff;

use App\Enums\SubmissionStatus;
use App\Http\Controllers\Controller;
use App\Models\Submission;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Service statistics: volume per type, average processing time and rejection
 * rate (SRS F-07.9).
 */
class ReportController extends Controller
{
    public function index(Request $request): Response
    {
        $from = $request->date('from') ?? Carbon::now()->startOfYear();
        $to = $request->date('to') ?? Carbon::now()->endOfDay();

        $submissions = Submission::query()
            ->with('letterType:id,name')
            ->whereBetween('created_at', [$from, $to])
            ->get();

        $completed = $submissions->filter(
            fn (Submission $item): bool => $item->submitted_at !== null && $item->completed_at !== null,
        );

        return Inertia::render('staff/Reports', [
            'period' => [
                'from' => $from->toDateString(),
                'to' => $to->toDateString(),
                'label' => $from->translatedFormat('d F Y').' – '.$to->translatedFormat('d F Y'),
            ],
            'summary' => [
                [
                    'label' => 'Total pengajuan',
                    'value' => (string) $submissions->count(),
                    'unit' => 'pengajuan',
                ],
                [
                    'label' => 'Surat terbit',
                    'value' => (string) $submissions->whereIn('status', [SubmissionStatus::Issued, SubmissionStatus::Archived])->count(),
                    'unit' => 'surat',
                ],
                [
                    'label' => 'Rata-rata waktu proses',
                    'value' => $completed->isEmpty()
                        ? '—'
                        : number_format($completed->avg(
                            fn (Submission $item): float => (float) $item->submitted_at->diffInHours($item->completed_at) / 24,
                        ), 1, ',', '.'),
                    'unit' => 'hari',
                ],
                [
                    'label' => 'Tingkat penolakan',
                    'value' => $submissions->isEmpty()
                        ? '0'
                        : number_format(
                            $submissions->where('status', SubmissionStatus::Rejected)->count() / $submissions->count() * 100,
                            1,
                            ',',
                            '.',
                        ),
                    'unit' => '%',
                ],
            ],
            'byType' => $submissions
                ->groupBy(fn (Submission $item): string => $item->letterType->name)
                ->map(fn ($group, string $name): array => [
                    'type' => $name,
                    'total' => $group->count(),
                    'issued' => $group->whereIn('status', [SubmissionStatus::Issued, SubmissionStatus::Archived])->count(),
                    'rejected' => $group->where('status', SubmissionStatus::Rejected)->count(),
                ])
                ->sortByDesc('total')
                ->values(),
            'byStatus' => collect(SubmissionStatus::cases())
                ->map(fn (SubmissionStatus $status): array => [
                    'label' => $status->label(),
                    'tone' => $status->tone(),
                    'icon' => $status->icon(),
                    'total' => $submissions->where('status', $status)->count(),
                ])
                ->filter(fn (array $row): bool => $row['total'] > 0)
                ->values(),
            'byMonth' => $this->byMonth($submissions),
        ]);
    }

    /**
     * @param  Collection<int, Submission>  $submissions
     * @return list<array<string, mixed>>
     */
    private function byMonth($submissions): array
    {
        return array_values(
            $submissions
                ->groupBy(fn (Submission $item): string => $item->created_at?->format('Y-m') ?? '')
                ->map(fn ($group, string $month): array => [
                    'month' => $month === '' ? '—' : Carbon::createFromFormat('Y-m', $month)->translatedFormat('M Y'),
                    'total' => $group->count(),
                ])
                ->sortKeys()
                ->all(),
        );
    }
}
