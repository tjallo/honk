<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const array KEYS = [
        'Fuel' => 'fuel',
        'Maintenance' => 'maintenance',
        'Parts' => 'parts',
        'Road tax' => 'road_tax',
        'Insurance' => 'insurance',
        'APK' => 'apk',
        'Other' => 'other',
    ];

    public function up(): void
    {
        Schema::table('categories', function (Blueprint $table): void {
            $table->string('translation_key')->nullable();
        });

        foreach (self::KEYS as $name => $key) {
            DB::table('categories')->where('name', $name)->update(['translation_key' => $key]);
        }
    }

    public function down(): void
    {
        Schema::table('categories', fn (Blueprint $table) => $table->dropColumn('translation_key'));
    }
};
