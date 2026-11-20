<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_creates_a_cashier_account(): void
    {
        $this->post(route('register.post'), [
            'username' => 'Kasir Tes',
            'email' => 'kasir@example.test',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])
            ->assertRedirectToRoute('kasir.dashboard');

        $this->assertDatabaseHas('users', [
            'email' => 'kasir@example.test',
            'role' => 'kasir',
        ]);
    }

    public function test_manager_registration_creates_a_manager_account(): void
    {
        $this->post(route('register.manager.post'), [
            'username' => 'Manager Tes',
            'email' => 'manager@example.test',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])
            ->assertRedirect('/manager');

        $this->assertDatabaseHas('users', [
            'email' => 'manager@example.test',
            'role' => 'manager',
        ]);
    }
}
