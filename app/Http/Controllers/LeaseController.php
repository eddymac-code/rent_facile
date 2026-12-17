<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\CreateLease;
use App\Enums\LeaseStatus;
use App\Models\Lease;
use App\Models\Tenant;
use App\Models\Unit;
use App\Support\Money;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

final class LeaseController extends Controller
{
    public function create(Request $request): Response
    {
        $user = $request->user();

        $units = Unit::query()->visibleTo($user)->vacant()->with('property:id,name')->orderBy('label')->get()
            ->map(fn (Unit $u): array => [
                'id' => $u->id,
                'label' => $u->label,
                'property' => $u->property->name,
                'rent_amount' => $u->rent_amount,
            ]);

        $tenants = Tenant::query()->visibleTo($user)->orderBy('name')->get(['tenants.id', 'tenants.name']);

        return Inertia::render('leases/create', [
            'units' => $units,
            'tenants' => $tenants,
            'selectedUnitId' => $request->integer('unit_id') ?: null,
        ]);
    }

    public function store(Request $request, CreateLease $createLease): RedirectResponse
    {
        $user = $request->user();

        $data = $request->validate([
            'unit_id' => ['required', 'integer'],
            'tenant_id' => ['required', 'integer'],
            'start_date' => ['required', 'date'],
            'end_date' => ['nullable', 'date', 'after:start_date'],
            'rent_amount' => ['required', 'numeric', 'min:0'],
            'deposit_amount' => ['nullable', 'numeric', 'min:0'],
            'due_day' => ['required', 'integer', 'between:1,28'],
        ]);

        $unit = Unit::query()->visibleTo($user)->with('property')->findOrFail($data['unit_id']);
        $tenant = Tenant::query()->visibleTo($user)->findOrFail($data['tenant_id']);

        Gate::authorize('update', $unit->property);

        $createLease->handle($unit, $tenant, [
            'start_date' => $data['start_date'],
            'end_date' => $data['end_date'] ?? null,
            'rent_amount' => Money::toMinor($data['rent_amount']),
            'deposit_amount' => Money::toMinor($data['deposit_amount'] ?? 0),
            'due_day' => (int) $data['due_day'],
        ]);

        return to_route('properties.show', $unit->property_id);
    }

    public function end(Lease $lease): RedirectResponse
    {
        Gate::authorize('manage', $lease);

        $lease->update(['status' => LeaseStatus::Ended, 'end_date' => today()->toDateString()]);

        return back();
    }
}
