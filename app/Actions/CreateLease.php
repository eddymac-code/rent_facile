<?php

declare(strict_types=1);

namespace App\Actions;

use App\Enums\ChargeType;
use App\Enums\LeaseStatus;
use App\Models\Charge;
use App\Models\Lease;
use App\Models\Tenant;
use App\Models\Unit;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class CreateLease
{
    public function __construct(private readonly GenerateMonthlyCharges $generateCharges) {}

    /**
     * @param  array{start_date: string, end_date?: string|null, rent_amount: int, deposit_amount: int, due_day: int}  $data
     */
    public function handle(Unit $unit, Tenant $tenant, array $data): Lease
    {
        return DB::transaction(function () use ($unit, $tenant, $data): Lease {
            if ($unit->activeLease()->exists()) {
                throw ValidationException::withMessages(['unit_id' => 'This unit already has an active lease.']);
            }

            $lease = Lease::query()->create([
                'unit_id' => $unit->id,
                'tenant_id' => $tenant->id,
                'start_date' => $data['start_date'],
                'end_date' => $data['end_date'] ?? null,
                'rent_amount' => $data['rent_amount'],
                'deposit_amount' => $data['deposit_amount'],
                'due_day' => $data['due_day'],
                'status' => LeaseStatus::Active,
                'payment_reference' => Lease::generateReference(),
            ]);

            $start = CarbonImmutable::parse($data['start_date']);

            if ($lease->deposit_amount > 0) {
                Charge::query()->create([
                    'lease_id' => $lease->id,
                    'type' => ChargeType::Deposit,
                    'period' => $start->startOfMonth()->toDateString(),
                    'description' => 'Rent deposit',
                    'amount' => $lease->deposit_amount,
                    'due_date' => $start->toDateString(),
                ]);
            }

            // First month's rent. Not prorated in the MVP.
            $this->generateCharges->forLease($lease, $start);

            return $lease;
        });
    }
}
