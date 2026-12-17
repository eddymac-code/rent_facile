<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Property;
use App\Models\Unit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

final class PropertyController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Property::class);

        $user = $request->user();

        $properties = Property::query()
            ->visibleTo($user)
            ->withCount([
                'units',
                'units as occupied_count' => fn ($q) => $q->occupied(),
            ])
            ->orderBy('name')
            ->get()
            ->map(fn (Property $p): array => [
                'id' => $p->id,
                'name' => $p->name,
                'address' => $p->address,
                'units_count' => $p->units_count,
                'occupied_count' => $p->occupied_count,
            ]);

        return Inertia::render('properties/index', [
            'properties' => $properties,
            'canCreate' => $user->can('create', Property::class),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create', Property::class);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'address' => ['nullable', 'string', 'max:255'],
        ]);

        $property = Property::query()->create($data + ['owner_id' => $request->user()->id]);

        return to_route('properties.show', $property);
    }

    public function show(Request $request, Property $property): Response
    {
        Gate::authorize('view', $property);

        $units = $property->units()
            ->with('activeLease.tenant:id,name')
            ->orderBy('label')
            ->get()
            ->map(fn (Unit $u): array => [
                'id' => $u->id,
                'label' => $u->label,
                'rent_amount' => $u->rent_amount,
                'occupied' => $u->activeLease !== null,
                'tenant' => $u->activeLease?->tenant?->name,
            ]);

        return Inertia::render('properties/show', [
            'property' => $property->only(['id', 'name', 'address']),
            'units' => $units,
            'managers' => $property->managers()->get(['users.id', 'users.name', 'users.email']),
            'canManageStaff' => $request->user()->can('manageStaff', $property),
        ]);
    }
}
