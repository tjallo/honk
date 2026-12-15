<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['fuel_entries', 'odometer_readings'] as $name) {
            Schema::table($name, function (Blueprint $table): void {
                $table->text('notes')->nullable()->change();
            });
        }
    }

    public function down(): void
    {
        foreach (['fuel_entries', 'odometer_readings'] as $name) {
            Schema::table($name, function (Blueprint $table): void {
                $table->string('notes')->nullable()->change();
            });
        }
    }
};
