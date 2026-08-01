<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\Role;
use App\Models\Resident;
use App\Models\User;

/**
 * Authorisation for the population register (SRS §3.1, BR-06, BR-07).
 */
final class ResidentPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->role->canManageResidents();
    }

    /**
     * Officers see the register; a citizen sees only their own record
     * (SRS §3.1 footnote **).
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
     * Removal is a soft delete and must carry a reason (BR-06).
     */
    public function delete(User $user, Resident $resident): bool
    {
        return $user->hasRole(Role::Verification, Role::SuperAdmin);
    }

    /**
     * Revealing an unmasked NIK is logged as a personal-data access
     * (SRS F-06.10).
     */
    public function viewFullNik(User $user, Resident $resident): bool
    {
        return $user->role->canManageResidents() || $user->resident_id === $resident->id;
    }

    /**
     * Exporting personal data requires a stated purpose (BR-07).
     */
    public function export(User $user): bool
    {
        return $user->role->canManageResidents();
    }
}
