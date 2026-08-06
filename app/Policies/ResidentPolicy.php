<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\Role;
use App\Models\Resident;
use App\Models\User;

/**
 * authorisation for the population register (srs §3.1, br-06, br-07).
 */
final class ResidentPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->role->canManageResidents();
    }

    /**
     * officers see the register; a citizen sees only their own record
     * (srs §3.1 footnote **).
     */
    public function view(User $user, Resident $resident): bool
    {
        return $user->role->canManageResidents() || $user->resident_id === $resident->id;
    }

    public function create(User $user): bool
    {
        return $user->role->canManageResidents();
    }

    public function update(User $user, Resident $resident): bool
    {
        return $user->role->canManageResidents();
    }

    /**
     * removal is a soft delete and must carry a reason (br-06).
     */
    public function delete(User $user, Resident $resident): bool
    {
        return $user->hasRole(Role::Verification, Role::SuperAdmin);
    }

    /**
     * revealing an unmasked nik is logged as a personal-data access
     * (srs f-06.10).
     */
    public function viewFullNik(User $user, Resident $resident): bool
    {
        return $user->role->canManageResidents() || $user->resident_id === $resident->id;
    }

    /**
     * exporting personal data requires a stated purpose (br-07).
     */
    public function export(User $user): bool
    {
        return $user->role->canManageResidents();
    }
}
