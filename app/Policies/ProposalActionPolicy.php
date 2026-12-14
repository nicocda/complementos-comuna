<?php

namespace App\Policies;

use App\Models\ProposalAction;
use App\Models\User;
use App\Support\Permissions;

class ProposalActionPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can(Permissions::PROPOSALS_VIEW);
    }

    public function view(User $user, ProposalAction $action): bool
    {
        return $user->can(Permissions::PROPOSALS_VIEW);
    }

    public function create(User $user): bool
    {
        return $user->can(Permissions::PROPOSALS_MANAGE);
    }

    public function update(User $user, ProposalAction $action): bool
    {
        return $user->can(Permissions::PROPOSALS_MANAGE) && ! $action->proposal?->status->isFinal();
    }

    public function delete(User $user, ProposalAction $action): bool
    {
        return $this->update($user, $action);
    }

    public function changeStatus(User $user, ProposalAction $action): bool
    {
        if ($action->proposal?->status->isFinal() || ! $user->can(Permissions::PROPOSALS_VIEW)) {
            return false;
        }

        return $user->can(Permissions::PROPOSALS_MANAGE) || $action->responsible_id === $user->id;
    }
}
