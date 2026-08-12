<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\AccountStatus;
use App\Enums\ContentType;
use App\Enums\OfficialPosition;
use App\Enums\Role;
use App\Enums\SubmissionStatus;
use App\Models\Content;
use App\Models\LetterType;
use App\Models\Resident;
use App\Models\Submission;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

/**
 * role-aware landing page. a citizen (and a ketua rt) sees their own requests;
 * verification and signing staff see the state of the queue; a staff publikasi
 * sees the state of the public content they maintain.
 */
class DashboardController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $user = $request->user();

        // staff publikasi work on content, not submissions, so they get a
        // content-oriented dashboard with no queue data they cannot act on.
        if ($user->role === Role::Publikasi) {
            return Inertia::render('dashboard/Index', [
                'summary' => $this->publikasiSummary(),
                'recentSubmissions' => [],
                'recentContent' => $this->recentContent(),
                'popularServices' => [],
                'callToAction' => $this->publikasiCallToAction(),
            ]);
        }

        // counted once and read twice: the cards and the call to action ask the
        // same question of the same rows.
        $counts = $user->isStaff()
            ? []
            : $this->countByStatus(Submission::where('applicant_id', $user->id));

        return Inertia::render('dashboard/Index', [
            'summary' => $user->isStaff()
                ? $this->staffSummary($user)
                : $this->citizenSummary($counts),
            'recentSubmissions' => $this->recentSubmissions($user),
            'recentContent' => [],
            'popularServices' => $user->isStaff() ? [] : $this->popularServices(),
            'callToAction' => $this->callToAction($user, $counts),
        ]);
    }

    /**
     * @param  array<string, int>  $counts
     * @return array<int, array<string, mixed>>
     */
    private function citizenSummary(array $counts): array
    {
        return [
            ['label' => 'Total pengajuan', 'value' => array_sum($counts), 'icon' => 'files'],
            ['label' => 'Sedang diproses', 'value' => $this->tally($counts, [
                SubmissionStatus::Submitted,
                SubmissionStatus::VerifyingDocuments,
                SubmissionStatus::AwaitingValidation,
            ]), 'icon' => 'clock'],
            ['label' => 'Perlu perbaikan', 'value' => $this->tally($counts, [
                SubmissionStatus::NeedsRevision,
            ]), 'icon' => 'triangle-alert'],
            ['label' => 'Surat terbit', 'value' => $this->tally($counts, [
                SubmissionStatus::Issued,
                SubmissionStatus::Archived,
            ]), 'icon' => 'circle-check-big'],
        ];
    }

    /**
     * how many requests sit in each status, in one pass.
     *
     * every tile on this page is a slice of the same table, and each used to be
     * its own `count(*)`: four round-trips for the cards and a fifth for the
     * call to action, all scanning the same rows. one grouped query answers all
     * of them, and adding a tile no longer adds a query.
     *
     * @param  Builder<Submission>  $query
     * @return array<string, int>
     */
    private function countByStatus(Builder $query): array
    {
        return $query
            ->getQuery()
            ->select('status', DB::raw('count(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status')
            ->map(fn (mixed $total): int => (int) $total)
            ->all();
    }

    /**
     * @param  array<string, int>  $counts
     * @param  list<SubmissionStatus>  $statuses
     */
    private function tally(array $counts, array $statuses): int
    {
        return array_sum(array_map(
            fn (SubmissionStatus $status): int => $counts[$status->value] ?? 0,
            $statuses,
        ));
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function staffSummary(User $user): array
    {
        // the queue tile and the signing tile are two slices of the same table,
        // so one grouped pass answers both. grouping by office as well as
        // status is what lets the signing tile stay scoped to the office this
        // official holds, so the card reflects work that is actually theirs
        // (srs f-08.3).
        $position = $user->role === Role::Official ? $user->official_position : null;

        $rows = Submission::query()
            ->select('status', 'assigned_position', DB::raw('count(*) as total'))
            ->groupBy('status', 'assigned_position')
            ->get();

        $sum = fn (array $statuses, ?OfficialPosition $office = null): int => (int) $rows
            ->filter(fn (Submission $row): bool => in_array($row->status, $statuses, true)
                && ($office === null || $row->assigned_position === $office))
            ->sum('total');

        return [
            ['label' => 'Antrean verifikasi', 'value' => $sum(SubmissionStatus::operatorQueue()), 'icon' => 'inbox'],
            ['label' => 'Menunggu tanda tangan', 'value' => $sum(SubmissionStatus::validatorQueue(), $position), 'icon' => 'pen-line'],
            ['label' => 'Surat terbit bulan ini', 'value' => Submission::query()
                ->withStatus([SubmissionStatus::Issued, SubmissionStatus::Archived])
                ->whereYear('completed_at', now()->year)
                ->whereMonth('completed_at', now()->month)
                ->count(), 'icon' => 'file-check'],
            ['label' => 'Warga terdaftar', 'value' => Resident::count(), 'icon' => 'users'],
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function publikasiSummary(): array
    {
        // one pass over `contents` for all four tiles.
        $tallies = Content::query()
            ->selectRaw(
                'count(*) as total,'
                .' sum(case when status = ? then 1 else 0 end) as published,'
                .' sum(case when status = ? then 1 else 0 end) as draft,'
                .' sum(case when type = ? then 1 else 0 end) as news',
                ['published', 'draft', ContentType::News->value],
            )
            ->first();

        return [
            ['label' => 'Total konten', 'value' => (int) ($tallies->total ?? 0), 'icon' => 'newspaper'],
            ['label' => 'Terpublikasi', 'value' => (int) ($tallies->published ?? 0), 'icon' => 'circle-check-big'],
            ['label' => 'Draf', 'value' => (int) ($tallies->draft ?? 0), 'icon' => 'pencil'],
            ['label' => 'Berita', 'value' => (int) ($tallies->news ?? 0), 'icon' => 'megaphone'],
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function recentContent(): array
    {
        return array_values(
            Content::query()
                ->latest('updated_at')
                ->take(6)
                // only the columns the card needs: the `body` longtext is the
                // bulk of a content row and is never shown here.
                ->get(['id', 'title', 'type', 'status', 'updated_at'])
                ->map(fn (Content $content): array => [
                    'id' => $content->id,
                    'title' => $content->title,
                    'type_label' => $content->type->label(),
                    'status' => $content->status,
                    'published' => $content->status === 'published',
                    'updated' => $content->updated_at?->diffForHumans(),
                ])
                ->all(),
        );
    }

    /**
     * @return array<string, string>|null
     */
    private function publikasiCallToAction(): ?array
    {
        $drafts = Content::where('status', 'draft')->count();

        return $drafts === 0 ? null : [
            'tone' => 'review',
            'title' => "{$drafts} konten masih berstatus draf",
            'message' => 'Konten draf belum tampil di portal publik. Publikasikan bila sudah siap dibaca warga.',
            'link' => '/publikasi/content?status=draft',
            'link_label' => 'Kelola konten',
        ];
    }

    /**
     * @return list<array<string, string|null>>
     */
    private function recentSubmissions(User $user): array
    {
        return array_values(
            Submission::query()
                ->with('letterType:id,name', 'applicant:id,name')
                ->when(
                    ! $user->isStaff(),
                    fn ($query) => $query->where('applicant_id', $user->id),
                )
                ->latest('updated_at')
                ->take(6)
                // the two foreign keys are needed so the eager-loaded relations
                // link; the `form_data` json is skipped as it is never shown here.
                ->get(['id', 'ticket_no', 'letter_type_id', 'applicant_id', 'status', 'updated_at'])
                ->map(fn (Submission $submission): array => [
                    'ticket_no' => $submission->ticket_no,
                    'type' => $submission->letterType->name,
                    'applicant' => $submission->applicant->name,
                    'status' => $submission->status->value,
                    'status_label' => $submission->status->label(),
                    'tone' => $submission->status->tone(),
                    'icon' => $submission->status->icon(),
                    'updated' => $submission->updated_at?->diffForHumans(),
                ])
                ->all(),
        );
    }

    /**
     * a single, clear next action — the thing the person came here to do.
     *
     * @param  array<string, int>  $counts  status tallies already fetched for the cards
     * @return array<string, string>|null
     */
    private function callToAction(User $user, array $counts = []): ?array
    {
        if (! $user->isStaff() && $user->account_status === AccountStatus::PendingVerification) {
            return [
                'tone' => 'review',
                'title' => 'Akun Anda sedang diverifikasi operator kampung',
                'message' => 'Anda sudah dapat menyiapkan draf pengajuan, tetapi belum dapat mengirimkannya. Verifikasi biasanya selesai dalam 1 hari kerja.',
            ];
        }

        if (! $user->isStaff()) {
            $revisions = $this->tally($counts, [SubmissionStatus::NeedsRevision]);

            return $revisions === 0 ? null : [
                'tone' => 'review',
                'title' => "{$revisions} pengajuan menunggu perbaikan dari Anda",
                'message' => 'Buka detail pengajuan untuk melihat berkas mana yang perlu diunggah ulang.',
                'link' => '/submissions?status=needs_revision',
                'link_label' => 'Lihat pengajuan',
            ];
        }

        /*
         * counted in the database, not in php.
         *
         * this used to hydrate every request in the queue, with its letter
         * type, only to filter them down to a number and throw the models
         * away. that is fine on a demo and quietly gets worse every week the
         * office is open: the cost of the landing page grows with the size of
         * the backlog, which is exactly when staff need it to be fast. the sla
         * comparison is a column-to-column one, so the join does it.
         */
        $overdue = Submission::query()
            ->withStatus(SubmissionStatus::operatorQueue())
            ->whereNotNull('submissions.submitted_at')
            ->join('letter_types', 'letter_types.id', '=', 'submissions.letter_type_id')
            ->whereRaw('datediff(?, submissions.submitted_at) > letter_types.estimated_days', [now()])
            ->count();

        return $overdue === 0 ? null : [
            'tone' => 'review',
            'title' => "{$overdue} pengajuan melewati batas waktu layanan",
            'message' => 'Standar layanan kampung adalah verifikasi maksimal 1 hari kerja dan total 3 hari kerja.',
            'link' => '/staff/queue',
            'link_label' => 'Buka antrean',
        ];
    }

    /**
     * @return list<array<string, string|int>>
     */
    private function popularServices(): array
    {
        return array_values(
            LetterType::query()
                ->active()
                ->withCount('submissions')
                ->orderByDesc('submissions_count')
                ->orderBy('sort_order')
                ->take(4)
                ->get()
                ->map(fn (LetterType $type): array => [
                    'slug' => $type->slug,
                    'name' => $type->name,
                    'description' => $type->description,
                    'icon' => $type->icon,
                    'estimated_days' => $type->estimated_days,
                    'fee' => $type->feeLabel(),
                ])
                ->all(),
        );
    }
}
