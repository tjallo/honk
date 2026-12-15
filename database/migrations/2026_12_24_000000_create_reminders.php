<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reminders', function (Blueprint $table): void {
            $table->id();
            $table->morphs('remindable');
            $table->unsignedSmallInteger('amount');
            $table->string('unit', 10); // days | weeks | months
            $table->date('notified_for')->nullable();
            $table->timestamps();
        });

        Schema::table('recurring_expenses', function (Blueprint $table): void {
            $table->date('notified_for')->nullable();
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->boolean('notify_mail')->default(false);
            $table->boolean('notify_home_assistant')->default(false);
            $table->text('home_assistant_webhook_url')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn(['notify_mail', 'notify_home_assistant', 'home_assistant_webhook_url']));
        Schema::table('recurring_expenses', fn (Blueprint $table) => $table->dropColumn('notified_for'));
        Schema::dropIfExists('reminders');
    }
};
