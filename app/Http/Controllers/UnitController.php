<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Property;
use App\Support\Money;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

final class UnitController extends Controller
{
    public function store(Request $request, Property $property): RedirectResponse
    {
        Gate::authorize('update', $property);

        $data = $request->validate([
            'label' => ['required', 'string', 'max:50', Rule::unique('units')->where('property_id', $property->id)],
            'rent_amount' => ['required', 'numeric', 'min:0'],
        ]);

        $property->units()->create([
            'label' => $data['label'],
            'rent_amount' => Money::toMinor($data['rent_amount']),
        ]);

        return back();
    }
}
