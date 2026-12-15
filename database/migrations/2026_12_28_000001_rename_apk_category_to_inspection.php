<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('categories')->where('translation_key', 'apk')->update(['translation_key' => 'inspection', 'name' => 'Inspection']);
    }

    public function down(): void
    {
        DB::table('categories')->where('translation_key', 'inspection')->update(['translation_key' => 'apk', 'name' => 'APK']);
    }
};
