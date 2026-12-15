<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const array COLUMNS = [
        'make', 'model', 'year', 'tank_litres', 'purchase_date',
        'purchase_price_cents', 'sold_date', 'sale_price_cents',
    ];

    public function up(): void
    {
        Schema::table('vehicles', function (Blueprint $table): void {
            $table->string('make')->nullable();
            $table->string('model')->nullable();
            $table->unsignedSmallInteger('year')->nullable();
            $table->decimal('tank_litres', 6, 2)->nullable();
            $table->date('purchase_date')->nullable();
            $table->unsignedInteger('purchase_price_cents')->nullable();
            $table->date('sold_date')->nullable();
            $table->unsignedInteger('sale_price_cents')->nullable();
        });

        Schema::table('categories', function (Blueprint $table): void {
            $table->boolean('is_fixed')->default(false);
        });

        DB::table('categories')->whereIn('name', ['Road tax', 'Insurance'])->update(['is_fixed' => true]);
    }

    public function down(): void
    {
        Schema::table('vehicles', fn (Blueprint $table) => $table->dropColumn(self::COLUMNS));
        Schema::table('categories', fn (Blueprint $table) => $table->dropColumn('is_fixed'));
    }
};
