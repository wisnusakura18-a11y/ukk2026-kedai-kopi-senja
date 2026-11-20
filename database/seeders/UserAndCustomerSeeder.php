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
        User::updateOrCreate(
            ['email' => 'manager@senja.com'],
            [
                'username' => 'Budi Santoso',
                'role'     => 'manager',
                'password' => Hash::make('manager123'),
            ]
        );

        User::updateOrCreate(
            ['email' => 'kasir@senja.com'],
            [
                'username' => 'Sri Singsih',
                'role'     => 'kasir',
                'password' => Hash::make('kasir123'),
            ]
        );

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