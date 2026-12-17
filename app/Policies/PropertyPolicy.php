<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Property;
use App\Models\User;

final class PropertyPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isStaff();
    }

    public function view(User $user, Property $property): bool
    {
        return $user->canManage($property);
    }

    public function create(User $user): bool
    {
        return $user->isOwner();
    }

    /** Add units, create leases, record payments for this property. */
    public function update(User $user, Property $property): bool
    {
        return $user->canManage($property);
    }

    /** Invite or remove managers. Owner only. */
    public function manageStaff(User $user, Property $property): bool
    {
        return $user->isOwner() && $property->owner_id === $user->id;
    }
}
