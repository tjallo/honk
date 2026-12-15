<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('recurring_expenses', function (Blueprint $table): void {
            $table->date('closed_on')->nullable();
            $table->date('end_date_before_close')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('recurring_expenses', function (Blueprint $table): void {
            $table->dropColumn(['closed_on', 'end_date_before_close']);
        });
    }
};
