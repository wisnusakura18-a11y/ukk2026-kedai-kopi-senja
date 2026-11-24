<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ingredients', function (Blueprint $table): void {
            $table->decimal('stock', 14, 6)->change();
            $table->decimal('minimum_stock', 14, 6)->change();
        });

        Schema::table('stock_entries', function (Blueprint $table): void {
            $table->decimal('quantity', 14, 6)->change();
        });
    }

    public function down(): void
    {
        // Keep the higher precision to avoid truncating stock already consumed in fractional units.
    }
};
