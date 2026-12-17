<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Ticket;
use App\Models\User;

final class TicketPolicy
{
    public function create(User $user): bool
    {
        return $user->isTenant();
    }

    public function view(User $user, Ticket $ticket): bool
    {
        return Ticket::query()->visibleTo($user)->whereKey($ticket->id)->exists();
    }

    /** Change status or reassign. Staff only. */
    public function manage(User $user, Ticket $ticket): bool
    {
        return $user->isStaff() && $this->view($user, $ticket);
    }

    /** Managers hand tickets up to the owner. */
    public function escalate(User $user, Ticket $ticket): bool
    {
        return $user->isManager()
            && $ticket->escalated_at === null
            && $ticket->status->isActive()
            && $this->view($user, $ticket);
    }
}
