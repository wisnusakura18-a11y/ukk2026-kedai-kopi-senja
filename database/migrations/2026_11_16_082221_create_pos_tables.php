<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Tabel Menus (menyimpan HPP, margin, resep yang akan disembunyikan dari kasir)
        Schema::create('menus', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->text('description')->nullable();
            $table->enum('category', ['minuman', 'snack']);
            $table->decimal('price', 10, 2);
            // Kolom rahasia (hanya untuk Owner/Admin)
            $table->text('recipe')->nullable();
            $table->decimal('hpp', 10, 2)->default(0);
            $table->decimal('margin', 10, 2)->default(0);
            $table->timestamps();
        });

        // Tabel Orders
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('order_code')->unique();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete(); // Kasir yang bertugas
            $table->integer('table_number');
            $table->string('customer_name');
            $table->decimal('subtotal', 10, 2);
            $table->decimal('service_fee', 10, 2);
            $table->decimal('tax', 10, 2);
            $table->decimal('total_amount', 10, 2);
            $table->enum('payment_method', ['tunai', 'qris']);
            $table->enum('status', ['pending', 'diproses', 'selesai', 'dibatalkan'])->default('pending');
            $table->timestamps();
        });

        // Tabel Order Details
        Schema::create('order_details', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
            $table->foreignId('menu_id')->constrained('menus')->cascadeOnDelete();
            $table->integer('quantity');
            $table->decimal('price', 10, 2);
            $table->string('note')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_details');
        Schema::dropIfExists('orders');
        Schema::dropIfExists('menus');
    }
};
