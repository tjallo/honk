<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // The defaults are what every existing user has seen so far.
        Schema::table('users', function (Blueprint $table): void {
            $table->string('timezone')->default('Europe/Amsterdam');
            $table->string('currency', 3)->default('EUR');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn(['timezone', 'currency']);
        });
    }
};
