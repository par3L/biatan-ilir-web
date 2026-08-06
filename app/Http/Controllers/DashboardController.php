<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\AccountStatus;
use App\Enums\ContentType;
use App\Enums\Role;
use App\Enums\SubmissionStatus;
use App\Models\Content;
use App\Models\LetterType;
use App\Models\Resident;
use App\Models\Submission;
use App\Models\User;
use Illuminate\Http\Request;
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

        return Inertia::render('dashboard/Index', [
            'summary' => $user->isStaff()
                ? $this->staffSummary($user)
                : $this->citizenSummary($user),
            'recentSubmissions' => $this->recentSubmissions($user),
            'recentContent' => [],
            'popularServices' => $user->isStaff() ? [] : $this->popularServices(),
            'callToAction' => $this->callToAction($user),
        ]);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function citizenSummary(User $user): array
    {
        $submissions = Submission::where('applicant_id', $user->id);

        return [
            ['label' => 'Total pengajuan', 'value' => (clone $submissions)->count(), 'icon' => 'files'],
            ['label' => 'Sedang diproses', 'value' => (clone $submissions)->withStatus([
                SubmissionStatus::Submitted,
                SubmissionStatus::VerifyingDocuments,
                SubmissionStatus::AwaitingValidation,
            ])->count(), 'icon' => 'clock'],
            ['label' => 'Perlu perbaikan', 'value' => (clone $submissions)->withStatus([
                SubmissionStatus::NeedsRevision,
            ])->count(), 'icon' => 'triangle-alert'],
            ['label' => 'Surat terbit', 'value' => (clone $submissions)->withStatus([
                SubmissionStatus::Issued,
                SubmissionStatus::Archived,
            ])->count(), 'icon' => 'circle-check-big'],
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function staffSummary(User $user): array
    {
        // an official's signing count is scoped to the office they hold, so the
        // card reflects the work that is actually theirs (srs f-08.3).
        $awaitingSignature = Submission::query()->withStatus(SubmissionStatus::validatorQueue());

        if ($user->role === Role::Official && $user->official_position !== null) {
            $awaitingSignature->forPosition($user->official_position);
        }

        return [
            ['label' => 'Antrean verifikasi', 'value' => Submission::query()
                ->withStatus(SubmissionStatus::operatorQueue())->count(), 'icon' => 'inbox'],
            ['label' => 'Menunggu tanda tangan', 'value' => $awaitingSignature->count(), 'icon' => 'pen-line'],
            ['label' => 'Surat terbit bulan ini', 'value' => Submission::query()
                ->withStatus([SubmissionStatus::Issued, SubmissionStatus::Archived])
                ->whereMonth('completed_at', now()->month)
                ->whereYear('completed_at', now()->year)
                ->count(), 'icon' => 'file-check'],
            ['label' => 'Warga terdaftar', 'value' => Resident::count(), 'icon' => 'users'],
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function publikasiSummary(): array
    {
        return [
            ['label' => 'Total konten', 'value' => Content::count(), 'icon' => 'newspaper'],
            ['label' => 'Terpublikasi', 'value' => Content::where('status', 'published')->count(), 'icon' => 'circle-check-big'],
            ['label' => 'Draf', 'value' => Content::where('status', 'draft')->count(), 'icon' => 'pencil'],
            ['label' => 'Berita', 'value' => Content::where('type', ContentType::News->value)->count(), 'icon' => 'megaphone'],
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
                ->get()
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
                ->get()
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
     * @return array<string, string>|null
     */
    private function callToAction(User $user): ?array
    {
        if (! $user->isStaff() && $user->account_status === AccountStatus::PendingVerification) {
            return [
                'tone' => 'review',
                'title' => 'Akun Anda sedang diverifikasi operator kampung',
                'message' => 'Anda sudah dapat menyiapkan draf pengajuan, tetapi belum dapat mengirimkannya. Verifikasi biasanya selesai dalam 1 hari kerja.',
            ];
        }

        if (! $user->isStaff()) {
            $revisions = Submission::where('applicant_id', $user->id)
                ->withStatus([SubmissionStatus::NeedsRevision])
                ->count();

            return $revisions === 0 ? null : [
                'tone' => 'review',
                'title' => "{$revisions} pengajuan menunggu perbaikan dari Anda",
                'message' => 'Buka detail pengajuan untuk melihat berkas mana yang perlu diunggah ulang.',
                'link' => '/submissions?status=needs_revision',
                'link_label' => 'Lihat pengajuan',
            ];
        }

        $overdue = Submission::query()
            ->with('letterType:id,estimated_days')
            ->withStatus(SubmissionStatus::operatorQueue())
            ->get()
            ->filter(fn (Submission $submission): bool => $submission->isOverdue())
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
