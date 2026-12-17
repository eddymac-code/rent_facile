<?php

declare(strict_types=1);

namespace App\Actions;

use App\Enums\PaymentMethod;
use App\Enums\PaymentSource;
use App\Models\Lease;
use App\Models\Payment;
use App\Models\PaymentAllocation;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

final class RecordPayment
{
    /**
     * Record a payment and apply it to the oldest unpaid charges first.
     * Anything left over stays unallocated and shows as credit.
     */
    public function handle(
        Lease $lease,
        int $amount,
        PaymentMethod $method,
        CarbonInterface $paidAt,
        ?User $recordedBy = null,
        ?string $reference = null,
        ?string $notes = null,
        PaymentSource $source = PaymentSource::Manual,
    ): Payment {
        return DB::transaction(function () use ($lease, $amount, $method, $paidAt, $recordedBy, $reference, $notes, $source): Payment {
            // Serialise payments per lease so two requests can't allocate the same charge twice.
            Lease::query()->whereKey($lease->id)->lockForUpdate()->first();

            $payment = Payment::query()->create([
                'lease_id' => $lease->id,
                'amount' => $amount,
                'method' => $method,
                'source' => $source,
                'reference' => $reference,
                'paid_at' => $paidAt,
                'recorded_by' => $recordedBy?->id,
                'notes' => $notes,
            ]);

            $remaining = $amount;

            $charges = $lease->charges()->withPaid()->orderBy('due_date')->orderBy('id')->get();

            foreach ($charges as $charge) {
                if ($remaining <= 0) {
                    break;
                }

                $take = min($remaining, $charge->balance());

                if ($take <= 0) {
                    continue;
                }

                PaymentAllocation::query()->create([
                    'payment_id' => $payment->id,
                    'charge_id' => $charge->id,
                    'amount' => $take,
                ]);

                $remaining -= $take;
            }

            return $payment;
        });
    }
}
