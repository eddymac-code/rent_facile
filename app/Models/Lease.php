<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\LeaseStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Lease extends Model
{
    protected $fillable = [
        'unit_id', 'tenant_id', 'start_date', 'end_date', 'rent_amount',
        'deposit_amount', 'due_day', 'status', 'payment_reference',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'date:Y-m-d',
            'end_date' => 'date:Y-m-d',
            'rent_amount' => 'integer',
            'deposit_amount' => 'integer',
            'due_day' => 'integer',
            'status' => LeaseStatus::class,
        ];
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function charges(): HasMany
    {
        return $this->hasMany(Charge::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    /** What the tenant still owes across all charges (minor units). */
    public function balance(): int
    {
        $charged = (int) $this->charges()->sum('amount');
        $paid = (int) PaymentAllocation::query()
            ->whereIn('charge_id', $this->charges()->select('charges.id'))
            ->sum('amount');

        return $charged - $paid;
    }

    public static function generateReference(): string
    {
        do {
            $reference = 'RNT-'.strtoupper(Str::random(6));
        } while (static::query()->where('payment_reference', $reference)->exists());

        return $reference;
    }

    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        if ($user->isStaff()) {
            return $query->whereHas('unit', fn (Builder $u) => $u->visibleTo($user));
        }

        return $query->whereHas('tenant', fn (Builder $t) => $t->where('user_id', $user->id));
    }
}
