<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Self-registered accounts are landlords. Managers and tenants are invited.
        Schema::table('users', function (Blueprint $table): void {
            $table->string('type')->default('owner')->index();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn('type');
        });
    }
};
