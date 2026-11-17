<?php

namespace Database\Seeders;

use App\Models\Customer;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserAndCustomerSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Akun Staf (Manajer & Kasir)
        User::updateOrCreate(
            ['email' => 'manajer@senja.com'],
            [
                'username'     => 'Budi Santoso',
                'role'     => 'manajer',
                'password' => Hash::make('manajer123'),
            ]
        );

        User::updateOrCreate(
            ['email' => 'kasir@senja.com'],
            [
                'username'     => 'Sri Singsih',
                'role'     => 'kasir',
                'password' => Hash::make('kasir123'),
            ]
        );

        // 2. Akun Pelanggan Dummy (Untuk tes Reset Password di halaman Kasir)
        Customer::updateOrCreate(
            ['phone' => '081234567890'],
            [
                'name'                 => 'Bayu Kecelup',
                'password'             => Hash::make('pelanggan123'),
                'must_change_password' => false,
            ]
        );

        Customer::updateOrCreate(
            ['phone' => '089876543210'],
            [
                'name'                 => 'Rini Azkiya',
                'password'             => Hash::make('pelanggan123'),
                'must_change_password' => false,
            ]
        );
    }
}