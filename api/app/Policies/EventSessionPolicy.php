<?php

namespace App\Policies;

use App\Models\EventSession;
use App\Models\User;

class EventSessionPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->checkPermissionTo('sessions.view');
    }

    public function view(User $user, EventSession $eventSession): bool
    {
        return $user->checkPermissionTo('sessions.view');
    }

    public function create(User $user): bool
    {
        return $user->checkPermissionTo('sessions.create');
    }

    public function update(User $user, EventSession $eventSession): bool
    {
        return $user->checkPermissionTo('sessions.update');
    }

    public function delete(User $user, EventSession $eventSession): bool
    {
        return $user->checkPermissionTo('sessions.delete');
    }
}
