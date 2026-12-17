<?php

declare(strict_types=1);

namespace App\Models\Concerns;

use App\Enums\UserType;
use App\Models\Property;
use App\Models\Tenant;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Add `use HasRentalRole;` to App\Models\User.
 */
trait HasRentalRole
{
    public function initializeHasRentalRole(): void
    {
        $this->mergeCasts(['type' => UserType::class]);

        // Fresh models (e.g. just registered) behave as owners before the DB default is read back.
        if (! array_key_exists('type', $this->attributes)) {
            $this->attributes['type'] = UserType::Owner->value;
        }
    }

    public function ownedProperties(): HasMany
    {
        return $this->hasMany(Property::class, 'owner_id');
    }

    public function managedProperties(): BelongsToMany
    {
        return $this->belongsToMany(Property::class, 'property_user')->withTimestamps();
    }

    public function tenantProfile(): HasOne
    {
        return $this->hasOne(Tenant::class);
    }

    public function isOwner(): bool
    {
        return $this->type === UserType::Owner;
    }

    public function isManager(): bool
    {
        return $this->type === UserType::Manager;
    }

    public function isTenant(): bool
    {
        return $this->type === UserType::Tenant;
    }

    public function isStaff(): bool
    {
        return $this->isOwner() || $this->isManager();
    }

    public function canManage(Property $property): bool
    {
        return match ($this->type) {
            UserType::Owner => $property->owner_id === $this->id,
            UserType::Manager => $this->managedProperties()->whereKey($property->id)->exists(),
            default => false,
        };
    }
}
