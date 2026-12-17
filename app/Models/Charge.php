<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\ChargeType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Charge extends Model
{
    protected $fillable = ['lease_id', 'type', 'period', 'description', 'amount', 'due_date'];

    protected function casts(): array
    {
        return [
            'type' => ChargeType::class,
            'period' => 'date:Y-m-d',
            'due_date' => 'date:Y-m-d',
            'amount' => 'integer',
        ];
    }

    public function lease(): BelongsTo
    {
        return $this->belongsTo(Lease::class);
    }

    public function allocations(): HasMany
    {
        return $this->hasMany(PaymentAllocation::class);
    }

    /** Adds a `paid_amount` attribute so lists avoid N+1 queries. */
    public function scopeWithPaid(Builder $query): Builder
    {
        return $query->withSum('allocations as paid_amount', 'amount');
    }

    public function paidAmount(): int
    {
        return (int) ($this->getAttribute('paid_amount') ?? $this->allocations()->sum('amount'));
    }

    public function balance(): int
    {
        return max(0, $this->amount - $this->paidAmount());
    }

    /** paid | overdue | partial | pending */
    public function status(): string
    {
        $paid = $this->paidAmount();

        if ($paid >= $this->amount) {
            return 'paid';
        }

        if ($this->due_date->lt(today())) {
            return 'overdue';
        }

        return $paid > 0 ? 'partial' : 'pending';
    }
}
