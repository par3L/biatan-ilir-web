<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Enums\AccountStatus;
use App\Enums\OfficialPosition;
use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;
use Inertia\Response;

/**
 * user and role administration (srs f-03.6).
 */
class UserController extends Controller
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function index(Request $request): Response
    {

        return Inertia::render('admin/Users', [
            /*
         * deferred: this list is the expensive part of the screen, while the
         * filters and counters around it are cheap. inertia renders the shell
         * first and fetches this on its own straight after, which is what gives
         * the list its skeleton — on first load and on every page or filter
         * change alike. the query lives in a closure so it only runs for that
         * follow-up request.
         */
            'users' => Inertia::defer(fn () => $this->userPage($request)),
            'roles' => array_map(
                fn (Role $role): array => ['value' => $role->value, 'label' => $role->label()],
                Role::cases(),
            ),
            'statuses' => array_map(
                fn (AccountStatus $status): array => ['value' => $status->value, 'label' => $status->label()],
                AccountStatus::cases(),
            ),
            'officialPositions' => OfficialPosition::options(),
            'filter' => $request->only(['role', 'search']),
        ]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $data = $request->validate([
            'role' => ['required', Rule::enum(Role::class)],
            'account_status' => ['required', Rule::enum(AccountStatus::class)],
            'position' => ['nullable', 'string', 'max:120'],
            // required for an official so their letters can be routed; ignored
            // (and cleared below) for every other role.
            'official_position' => ['nullable', Rule::enum(OfficialPosition::class), Rule::requiredIf($request->input('role') === Role::Official->value)],
        ], [
            'official_position.required' => 'Pilih jabatan penanda tangan untuk Staff Pejabat.',
        ]);

        // the super administrator must not be able to strip their own access and
        // lock the office out of the system.
        if ($user->is($request->user()) && $data['role'] !== Role::SuperAdmin->value) {
            return back()->withErrors(['role' => 'Anda tidak dapat mengubah peran akun Anda sendiri.']);
        }

        // a signing office only makes sense for an official.
        if ($data['role'] !== Role::Official->value) {
            $data['official_position'] = null;
        }

        $old = ['role' => $user->role->value, 'account_status' => $user->account_status->value];

        $user->forceFill($data)->save();

        $this->audit->log(
            action: 'user.update_role',
            entity: $user,
            description: "Peran dan status akun {$user->email} diperbarui.",
            oldValues: $old,
            newValues: $data,
        );

        $this->toast('Data pengguna diperbarui.');

        return back();
    }

    /**
     * set the sign-in name, and optionally the password, of a staff account.
     *
     * only staff and officials are reachable here. warga sign in with their
     * nik, which is issued by the civil registry and is not the village's to
     * reassign, so handing an administrator a field to overwrite it would be
     * both meaningless and a way to lock a resident out of their own account.
     *
     * the password is optional: renaming an account and resetting its password
     * are separate needs, and forcing a new password on every rename would push
     * staff towards predictable ones.
     */
    public function credentials(Request $request, User $user): RedirectResponse
    {
        if (! $user->isStaff()) {
            return back()->withErrors([
                'username' => 'Hanya akun petugas dan pejabat yang memakai nama pengguna. Warga masuk dengan NIK.',
            ]);
        }

        $data = $request->validate([
            'username' => [
                'required', 'string', 'lowercase', 'max:32',
                'regex:'.User::USERNAME_REGEX,
                Rule::unique('users', 'username')->ignore($user->id),
            ],
            // absent means "leave the current password alone".
            'password' => ['nullable', 'string', Password::default(), 'confirmed'],
        ], [
            'username.regex' => 'Nama pengguna diawali huruf, minimal 3 karakter, hanya huruf kecil, angka, titik, garis bawah, atau strip.',
            'username.unique' => 'Nama pengguna ini sudah dipakai akun lain.',
            'username.lowercase' => 'Nama pengguna harus huruf kecil semua.',
        ]);

        $oldUsername = $user->username;
        $passwordChanged = filled($data['password'] ?? null);

        $user->username = $data['username'];

        if ($passwordChanged) {
            $user->password = Hash::make($data['password']);
        }

        $user->save();

        if ($passwordChanged) {
            $this->revokeSessions($user, $request);
        }

        /*
         * the audit trail records that the credentials changed and what the
         * username became — never the password, not even hashed. an audit log
         * is read by more people than the users table and is retained for
         * longer, so a credential must not travel into it.
         */
        $this->audit->log(
            action: 'user.update_credentials',
            entity: $user,
            description: $passwordChanged
                ? "Nama pengguna dan kata sandi akun {$user->email} diperbarui."
                : "Nama pengguna akun {$user->email} diperbarui.",
            oldValues: ['username' => $oldUsername],
            newValues: ['username' => $user->username, 'password_reset' => $passwordChanged],
        );

        $this->toast($passwordChanged
            ? 'Nama pengguna dan kata sandi diperbarui. Sesi aktif akun tersebut telah dikeluarkan.'
            : 'Nama pengguna diperbarui.');

        return back();
    }

    /**
     * end every signed-in session and api token of an account whose password
     * was just reset.
     *
     * a password reset is normally a response to a lost or compromised
     * credential, and it is worth little if whoever holds the old session
     * cookie stays signed in. the administrator's own current session is spared
     * so that resetting your own password does not sign you out mid-task.
     */
    private function revokeSessions(User $user, Request $request): void
    {
        DB::table('sessions')
            ->where('user_id', $user->id)
            ->when($user->is($request->user()), fn ($q) => $q->where('id', '!=', $request->session()->getId()))
            ->delete();

        $user->tokens()->delete();
    }

    /**
     * one page of the user list, already presented for the table.
     *
     * a method rather than an inline closure so the return type can be written
     * down: the paginator's value template is invariant, and `through()` swaps
     * each model for an array, so without a declared type phpstan cannot accept
     * the closure's own inferred shape.
     *
     * @return LengthAwarePaginator<int, array<string, mixed>>
     */
    private function userPage(Request $request)
    {
        return User::query()
            ->when($request->filled('role'), fn ($q) => $q->where('role', $request->string('role')->toString()))
            ->when($request->filled('search'), function ($query) use ($request): void {
                $search = '%'.$request->string('search')->toString().'%';
                $query->where(fn ($q) => $q->where('name', 'like', $search)
                    ->orWhere('email', 'like', $search)
                    ->orWhere('username', 'like', $search));
            })
            ->orderBy('role')
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString()
            ->through($this->presentUserRow(...));
    }

    /**
     * present a user for the table.
     *
     * @return array<string, mixed>
     */
    private function presentUserRow(User $item): array
    {
        return [
            'id' => $item->id,
            'name' => $item->name,
            'email' => $item->email,
            'username' => $item->username,
            // only staff sign in with a username, so only they can have
            // their credentials edited here.
            'manageable_credentials' => $item->isStaff(),
            'role' => $item->role->value,
            'role_label' => $item->role->label(),
            'position' => $item->position,
            'official_position' => $item->official_position?->value,
            'status' => $item->account_status->value,
            'status_label' => $item->account_status->label(),
            'tone' => $item->account_status->tone(),
            'two_factor' => $item->two_factor_confirmed_at !== null,
            'registered' => $item->created_at?->translatedFormat('d F Y'),
        ];
    }
}
