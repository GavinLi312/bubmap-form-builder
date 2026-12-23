<?php

namespace Bubmap\FormBuilder\Policies;

use Bubmap\FormBuilder\Models\FormSubmission;
use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Contracts\Auth\Access\Authorizable;

/**
 * Who may read and curate the entries a form has received.
 *
 * A submission is written by a visitor, so the only write the panel makes is
 * moving it along the review queue. The permission names are config, and the
 * account is asked through the authorizable contract so the package does not
 * depend on the host's user model.
 */
class FormSubmissionPolicy
{
    use HandlesAuthorization;

    public function viewAny(Authorizable $authUser): bool
    {
        return $authUser->can((string) config('form-builder.permissions.submissions.view_any'));
    }

    public function view(Authorizable $authUser, FormSubmission $formSubmission): bool
    {
        return $authUser->can((string) config('form-builder.permissions.submissions.view'));
    }

    public function update(Authorizable $authUser, FormSubmission $formSubmission): bool
    {
        return $authUser->can((string) config('form-builder.permissions.submissions.update'));
    }
}
