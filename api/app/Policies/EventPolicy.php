<?php

namespace App\Policies;

use App\Models\Event;
use App\Models\User;

class EventPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->checkPermissionTo('events.view');
    }

    public function view(User $user, Event $event): bool
    {
        return $user->checkPermissionTo('events.view');
    }

    public function create(User $user): bool
    {
        return $user->checkPermissionTo('events.create');
    }

    public function update(User $user, Event $event): bool
    {
        return $user->checkPermissionTo('events.update');
    }

    public function delete(User $user, Event $event): bool
    {
        return $user->checkPermissionTo('events.delete');
    }
}
