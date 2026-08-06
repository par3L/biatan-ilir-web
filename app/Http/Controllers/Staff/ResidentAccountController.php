<?php

declare(strict_types=1);

namespace App\Http\Controllers\Staff;

use App\Enums\AccountStatus;
use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\Resident;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * identity verification of citizen registrations (srs f-03.3).
 *
 * the operator matches the registrant against the population register before
 * the account may submit anything (br-05).
 */
class ResidentAccountController extends Controller
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function index(Request $request): Response
    {
        $status = $request->string('status')->toString() ?: AccountStatus::PendingVerification->value;

        // both plain citizens and ketua rt are listed: appointing an rt leader,
        // and dismissing one, both happen from this screen.
        $accounts = User::query()
            ->with('resident:id,name,hamlet,rt')
            ->whereIn('role', [Role::Citizen->value, Role::Rt->value])
            ->when($status !== 'all', fn ($query) => $query->where('account_status', $status))
            ->latest()
            ->paginate(15)
            ->withQueryString()
            ->through(fn (User $user): array => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'phone' => $user->phone,
                'nik' => $user->maskedNik(),
                'role' => $user->role->value,
                'is_rt' => $user->role === Role::Rt,
                'status' => $user->account_status->value,
                'status_label' => $user->account_status->label(),
                'tone' => $user->account_status->tone(),
                'linked' => $user->resident_id !== null,
                'resident' => $user->resident?->name,
                // the rt area a leader would oversee, derived from their own
                // register entry. null means they cannot yet lead an rt.
                'rt_area' => $user->resident === null
                    ? null
                    : trim("{$user->resident->rt} {$user->resident->hamlet}"),
                'has_id_card' => $user->id_card_path !== null,
                'registered' => $user->created_at?->translatedFormat('d F Y'),
                // shown so the operator can see whether the nik exists in the
                // register before approving.
                'matches_register' => $user->nik !== null
                    && Resident::query()->nik($user->nik)->exists(),
            ]);

        return Inertia::render('staff/Accounts', [
            'accounts' => $accounts,
            'filter' => ['status' => $status],
            'canAssignRt' => $request->user()->role->canAssignRt(),
            'pendingCount' => User::whereIn('role', [Role::Citizen->value, Role::Rt->value])
                ->where('account_status', AccountStatus::PendingVerification->value)
                ->count(),
        ]);
    }

    /**
     * approve, linking the account to its register entry.
     */
    public function verify(Request $request, User $user): RedirectResponse
    {
        $this->ensureCitizenAccount($user);

        $resident = $user->nik === null ? null : Resident::query()->nik($user->nik)->first();

        if ($resident === null) {
            return back()->withErrors([
                'account' => 'NIK pendaftar tidak ditemukan pada data kependudukan kampung. Tambahkan data warga terlebih dahulu, atau tolak pendaftaran dengan alasan.',
            ]);
        }

        $user->forceFill([
            'account_status' => AccountStatus::Active,
            'resident_id' => $resident->id,
            'verified_by' => $request->user()->id,
            'verified_at' => now(),
            'rejection_reason' => null,
        ])->save();

        $this->audit->log(
            action: 'account.verify',
            entity: $user,
            description: "Akun {$user->email} diverifikasi dan dicocokkan dengan data warga {$resident->name}.",
            newValues: ['account_status' => AccountStatus::Active->value],
        );

        $this->toast("Akun {$user->name} diaktifkan.");

        return back();
    }

    public function reject(Request $request, User $user): RedirectResponse
    {
        $this->ensureCitizenAccount($user);

        $data = $request->validate([
            'reason' => ['required', 'string', 'min:20', 'max:255'],
        ], [
            'reason.min' => 'Jelaskan minimal 20 karakter agar pendaftar tahu apa yang harus diperbaiki.',
        ]);

        $user->forceFill([
            'account_status' => AccountStatus::Rejected,
            'rejection_reason' => $data['reason'],
            'verified_by' => $request->user()->id,
            'verified_at' => now(),
        ])->save();

        $this->audit->log(
            action: 'account.reject',
            entity: $user,
            description: "Pendaftaran {$user->email} ditolak. Alasan: {$data['reason']}",
        );

        $this->toast('Pendaftaran ditolak.', 'info');

        return back();
    }

    /**
     * appoint a citizen as ketua rt, or dismiss one back to a plain citizen
     * (srs §3.1). the rt scope is derived from the account's own register entry,
     * so an unlinked account — or one whose resident has no rt — cannot lead.
     */
    public function toggleRtRole(Request $request, User $user): RedirectResponse
    {
        abort_unless($request->user()->role->canAssignRt(), 403);
        abort_unless(
            in_array($user->role, [Role::Citizen, Role::Rt], true),
            403,
            'Peran Ketua RT hanya dapat diberikan kepada akun warga.',
        );

        $user->loadMissing('resident');

        if ($user->role === Role::Citizen) {
            // an rt leader holds elevated read access to their rt's residents,
            // so only a verified (active) account may be appointed.
            if (! $user->isActive()) {
                return back()->withErrors([
                    'rt' => 'Hanya akun warga yang sudah terverifikasi yang dapat menjadi Ketua RT.',
                ]);
            }

            if ($user->resident === null || $user->resident->rt === null || $user->resident->rt === '') {
                return back()->withErrors([
                    'rt' => 'Akun harus tertaut ke data warga yang memiliki RT sebelum dapat menjadi Ketua RT.',
                ]);
            }

            $user->forceFill(['role' => Role::Rt])->save();
            $this->audit->log(
                action: 'account.rt_grant',
                entity: $user,
                description: "Akun {$user->email} ditetapkan sebagai Ketua RT untuk {$user->resident->rt} {$user->resident->hamlet}.",
                oldValues: ['role' => Role::Citizen->value],
                newValues: ['role' => Role::Rt->value],
            );
            $this->toast("{$user->name} ditetapkan sebagai Ketua RT.");

            return back();
        }

        $user->forceFill(['role' => Role::Citizen])->save();
        $this->audit->log(
            action: 'account.rt_revoke',
            entity: $user,
            description: "Peran Ketua RT dicabut dari {$user->email}.",
            oldValues: ['role' => Role::Rt->value],
            newValues: ['role' => Role::Citizen->value],
        );
        $this->toast("Peran Ketua RT dicabut dari {$user->name}.", 'info');

        return back();
    }

    /**
     * staff accounts are managed by the administrator, not from this screen.
     */
    private function ensureCitizenAccount(User $user): void
    {
        abort_unless($user->role === Role::Citizen, 403, 'Hanya akun warga yang diverifikasi di halaman ini.');
    }
}
