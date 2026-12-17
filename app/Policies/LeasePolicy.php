<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Lease;
use App\Models\User;

final class LeasePolicy
{
    public function view(User $user, Lease $lease): bool
    {
        return Lease::query()->visibleTo($user)->whereKey($lease->id)->exists();
    }

    /** End the lease, record payments, add charges. */
    public function manage(User $user, Lease $lease): bool
    {
        return $user->isStaff() && $this->view($user, $lease);
    }
}
