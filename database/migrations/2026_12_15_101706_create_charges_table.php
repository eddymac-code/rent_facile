<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('charges', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('lease_id')->constrained()->restrictOnDelete();
            $table->string('type');
            $table->date('period'); // first day of the month the charge belongs to
            $table->string('description')->nullable();
            $table->unsignedBigInteger('amount'); // minor units
            $table->date('due_date')->index();
            $table->timestamps();
            // Makes monthly generation idempotent. One charge per type per month in the MVP.
            $table->unique(['lease_id', 'type', 'period']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('charges');
    }
};
