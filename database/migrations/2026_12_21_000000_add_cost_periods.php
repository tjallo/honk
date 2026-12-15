<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('expenses', function (Blueprint $table): void {
            $table->date('covers_from')->nullable();
            $table->date('covers_to')->nullable();
        });

        Schema::table('recurring_expenses', function (Blueprint $table): void {
            $table->string('paid', 20)->default('in_advance');
        });
    }

    public function down(): void
    {
        Schema::table('expenses', fn (Blueprint $table) => $table->dropColumn(['covers_from', 'covers_to']));
        Schema::table('recurring_expenses', fn (Blueprint $table) => $table->dropColumn('paid'));
    }
};
