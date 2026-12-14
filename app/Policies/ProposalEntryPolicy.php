<?php

namespace App\Policies;

use App\Models\ProposalEntry;
use App\Models\User;
use App\Support\Permissions;

/**
 * Logbook entries can be corrected by their author or a manager, but never deleted.
 */
class ProposalEntryPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can(Permissions::PROPOSALS_VIEW);
    }

    public function view(User $user, ProposalEntry $entry): bool
    {
        return $user->can(Permissions::PROPOSALS_VIEW);
    }

    public function update(User $user, ProposalEntry $entry): bool
    {
        return $user->can(Permissions::PROPOSALS_VIEW)
            && ($entry->user_id === $user->id || $user->can(Permissions::PROPOSALS_MANAGE));
    }

    public function delete(User $user, ProposalEntry $entry): bool
    {
        return false;
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }
}
