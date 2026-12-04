<?php

namespace App\Policies;

use App\Models\Registration;
use App\Models\User;

class RegistrationPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->checkPermissionTo('registrations.view');
    }

    public function view(User $user, Registration $registration): bool
    {
        return $user->checkPermissionTo('registrations.view');
    }

    public function update(User $user, Registration $registration): bool
    {
        return $user->checkPermissionTo('registrations.update');
    }
}
