<?php

declare(strict_types=1);

use App\Actions\CreateLease;
use App\Actions\GenerateMonthlyCharges;
use App\Actions\RecordPayment;
use App\Enums\ChargeType;
use App\Enums\PaymentMethod;
use App\Enums\TicketStatus;
use App\Enums\UserType;
use App\Models\Charge;
use App\Models\Lease;
use App\Models\Property;
use App\Models\Tenant;
use App\Models\Ticket;
use App\Models\Unit;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Validation\ValidationException;

function makeUser(UserType $type): User
{
    $user = User::factory()->create();
    $user->type = $type;
    $user->save();

    return $user;
}

/** @return array{owner: User, property: Property, unit: Unit, tenant: Tenant} */
function makeSetup(int $rent = 100_000): array
{
    $owner = makeUser(UserType::Owner);
    $property = Property::create(['owner_id' => $owner->id, 'name' => 'Sunrise Apartments']);
    $unit = $property->units()->create(['label' => 'A1', 'rent_amount' => $rent]);
    $tenant = Tenant::create(['created_by' => $owner->id, 'name' => 'Jane Tenant']);

    return compact('owner', 'property', 'unit', 'tenant');
}

function leaseData(int $rent = 100_000, int $deposit = 100_000): array
{
    return ['start_date' => '2026-12-01', 'end_date' => null, 'rent_amount' => $rent, 'deposit_amount' => $deposit, 'due_day' => 5];
}

beforeEach(fn () => Carbon::setTestNow('2026-12-15 10:00:00'));

it('creates a lease with a payment reference, a deposit charge and the first rent charge', function () {
    ['unit' => $unit, 'tenant' => $tenant] = makeSetup();

    $lease = app(CreateLease::class)->handle($unit, $tenant, leaseData());

    expect($lease->payment_reference)->toStartWith('RNT-')
        ->and($lease->charges)->toHaveCount(2)
        ->and($lease->charges->pluck('type')->all())->toContain(ChargeType::Rent, ChargeType::Deposit)
        ->and($unit->activeLease()->exists())->toBeTrue();
});

it('refuses a second active lease on the same unit', function () {
    ['unit' => $unit, 'tenant' => $tenant] = makeSetup();
    $create = app(CreateLease::class);

    $create->handle($unit, $tenant, leaseData());

    expect(fn () => $create->handle($unit, $tenant, leaseData()))->toThrow(ValidationException::class);
});

it('generates monthly charges idempotently', function () {
    ['unit' => $unit, 'tenant' => $tenant] = makeSetup();
    app(CreateLease::class)->handle($unit, $tenant, leaseData(deposit: 0));

    $january = Carbon::parse('2027-01-01');
    $generate = app(GenerateMonthlyCharges::class);

    expect($generate->handle($january))->toBe(1)
        ->and($generate->handle($january))->toBe(0)
        ->and(Charge::where('type', ChargeType::Rent->value)->count())->toBe(2);
});

it('allocates payments to the oldest charges first and keeps partial payments', function () {
    ['unit' => $unit, 'tenant' => $tenant, 'owner' => $owner] = makeSetup();
    $lease = app(CreateLease::class)->handle($unit, $tenant, leaseData()); // deposit 1000.00 + rent 1000.00
    $record = app(RecordPayment::class);

    // Deposit is due on the start date, rent on the 5th, so deposit is settled first.
    $record->handle($lease, 150_000, PaymentMethod::Cash, now(), $owner);

    $charges = $lease->charges()->withPaid()->orderBy('due_date')->get();

    expect($charges[0]->type)->toBe(ChargeType::Deposit)
        ->and($charges[0]->balance())->toBe(0)
        ->and($charges[1]->paidAmount())->toBe(50_000)
        ->and($lease->balance())->toBe(50_000);
});

it('scopes properties to the owner and assigned managers', function () {
    ['owner' => $owner, 'property' => $property] = makeSetup();
    $other = Property::create(['owner_id' => $owner->id, 'name' => 'Other block']);
    $manager = makeUser(UserType::Manager);
    $property->managers()->attach($manager);

    expect(Property::visibleTo($owner)->count())->toBe(2)
        ->and(Property::visibleTo($manager)->pluck('id')->all())->toBe([$property->id])
        ->and($manager->canManage($other))->toBeFalse();
});

it('blocks tenants from staff pages', function () {
    $tenantUser = makeUser(UserType::Tenant);

    $this->actingAs($tenantUser)->get('/properties')->assertForbidden();
    $this->actingAs($tenantUser)->get('/payments')->assertForbidden();
});

it('only allows valid ticket transitions and logs them', function () {
    ['unit' => $unit, 'tenant' => $tenant, 'owner' => $owner] = makeSetup();
    $ticket = Ticket::create([
        'unit_id' => $unit->id, 'tenant_id' => $tenant->id, 'created_by' => $owner->id,
        'title' => 'Leaking tap', 'description' => 'Kitchen', 'status' => TicketStatus::Open,
    ]);

    expect(fn () => $ticket->transitionTo(TicketStatus::Resolved, $owner))->toThrow(ValidationException::class);

    $ticket->transitionTo(TicketStatus::InProgress, $owner);
    $ticket->transitionTo(TicketStatus::Resolved, $owner);

    expect($ticket->fresh()->status)->toBe(TicketStatus::Resolved)
        ->and($ticket->fresh()->resolved_at)->not->toBeNull()
        ->and($ticket->comments()->where('is_event', true)->count())->toBe(2);
});
