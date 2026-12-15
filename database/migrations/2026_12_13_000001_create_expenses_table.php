<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('expenses', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('category_id')->constrained();
            $table->foreignId('vehicle_id')->nullable()->constrained()->cascadeOnDelete();
            // The foreign key is added once recurring_expenses exists (Postgres needs the table first).
            $table->unsignedBigInteger('recurring_expense_id')->nullable();
            $table->date('period_date')->nullable();
            $table->date('date');
            $table->integer('amount_cents');
            $table->string('description')->nullable();
            $table->timestamps();

            $table->unique(['recurring_expense_id', 'period_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('expenses');
    }
};
