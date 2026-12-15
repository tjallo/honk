<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->string('role')->default('user')->index();
            $table->timestamp('suspended_at')->nullable();
            $table->string('suspension_reason', 500)->nullable();
            // Null means: the default from config('honk.limits.storage_bytes').
            $table->unsignedBigInteger('storage_quota_bytes')->nullable();
        });

        Schema::table('attachments', function (Blueprint $table): void {
            $table->index(['user_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::table('attachments', function (Blueprint $table): void {
            $table->dropIndex(['user_id', 'status']);
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->dropIndex(['role']);
            $table->dropColumn(['role', 'suspended_at', 'suspension_reason', 'storage_quota_bytes']);
        });
    }
};
