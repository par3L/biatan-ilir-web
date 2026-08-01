<?php

namespace App\Http\Middleware;

use App\Enums\SubmissionStatus;
use App\Models\Setting;
use App\Models\Submission;
use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $user = $request->user();

        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'auth' => [
                'user' => $user,
                'permissions' => $this->permissions($user),
            ],
            // Office identity drives the header, footer and letterhead, and is
            // cached so public pages stay within the LCP budget (NF-01).
            'village' => fn (): array => Setting::get('village_identity'),
            'queue' => fn (): array => $this->queueCounts($user),
            'sidebarOpen' => ! $request->hasCookie('sidebar_state') || $request->cookie('sidebar_state') === 'true',
        ];
    }

    /**
     * A compact permission summary so the client can hide actions the server
     * would refuse anyway. The server remains the authority.
     *
     * @return array<string, bool|string>|null
     */
    private function permissions(?User $user): ?array
    {
        if ($user === null) {
            return null;
        }

        return [
            'role' => $user->role->value,
            'roleLabel' => $user->role->label(),
            'staff' => $user->isStaff(),
            'accountActive' => $user->isActive(),
            'manageResidents' => $user->role->canManageResidents(),
            'manageContent' => $user->role->canManageContent(),
            'manageUsers' => $user->role->canManageUsers(),
            'assignRt' => $user->role->canAssignRt(),
            'verify' => $user->role->canVerify(),
            'validate' => $user->role->canValidate(),
            'viewAudit' => $user->role->canViewAudit(),
            'rtLeader' => $user->role->isRtLeader(),
        ];
    }

    /**
     * Outstanding work counts for the dashboard sidebar badges. Each staff role
     * only receives the counts relevant to it — an official sees the queue for
     * the office they hold, not every pending signature.
     *
     * @return array<string, int>
     */
    private function queueCounts(?User $user): array
    {
        if ($user === null || ! $user->isStaff()) {
            return [];
        }

        $counts = [];

        if ($user->role->canVerify()) {
            $counts['verification'] = Submission::query()
                ->withStatus(SubmissionStatus::operatorQueue())
                ->count();
        }

        if ($user->role->canValidate() && $user->official_position !== null) {
            $counts['validation'] = Submission::query()
                ->withStatus(SubmissionStatus::validatorQueue())
                ->forPosition($user->official_position)
                ->count();
        }

        return $counts;
    }
}
