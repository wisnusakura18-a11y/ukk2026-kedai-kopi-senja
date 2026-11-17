<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Buat tabel khusus Pelanggan APK (jika belum terbuat saat gagal tadi)
        if (!Schema::hasTable('customers')) {
            Schema::create('customers', function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->string('phone', 15)->unique();
                $table->string('password');
                $table->boolean('must_change_password')->default(false);
                $table->timestamps();
            });
        }

        // 2. Ubah semua role lama ('admin' / 'pelanggan') menjadi 'kasir' agar tidak bentrok
        DB::table('users')
            ->whereNotIn('role', ['manajer', 'kasir'])
            ->update(['role' => 'kasir']);

        // 3. Sekarang aman mengubah enum role menjadi khusus staf ('manajer', 'kasir')
        Schema::table('users', function (Blueprint $table) {
            $table->enum('role', ['manajer', 'kasir'])->default('kasir')->change();
        });

        // 4. Tambahkan kolom customer_id pada tabel orders
        if (!Schema::hasColumn('orders', 'customer_id')) {
            Schema::table('orders', function (Blueprint $table) {
                $table->foreignId('customer_id')
                      ->nullable()
                      ->after('user_id')
                      ->constrained('customers')
                      ->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropForeign(['customer_id']);
            $table->dropColumn('customer_id');
        });

        Schema::dropIfExists('customers');
    }
};