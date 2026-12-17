<?php

declare(strict_types=1);

use App\Http\Controllers\ChargeController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\LeaseController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\PropertyController;
use App\Http\Controllers\PropertyManagerController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\TenantController;
use App\Http\Controllers\TicketController;
use App\Http\Controllers\UnitController;
use App\Http\Middleware\EnsureStaff;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified'])->group(function (): void {
    // Everyone: landlords, managers and tenants.
    Route::get('dashboard', DashboardController::class)->name('dashboard');

    Route::get('tickets', [TicketController::class, 'index'])->name('tickets.index');
    Route::post('tickets', [TicketController::class, 'store'])->name('tickets.store');
    Route::get('tickets/{ticket}', [TicketController::class, 'show'])->name('tickets.show');
    Route::post('tickets/{ticket}/comments', [TicketController::class, 'comment'])->name('tickets.comment');
    Route::post('tickets/{ticket}/status', [TicketController::class, 'status'])->name('tickets.status');
    Route::post('tickets/{ticket}/assign', [TicketController::class, 'assign'])->name('tickets.assign');
    Route::post('tickets/{ticket}/escalate', [TicketController::class, 'escalate'])->name('tickets.escalate');

    // Landlords and managers only.
    Route::middleware(EnsureStaff::class)->group(function (): void {
        Route::resource('properties', PropertyController::class)->only(['index', 'store', 'show']);
        Route::post('properties/{property}/units', [UnitController::class, 'store'])->name('properties.units.store');
        Route::post('properties/{property}/managers', [PropertyManagerController::class, 'store'])->name('properties.managers.store');
        Route::delete('properties/{property}/managers/{user}', [PropertyManagerController::class, 'destroy'])->name('properties.managers.destroy');

        Route::get('tenants', [TenantController::class, 'index'])->name('tenants.index');
        Route::post('tenants', [TenantController::class, 'store'])->name('tenants.store');
        Route::post('tenants/{tenant}/invite', [TenantController::class, 'invite'])->name('tenants.invite');

        Route::get('leases/create', [LeaseController::class, 'create'])->name('leases.create');
        Route::post('leases', [LeaseController::class, 'store'])->name('leases.store');
        Route::post('leases/{lease}/end', [LeaseController::class, 'end'])->name('leases.end');

        Route::get('payments', [PaymentController::class, 'index'])->name('payments.index');
        Route::post('payments', [PaymentController::class, 'store'])->name('payments.store');
        Route::post('charges', [ChargeController::class, 'store'])->name('charges.store');

        Route::get('reports/monthly', [ReportController::class, 'monthly'])->name('reports.monthly');
    });
});
