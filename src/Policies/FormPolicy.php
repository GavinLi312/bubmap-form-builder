<?php

namespace Bubmap\FormBuilder\Policies;

use Bubmap\FormBuilder\Models\Form;
use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Contracts\Auth\Access\Authorizable;

/**
 * Who may build and publish a form.
 *
 * The permission names are config, so an app with its own permission
 * vocabulary does not have to adopt the package's. The account is asked
 * through the authorizable contract, so the package does not depend on the
 * host's user model.
 */
class FormPolicy
{
    use HandlesAuthorization;

    public function viewAny(Authorizable $authUser): bool
    {
        return $authUser->can((string) config('form-builder.permissions.forms.view_any'));
    }

    public function view(Authorizable $authUser, Form $form): bool
    {
        return $authUser->can((string) config('form-builder.permissions.forms.view'));
    }

    public function create(Authorizable $authUser): bool
    {
        return $authUser->can((string) config('form-builder.permissions.forms.create'));
    }

    public function update(Authorizable $authUser, Form $form): bool
    {
        return $authUser->can((string) config('form-builder.permissions.forms.update'));
    }

    public function delete(Authorizable $authUser, Form $form): bool
    {
        return $authUser->can((string) config('form-builder.permissions.forms.delete'));
    }
}
