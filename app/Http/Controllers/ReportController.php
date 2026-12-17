<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Charge;
use App\Models\Property;
use App\Models\Unit;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Inertia\Inertia;
use Inertia\Response;

final class ReportController extends Controller
{
    public function monthly(Request $request): Response
    {
        $user = $request->user();

        $data = $request->validate([
            'month' => ['nullable', 'date_format:Y-m'],
            'property_id' => ['nullable', 'integer'],
        ]);

        $month = $data['month'] ?? now()->format('Y-m');
        $propertyId = $data['property_id'] ?? null;
        $period = Carbon::createFromFormat('Y-m', $month)->startOfMonth();

        $charges = Charge::query()
            ->where('period', $period->toDateString())
            ->whereHas('lease', fn (Builder $l) => $l
                ->visibleTo($user)
                ->when($propertyId, fn (Builder $q) => $q->whereHas('unit', fn (Builder $u) => $u->where('property_id', $propertyId))))
            ->with(['lease.tenant:id,name', 'lease.unit:id,label,property_id', 'lease.unit.property:id,name'])
            ->withPaid()
            ->get();

        $rows = $charges->groupBy('lease_id')->map(fn (Collection $group): array => $this->row($group))->values();

        $units = Unit::query()->visibleTo($user)->when($propertyId, fn (Builder $q) => $q->where('property_id', $propertyId));
        $totalUnits = (clone $units)->count();
        $occupied = (clone $units)->occupied()->count();

        $charged = $charges->sum('amount');
        $paid = $charges->sum(fn (Charge $c): int => min($c->amount, $c->paidAmount()));

        return Inertia::render('reports/monthly', [
            'month' => $month,
            'propertyId' => $propertyId,
            'properties' => Property::query()->visibleTo($user)->orderBy('name')->get(['properties.id', 'properties.name']),
            'summary' => [
                'charged' => $charged,
                'paid' => $paid,
                'outstanding' => $charged - $paid,
                'units' => $totalUnits,
                'occupied' => $occupied,
                'vacant' => $totalUnits - $occupied,
            ],
            'rows' => $rows,
        ]);
    }

    /** @param Collection<int, Charge> $group */
    private function row(Collection $group): array
    {
        $lease = $group->first()->lease;
        $charged = $group->sum('amount');
        $paid = $group->sum(fn (Charge $c): int => min($c->amount, $c->paidAmount()));

        $status = match (true) {
            $paid >= $charged => 'paid',
            $group->contains(fn (Charge $c): bool => $c->status() === 'overdue') => 'overdue',
            $paid > 0 => 'partial',
            default => 'pending',
        };

        return [
            'lease_id' => $lease->id,
            'tenant' => $lease->tenant->name,
            'unit' => "{$lease->unit->property->name} / {$lease->unit->label}",
            'charged' => $charged,
            'paid' => $paid,
            'balance' => $charged - $paid,
            'status' => $status,
        ];
    }
}
