<?php

namespace App\Policies;

use App\Models\FuelEntry;
use App\Models\User;
use App\Support\Permissions;

/**
 * Seeing, logging and correcting entries are separate permissions. Deleting is rarer on purpose:
 * a wrong liter count is fixed by editing, so the monthly totals keep an honest trail.
 */
class FuelEntryPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can(Permissions::FUEL_VIEW);
    }

    public function view(User $user, FuelEntry $entry): bool
    {
        return $user->can(Permissions::FUEL_VIEW);
    }

    public function create(User $user): bool
    {
        return $user->can(Permissions::FUEL_LOG);
    }

    public function update(User $user, FuelEntry $entry): bool
    {
        return $user->can(Permissions::FUEL_LOG);
    }

    public function delete(User $user, FuelEntry $entry): bool
    {
        return $user->can(Permissions::FUEL_MANAGE);
    }

    public function deleteAny(User $user): bool
    {
        return $user->can(Permissions::FUEL_MANAGE);
    }
}
