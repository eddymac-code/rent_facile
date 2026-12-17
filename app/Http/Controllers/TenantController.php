<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\InviteUser;
use App\Enums\UserType;
use App\Models\Tenant;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

final class TenantController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Tenant::class);

        $tenants = Tenant::query()
            ->visibleTo($request->user())
            ->with('activeLease.unit.property:id,name')
            ->orderBy('name')
            ->get()
            ->map(fn (Tenant $t): array => [
                'id' => $t->id,
                'name' => $t->name,
                'phone' => $t->phone,
                'email' => $t->email,
                'has_login' => $t->user_id !== null,
                'unit' => $t->activeLease?->unit->label,
                'property' => $t->activeLease?->unit->property->name,
            ]);

        return Inertia::render('tenants/index', ['tenants' => $tenants]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create', Tenant::class);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:255'],
            'id_number' => ['nullable', 'string', 'max:50'],
        ]);

        Tenant::query()->create($data + ['created_by' => $request->user()->id]);

        return back();
    }

    /** Give a tenant a login so they can see their balance and report issues. */
    public function invite(Tenant $tenant, InviteUser $invite): RedirectResponse
    {
        Gate::authorize('update', $tenant);

        if ($tenant->user_id !== null) {
            throw ValidationException::withMessages(['email' => 'This tenant already has a login.']);
        }

        if (blank($tenant->email)) {
            throw ValidationException::withMessages(['email' => 'Add an email address for this tenant first.']);
        }

        $user = $invite->handle($tenant->name, $tenant->email, UserType::Tenant);
        $tenant->update(['user_id' => $user->id]);

        return back();
    }
}
