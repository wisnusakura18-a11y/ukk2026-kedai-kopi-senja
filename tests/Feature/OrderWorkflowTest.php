<?php

namespace Tests\Feature;

use App\Models\Ingredient;
use App\Models\Menu;
use App\Models\MenuRecipe;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_database_seeder_creates_menus_and_recipes(): void
    {
        $this->seed();

        $this->assertDatabaseCount('menus', 6);
        $this->assertDatabaseHas('menu_recipes', [
            'menu_id' => Menu::where('name', 'Kopi Jawa')->value('id'),
            'quantity' => 15,
        ]);
    }

    public function test_cashier_pages_render_with_the_shared_navigation(): void
    {
        $this->actingAs($this->createCashier());

        foreach ([
            'kasir.dashboard',
            'kasir.pesanan',
            'kasir.laporan',
            'kasir.reset-password',
            'kasir.password.edit',
        ] as $route) {
            $this->get(route($route))
                ->assertOk()
                ->assertSee('Laporan Penjualan');
        }
    }

    public function test_order_reserves_recipe_stock_and_cancellation_restores_it(): void
    {
        $cashier = $this->createCashier();
        [$menu, $ingredient] = $this->createMenuWithIngredient(stock: 100, recipeQuantity: 5);

        $this->actingAs($cashier)
            ->postJson(route('kasir.pesanan.store'), [
                'order_code' => '#RSJ-123-ABC',
                'table_number' => 1,
                'customer_name' => 'Pelanggan',
                'payment_method' => 'tunai',
                'items' => [['id' => $menu->id, 'qty' => 2]],
            ])
            ->assertOk()
            ->assertJsonPath('success', true);

        $order = Order::query()->firstOrFail();
        $this->assertSame('90.00', $ingredient->fresh()->stock);
        $this->assertSame('200.00', $order->subtotal);
        $this->assertSame('10.00', $order->service_fee);
        $this->assertSame('20.00', $order->tax);

        $this->actingAs($cashier)
            ->get(route('kasir.laporan'))
            ->assertOk()
            ->assertSee('Menu Tes')
            ->assertSee('Rp 200');

        $this->actingAs($cashier)
            ->patch(route('kasir.pesanan.batal', $order->id))
            ->assertRedirect();

        $this->assertSame('100.00', $ingredient->fresh()->stock);
        $this->assertSame('dibatalkan', $order->fresh()->status);
    }

    public function test_order_rejects_combined_item_quantities_that_exceed_stock(): void
    {
        $cashier = $this->createCashier();
        [$firstMenu, $ingredient] = $this->createMenuWithIngredient(stock: 6, recipeQuantity: 4);
        $secondMenu = Menu::create([
            'name' => 'Menu Kedua',
            'category' => 'minuman',
            'price' => 50,
            'is_active' => true,
        ]);
        MenuRecipe::create([
            'menu_id' => $secondMenu->id,
            'ingredient_id' => $ingredient->id,
            'quantity' => 4,
        ]);

        $this->actingAs($cashier)
            ->postJson(route('kasir.pesanan.store'), [
                'order_code' => '#RSJ-456-DEF',
                'table_number' => 2,
                'customer_name' => 'Pelanggan',
                'payment_method' => 'qris',
                'items' => [
                    ['id' => $firstMenu->id, 'qty' => 1],
                    ['id' => $secondMenu->id, 'qty' => 1],
                ],
            ])
            ->assertUnprocessable()
            ->assertJsonPath('success', false);

        $this->assertSame('6.00', $ingredient->fresh()->stock);
        $this->assertDatabaseCount('orders', 0);
    }

    private function createCashier(): User
    {
        return User::create([
            'username' => 'kasir',
            'email' => 'kasir@example.test',
            'role' => 'kasir',
            'password' => 'password',
        ]);
    }

    private function createMenuWithIngredient(float $stock, float $recipeQuantity): array
    {
        $ingredient = Ingredient::create([
            'kode' => 'BHN-TEST',
            'name' => 'Bahan Tes',
            'unit' => 'g',
            'stock' => $stock,
            'minimum_stock' => 1,
            'harga_bahan_terakhir' => 10,
        ]);

        $menu = Menu::create([
            'name' => 'Menu Tes',
            'category' => 'minuman',
            'price' => 100,
            'is_active' => true,
        ]);

        MenuRecipe::create([
            'menu_id' => $menu->id,
            'ingredient_id' => $ingredient->id,
            'quantity' => $recipeQuantity,
        ]);

        return [$menu, $ingredient];
    }
}
