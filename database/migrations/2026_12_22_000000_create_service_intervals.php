<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('service_intervals', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('vehicle_id')->constrained()->cascadeOnDelete();
            $table->string('name', 100);
            $table->unsignedInteger('every_km')->nullable();
            $table->unsignedSmallInteger('every_months')->nullable();
            $table->text('notes')->nullable();
            $table->string('notified_status', 20)->nullable(); // used by the daily reminder check
            $table->timestamps();
        });

        Schema::table('maintenance_records', function (Blueprint $table): void {
            $table->date('date')->nullable()->change();
            $table->foreignId('expense_id')->nullable()->change();
            $table->boolean('by_previous_owner')->default(false);
        });

        // After the rebuild above, so it never has rows that the rebuild could cascade away.
        Schema::create('maintenance_record_service_interval', function (Blueprint $table): void {
            $table->foreignId('maintenance_record_id')->constrained()->cascadeOnDelete();
            $table->foreignId('service_interval_id')->constrained()->cascadeOnDelete();
            $table->primary(['maintenance_record_id', 'service_interval_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('maintenance_record_service_interval');
        Schema::dropIfExists('service_intervals');

        Schema::table('maintenance_records', fn (Blueprint $table) => $table->dropColumn('by_previous_owner'));

        // Assumes there are no records without a date or cost.
        Schema::table('maintenance_records', function (Blueprint $table): void {
            $table->date('date')->nullable(false)->change();
            $table->foreignId('expense_id')->nullable(false)->change();
        });
    }
};
