<?php

namespace App\Policies;

use App\Models\TicketType;
use App\Models\User;

class TicketTypePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->checkPermissionTo('ticket_types.view');
    }

    public function view(User $user, TicketType $ticketType): bool
    {
        return $user->checkPermissionTo('ticket_types.view');
    }

    public function create(User $user): bool
    {
        return $user->checkPermissionTo('ticket_types.create');
    }

    public function update(User $user, TicketType $ticketType): bool
    {
        return $user->checkPermissionTo('ticket_types.update');
    }

    public function delete(User $user, TicketType $ticketType): bool
    {
        return $user->checkPermissionTo('ticket_types.delete');
    }
}
