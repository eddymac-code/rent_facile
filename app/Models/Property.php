<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\UserType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Property extends Model
{
    protected $fillable = ['owner_id', 'name', 'address'];

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function managers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'property_user')->withTimestamps();
    }

    public function units(): HasMany
    {
        return $this->hasMany(Unit::class);
    }

    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        return match ($user->type) {
            UserType::Owner => $query->where('properties.owner_id', $user->id),
            UserType::Manager => $query->whereHas('managers', fn (Builder $m) => $m->whereKey($user->id)),
            default => $query->whereRaw('1 = 0'),
        };
    }
}
