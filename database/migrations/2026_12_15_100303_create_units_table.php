<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('units', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('property_id')->constrained()->restrictOnDelete();
            $table->string('label');
            $table->unsignedBigInteger('rent_amount')->default(0); // minor units
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->unique(['property_id', 'label']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('units');
    }
};
