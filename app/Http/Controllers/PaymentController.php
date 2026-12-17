<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\RecordPayment;
use App\Enums\ChargeType;
use App\Enums\PaymentMethod;
use App\Models\Lease;
use App\Models\Payment;
use App\Support\Money;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

final class PaymentController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();

        $leases = Lease::query()
            ->visibleTo($user)
            ->where('status', 'active')
            ->with(['tenant:id,name', 'unit:id,label,property_id', 'unit.property:id,name'])
            ->get()
            ->map(fn (Lease $l): array => [
                'id' => $l->id,
                'label' => "{$l->unit->property->name} / {$l->unit->label} - {$l->tenant->name}",
                'reference' => $l->payment_reference,
                'balance' => $l->balance(),
            ])
            ->sortBy('label')
            ->values();

        $payments = Payment::query()
            ->visibleTo($user)
            ->with(['lease.tenant:id,name', 'lease.unit:id,label,property_id', 'lease.unit.property:id,name'])
            ->latest('paid_at')
            ->limit(50)
            ->get()
            ->map(fn (Payment $p): array => [
                'id' => $p->id,
                'paid_at' => $p->paid_at->toDateString(),
                'tenant' => $p->lease->tenant->name,
                'unit' => "{$p->lease->unit->property->name} / {$p->lease->unit->label}",
                'amount' => $p->amount,
                'method' => $p->method->label(),
                'source' => $p->source->value,
                'reference' => $p->reference,
            ]);

        return Inertia::render('payments/index', [
            'leases' => $leases,
            'payments' => $payments,
            'methods' => collect(PaymentMethod::cases())->map(fn ($m) => ['value' => $m->value, 'label' => $m->label()]),
            'chargeTypes' => collect(ChargeType::cases())
                ->reject(fn (ChargeType $t) => $t === ChargeType::Rent)
                ->map(fn ($t) => ['value' => $t->value, 'label' => $t->label()])
                ->values(),
        ]);
    }

    public function store(Request $request, RecordPayment $recordPayment): RedirectResponse
    {
        $data = $request->validate([
            'lease_id' => ['required', 'integer'],
            'amount' => ['required', 'numeric', 'gt:0'],
            'method' => ['required', Rule::enum(PaymentMethod::class)],
            'paid_at' => ['required', 'date'],
            'reference' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $lease = Lease::query()->findOrFail($data['lease_id']);
        Gate::authorize('manage', $lease);

        $recordPayment->handle(
            lease: $lease,
            amount: Money::toMinor($data['amount']),
            method: PaymentMethod::from($data['method']),
            paidAt: Carbon::parse($data['paid_at']),
            recordedBy: $request->user(),
            reference: $data['reference'] ?? null,
            notes: $data['notes'] ?? null,
        );

        return back();
    }
}
