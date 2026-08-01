<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Enums\AccountStatus;
use App\Enums\OfficialPosition;
use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * User and role administration (SRS F-03.6).
 */
class UserController extends Controller
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function index(Request $request): Response
    {
        $users = User::query()
            ->when($request->filled('role'), fn ($q) => $q->where('role', $request->string('role')->toString()))
            ->when($request->filled('search'), function ($query) use ($request): void {
                $search = '%'.$request->string('search')->toString().'%';
                $query->where(fn ($q) => $q->where('name', 'like', $search)->orWhere('email', 'like', $search));
            })
            ->orderBy('role')
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString()
            ->through(fn (User $item): array => [
                'id' => $item->id,
                'name' => $item->name,
                'email' => $item->email,
                'role' => $item->role->value,
                'role_label' => $item->role->label(),
                'position' => $item->position,
                'official_position' => $item->official_position?->value,
                'status' => $item->account_status->value,
                'status_label' => $item->account_status->label(),
                'tone' => $item->account_status->tone(),
                'two_factor' => $item->two_factor_confirmed_at !== null,
                'registered' => $item->created_at?->translatedFormat('d F Y'),
            ]);

        return Inertia::render('admin/Users', [
            'users' => $users,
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
            // Required for an official so their letters can be routed; ignored
            // (and cleared below) for every other role.
            'official_position' => ['nullable', Rule::enum(OfficialPosition::class), Rule::requiredIf($request->input('role') === Role::Official->value)],
        ], [
            'official_position.required' => 'Pilih jabatan penanda tangan untuk Staff Pejabat.',
        ]);

        // The super administrator must not be able to strip their own access and
        // lock the office out of the system.
        if ($user->is($request->user()) && $data['role'] !== Role::SuperAdmin->value) {
            return back()->withErrors(['role' => 'Anda tidak dapat mengubah peran akun Anda sendiri.']);
        }

        // A signing office only makes sense for an official.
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
}
