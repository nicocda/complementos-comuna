<?php

namespace App\Policies;

use App\Enums\SubmissionStatus;
use App\Models\FormSubmission;
use App\Models\User;
use App\Support\Permissions;

/**
 * Submissions are never edited or deleted from the panel: what the person
 * sent stays as sent, and status changes go through FormSubmissionWorkflow.
 */
class FormSubmissionPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can(Permissions::FORMS_VIEW);
    }

    public function view(User $user, FormSubmission $submission): bool
    {
        return $user->can(Permissions::FORMS_VIEW);
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, FormSubmission $submission): bool
    {
        return false;
    }

    public function delete(User $user, FormSubmission $submission): bool
    {
        return false;
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }

    public function decide(User $user, FormSubmission $submission): bool
    {
        return $user->can(Permissions::FORMS_REVIEW) && $submission->status === SubmissionStatus::Pending;
    }

    public function manageApproved(User $user, FormSubmission $submission): bool
    {
        return $user->can(Permissions::FORMS_REVIEW) && $submission->status === SubmissionStatus::Approved;
    }
}
