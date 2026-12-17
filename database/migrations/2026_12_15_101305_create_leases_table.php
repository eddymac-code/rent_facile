<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('leases', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('unit_id')->constrained()->restrictOnDelete();
            $table->foreignId('tenant_id')->constrained()->restrictOnDelete();
            $table->date('start_date');
            $table->date('end_date')->nullable();
            $table->unsignedBigInteger('rent_amount');
            $table->unsignedBigInteger('deposit_amount')->default(0);
            $table->unsignedTinyInteger('due_day')->default(1);
            $table->string('status')->default('active')->index();
            // Quoted by the tenant when paying; used later to match bank transactions to this lease.
            $table->string('payment_reference')->unique();
            $table->timestamps();
        });

        // One active lease per unit, enforced by the database (MySQL has no partial indexes).
        if (in_array(DB::getDriverName(), ['pgsql', 'sqlite'], true)) {
            DB::statement("create unique index leases_one_active_per_unit on leases (unit_id) where status = 'active'");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('leases');
    }
};
