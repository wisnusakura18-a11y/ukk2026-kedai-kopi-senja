<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        $nameKeys = [];

        foreach (DB::table('ingredients')->select(['id', 'name'])->get() as $ingredient) {
            $key = hash('sha256', Str::lower(trim((string) $ingredient->name)));

            if (isset($nameKeys[$key])) {
                throw new RuntimeException(
                    "Bahan dengan nama yang sama setelah normalisasi ditemukan pada ID "
                    ."{$nameKeys[$key]} dan {$ingredient->id}. Selesaikan duplikasi sebelum migrasi.",
                );
            }

            $nameKeys[$key] = $ingredient->id;
        }

        Schema::table('ingredients', function (Blueprint $table): void {
            $table->char('name_key', 64)->nullable();
        });

        foreach ($nameKeys as $key => $ingredientId) {
            DB::table('ingredients')
                ->where('id', $ingredientId)
                ->update(['name_key' => $key]);
        }

        Schema::table('ingredients', function (Blueprint $table): void {
            $table->unique('name_key', 'ingredients_name_key_unique');
        });
    }

    public function down(): void
    {
        Schema::table('ingredients', function (Blueprint $table): void {
            $table->dropUnique('ingredients_name_key_unique');
            $table->dropColumn('name_key');
        });
    }
};
