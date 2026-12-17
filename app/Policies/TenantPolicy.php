<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Tenant;
use App\Models\User;

final class TenantPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isStaff();
    }

    public function create(User $user): bool
    {
        return $user->isStaff();
    }

    public function update(User $user, Tenant $tenant): bool
    {
        return $user->isStaff() && Tenant::query()->visibleTo($user)->whereKey($tenant->id)->exists();
    }
}
