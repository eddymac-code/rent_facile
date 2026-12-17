<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\InviteUser;
use App\Enums\UserType;
use App\Models\Property;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

final class PropertyManagerController extends Controller
{
    public function store(Request $request, Property $property, InviteUser $invite): RedirectResponse
    {
        Gate::authorize('manageStaff', $property);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:255'],
        ]);

        $manager = $invite->handle($data['name'], $data['email'], UserType::Manager);
        $property->managers()->syncWithoutDetaching([$manager->id]);

        return back();
    }

    public function destroy(Property $property, User $user): RedirectResponse
    {
        Gate::authorize('manageStaff', $property);

        $property->managers()->detach($user->id);

        return back();
    }
}
