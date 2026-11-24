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

    public function test_manager_registration_is_not_public(): void
    {
        $this->get('/register/manager')->assertNotFound();
        $this->post('/register/manager')->assertNotFound();
        $this->get('/manager/register')->assertNotFound();
    }
}
