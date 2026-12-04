<?php

namespace App\Policies;

use App\Models\Speaker;
use App\Models\User;

class SpeakerPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->checkPermissionTo('speakers.view');
    }

    public function view(User $user, Speaker $speaker): bool
    {
        return $user->checkPermissionTo('speakers.view');
    }

    public function create(User $user): bool
    {
        return $user->checkPermissionTo('speakers.create');
    }

    public function update(User $user, Speaker $speaker): bool
    {
        return $user->checkPermissionTo('speakers.update');
    }

    public function delete(User $user, Speaker $speaker): bool
    {
        return $user->checkPermissionTo('speakers.delete');
    }
}
