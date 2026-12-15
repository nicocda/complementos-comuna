<?php

namespace App\Policies;

use App\Enums\ProposalStatus;
use App\Models\Proposal;
use App\Models\User;
use App\Services\ProposalWorkflow;
use App\Support\Permissions;

/**
 * Proposals are never deleted (discarded ones are rejected), which keeps the history intact.
 */
class ProposalPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can(Permissions::PROPOSALS_VIEW);
    }

    public function view(User $user, Proposal $proposal): bool
    {
        return $user->can(Permissions::PROPOSALS_VIEW);
    }

    public function create(User $user): bool
    {
        return $user->can(Permissions::PROPOSALS_CREATE);
    }

    public function update(User $user, Proposal $proposal): bool
    {
        return $user->can(Permissions::PROPOSALS_MANAGE) && ! $proposal->status->isFinal();
    }

    public function delete(User $user, Proposal $proposal): bool
    {
        return false;
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }

    public function changeStatus(User $user, Proposal $proposal): bool
    {
        return collect($proposal->nextStatuses())->contains(
            fn (ProposalStatus $status) => $user->can(ProposalWorkflow::permissionFor($proposal, $status)),
        );
    }

    /**
     * Managers, approvers and the people working on the proposal keep its logbook.
     */
    public function addEntry(User $user, Proposal $proposal): bool
    {
        if (! $user->can(Permissions::PROPOSALS_VIEW)) {
            return false;
        }

        return $user->canAny([Permissions::PROPOSALS_MANAGE, Permissions::PROPOSALS_APPROVE])
            || $proposal->involves($user);
    }
}
