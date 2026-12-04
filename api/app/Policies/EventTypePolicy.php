<?php

namespace App\Policies;

use App\Models\EventType;
use App\Models\User;

class EventTypePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->checkPermissionTo('event_types.view');
    }

    public function view(User $user, EventType $eventType): bool
    {
        return $user->checkPermissionTo('event_types.view');
    }

    public function create(User $user): bool
    {
        return $user->checkPermissionTo('event_types.create');
    }

    public function update(User $user, EventType $eventType): bool
    {
        return $user->checkPermissionTo('event_types.update');
    }

    public function delete(User $user, EventType $eventType): bool
    {
        return $user->checkPermissionTo('event_types.delete');
    }
}
