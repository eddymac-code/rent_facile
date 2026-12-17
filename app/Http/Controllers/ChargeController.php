<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\ChargeType;
use App\Models\Charge;
use App\Models\Lease;
use App\Support\Money;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** Manual charges such as water and sanitation. Rent and deposit are generated automatically. */
final class ChargeController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'lease_id' => ['required', 'integer'],
            'type' => ['required', Rule::in([ChargeType::Water->value, ChargeType::Sanitation->value])],
            'period' => ['required', 'date_format:Y-m'],
            'amount' => ['required', 'numeric', 'gt:0'],
            'due_date' => ['required', 'date'],
            'description' => ['nullable', 'string', 'max:255'],
        ]);

        $lease = Lease::query()->findOrFail($data['lease_id']);
        Gate::authorize('manage', $lease);

        $period = Carbon::createFromFormat('Y-m', $data['period'])->startOfMonth()->toDateString();

        $exists = Charge::query()
            ->where('lease_id', $lease->id)
            ->where('type', $data['type'])
            ->where('period', $period)
            ->exists();

        if ($exists) {
            throw ValidationException::withMessages([
                'type' => 'A charge of this type already exists for that month.',
            ]);
        }

        Charge::query()->create([
            'lease_id' => $lease->id,
            'type' => $data['type'],
            'period' => $period,
            'description' => $data['description'] ?? null,
            'amount' => Money::toMinor($data['amount']),
            'due_date' => $data['due_date'],
        ]);

        return back();
    }
}
