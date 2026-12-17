<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\LeaseStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Tenant extends Model
{
    protected $fillable = ['created_by', 'user_id', 'name', 'phone', 'email', 'id_number'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function leases(): HasMany
    {
        return $this->hasMany(Lease::class);
    }

    public function activeLease(): HasOne
    {
        return $this->hasOne(Lease::class)->where('leases.status', LeaseStatus::Active->value);
    }

    public function tickets(): HasMany
    {
        return $this->hasMany(Ticket::class);
    }

    /**
     * Staff see tenants they registered plus anyone leasing in a property they can access.
     */
    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        if (! $user->isStaff()) {
            return $query->where('tenants.user_id', $user->id);
        }

        return $query->where(function (Builder $q) use ($user): void {
            $q->where('tenants.created_by', $user->id)
                ->orWhereHas('leases', fn (Builder $l) => $l->visibleTo($user));
        });
    }
}
