<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fuel_grades', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('name', 50);
            $table->timestamps();
            $table->unique(['user_id', 'name']);
        });

        Schema::table('fuel_entries', function (Blueprint $table): void {
            $table->unsignedInteger('odometer_km')->nullable()->change();
            $table->decimal('litres', 8, 3)->nullable()->change();
            $table->foreignId('expense_id')->nullable()->change();
            $table->boolean('is_full')->default(true);
            // Only used while the entry is a draft; on completion it moves to the expense.
            $table->integer('pending_amount_cents')->nullable();
            $table->foreignId('fuel_grade_id')->nullable()->constrained(); // restrict on delete
            $table->string('station', 100)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('fuel_entries', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('fuel_grade_id');
            $table->dropColumn(['is_full', 'pending_amount_cents', 'station']);
        });

        // Assumes there are no drafts: they have nothing to put in these columns.
        Schema::table('fuel_entries', function (Blueprint $table): void {
            $table->unsignedInteger('odometer_km')->nullable(false)->change();
            $table->decimal('litres', 8, 3)->nullable(false)->change();
            $table->foreignId('expense_id')->nullable(false)->change();
        });

        Schema::dropIfExists('fuel_grades');
    }
};
