<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('ingredients', function (Blueprint $table) {
            $table->id('id');
            $table->string('kode');
            $table->string('name')->unique();
            $table->enum('unit', ['g', 'ml', 'pcs']);
            $table->decimal('stock');
            $table->decimal('minimum_stock');
            $table->decimal('harga_bahan_terakhir');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ingredients');
    }
};
