<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Charge;
use App\Models\Payment;
use App\Models\Property;
use App\Models\Ticket;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class DashboardController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $user = $request->user();

        return $user->isTenant() ? $this->tenant($user) : $this->staff($user);
    }

    private function tenant(User $user): Response
    {
        $lease = $user->tenantProfile?->activeLease()->with('unit.property')->first();

        return Inertia::render('dashboard', [
            'role' => 'tenant',
            'lease' => $lease === null ? null : [
                'unit' => $lease->unit->label,
                'property' => $lease->unit->property->name,
                'rent_amount' => $lease->rent_amount,
                'payment_reference' => $lease->payment_reference,
                'balance' => $lease->balance(),
            ],
        ]);
    }

    private function staff(User $user): Response
    {
        $units = Unit::query()->visibleTo($user);
        $totalUnits = (clone $units)->count();
        $occupied = (clone $units)->occupied()->count();

        $outstanding = Charge::query()
            ->whereHas('lease', fn (Builder $l) => $l->visibleTo($user))
            ->withPaid()
            ->get()
            ->sum(fn (Charge $c): int => $c->balance());

        $collected = (int) Payment::query()
            ->visibleTo($user)
            ->whereBetween('paid_at', [now()->startOfMonth(), now()->endOfMonth()])
            ->sum('amount');

        return Inertia::render('dashboard', [
            'role' => $user->type->value,
            'stats' => [
                'properties' => Property::query()->visibleTo($user)->count(),
                'units' => $totalUnits,
                'occupied' => $occupied,
                'vacant' => $totalUnits - $occupied,
                'open_tickets' => Ticket::query()->visibleTo($user)->active()->count(),
                'outstanding' => $outstanding,
                'collected_this_month' => $collected,
            ],
        ]);
    }
}
