<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\LeaseStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Unit extends Model
{
    protected $fillable = ['property_id', 'label', 'rent_amount', 'notes'];

    protected function casts(): array
    {
        return ['rent_amount' => 'integer'];
    }

    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class);
    }

    public function leases(): HasMany
    {
        return $this->hasMany(Lease::class);
    }

    /** Occupancy is derived from the lease, never stored. */
    public function activeLease(): HasOne
    {
        return $this->hasOne(Lease::class)->where('leases.status', LeaseStatus::Active->value);
    }

    public function tickets(): HasMany
    {
        return $this->hasMany(Ticket::class);
    }

    public function scopeOccupied(Builder $query): Builder
    {
        return $query->whereHas('activeLease');
    }

    public function scopeVacant(Builder $query): Builder
    {
        return $query->whereDoesntHave('activeLease');
    }

    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        return $query->whereHas('property', fn (Builder $p) => $p->visibleTo($user));
    }
}
