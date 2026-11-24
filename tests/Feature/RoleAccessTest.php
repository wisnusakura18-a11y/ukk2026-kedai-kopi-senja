<?php

namespace Tests\Feature;

use App\Models\Ingredient;
use App\Models\Menu;
use App\Models\MenuRecipe;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoleAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_cashier_cannot_open_manager_pages_by_direct_url(): void
    {
        $cashier = $this->createUser('kasir');

        $this->actingAs($cashier);

        foreach ([
            '/manager/ingredients',
            '/manager/menus',
            '/manager/menu-recipes',
            '/manager/stock-entries',
            '/manager/laporan-penjualan',
        ] as $path) {
            $this->get($path)->assertForbidden();
        }
    }

    public function test_manager_cannot_open_cashier_pages_or_submit_order_actions(): void
    {
        $manager = $this->createUser('manager');

        $this->actingAs($manager)
            ->get('/kasir/dashboard')
            ->assertForbidden();

        $this->get('/kasir/pesanan')->assertForbidden();
        $this->get('/kasir/pesanan/1/struk')->assertForbidden();
        $this->get('/kasir/laporan')->assertNotFound();

        $this->postJson('/kasir/pesanan', [])->assertForbidden();
        $this->patch('/kasir/pesanan/1/status', ['status' => 'diproses'])->assertForbidden();
        $this->patch('/kasir/pesanan/1/batal')->assertForbidden();

        $this->assertDatabaseCount('orders', 0);
    }

    public function test_manager_can_open_manager_panel_but_cannot_self_register_as_manager(): void
    {
        $manager = $this->createUser('manager');

        $this->actingAs($manager)
            ->get('/manager/ingredients')
            ->assertOk();

        $this->get('/manager/register')->assertNotFound();
        $this->get('/register/manager')->assertNotFound();
    }

    public function test_cashier_menu_does_not_render_recipe_or_cost_data(): void
    {
        $cashier = $this->createUser('kasir');
        $ingredient = Ingredient::create([
            'kode' => 'SECRET-01',
            'name' => 'Bahan Rahasia',
            'unit' => 'g',
            'stock' => 100,
            'minimum_stock' => 0,
            'harga_bahan_terakhir' => 900,
        ]);
        $menu = Menu::create([
            'name' => 'Menu Kasir',
            'category' => 'minuman',
            'price' => 1000,
            'is_active' => true,
        ]);
        MenuRecipe::create([
            'menu_id' => $menu->id,
            'ingredient_id' => $ingredient->id,
            'quantity' => 10,
        ]);

        $this->actingAs($cashier)
            ->get('/kasir/dashboard')
            ->assertOk()
            ->assertSee('Menu Kasir')
            ->assertDontSee('Bahan Rahasia')
            ->assertDontSee('HPP')
            ->assertDontSee('Margin');
    }

    private function createUser(string $role): User
    {
        return User::create([
            'username' => $role,
            'email' => "{$role}@example.test",
            'role' => $role,
            'password' => 'password',
        ]);
    }
}
