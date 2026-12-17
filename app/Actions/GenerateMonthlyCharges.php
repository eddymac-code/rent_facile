<?php

declare(strict_types=1);

namespace App\Actions;

use App\Enums\ChargeType;
use App\Enums\LeaseStatus;
use App\Models\Charge;
use App\Models\Lease;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;

final class GenerateMonthlyCharges
{
    /** Create the rent charge for every active lease. Safe to run repeatedly. Returns charges created. */
    public function handle(?CarbonInterface $month = null): int
    {
        $period = ($month ?? now())->copy()->startOfMonth();
        $created = 0;

        Lease::query()
            ->where('status', LeaseStatus::Active->value)
            ->where('start_date', '<=', $period->copy()->endOfMonth()->toDateString())
            ->where(fn (Builder $q) => $q->whereNull('end_date')->orWhere('end_date', '>=', $period->toDateString()))
            ->each(function (Lease $lease) use ($period, &$created): void {
                if ($this->forLease($lease, $period)) {
                    $created++;
                }
            });

        return $created;
    }

    public function forLease(Lease $lease, CarbonInterface $period): bool
    {
        $period = $period->copy()->startOfMonth();
        $dueDay = min($lease->due_day, $period->daysInMonth);

        $charge = Charge::query()->firstOrCreate(
            [
                'lease_id' => $lease->id,
                'type' => ChargeType::Rent->value,
                'period' => $period->toDateString(),
            ],
            [
                'amount' => $lease->rent_amount,
                'due_date' => $period->copy()->day($dueDay)->toDateString(),
            ],
        );

        return $charge->wasRecentlyCreated;
    }
}
