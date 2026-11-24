<?php

namespace Tests\Feature;

use App\Models\Ingredient;
use App\Models\Menu;
use App\Models\MenuRecipe;
use App\Models\Order;
use App\Models\User;
use App\Services\InitialCsvImporter;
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
            'kasir.reset-password',
            'kasir.password.edit',
        ] as $route) {
            $this->get(route($route))
                ->assertOk()
                ->assertSee('LOGOUT');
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
        $this->assertSame('90.000000', $ingredient->fresh()->stock);
        $this->assertSame('200.00', $order->subtotal);
        $this->assertSame('10.00', $order->service_fee);
        $this->assertSame('21.00', $order->tax);
        $this->assertSame('231.00', $order->total_amount);

        $this->actingAs($cashier)
            ->patch(route('kasir.pesanan.batal', $order->id))
            ->assertRedirect();

        $this->assertSame('100.000000', $ingredient->fresh()->stock);
        $this->assertSame('dibatalkan', $order->fresh()->status);
    }

    public function test_receipt_uses_correct_tax_order_and_keeps_original_menu_price(): void
    {
        $cashier = $this->createCashier();
        [$menu] = $this->createMenuWithIngredient(stock: 100, recipeQuantity: 1);
        $menu->update(['price' => 100000]);

        $this->actingAs($cashier)
            ->postJson(route('kasir.pesanan.store'), [
                'order_code' => '#RSJ-456-DEF',
                'table_number' => 2,
                'customer_name' => 'Pelanggan',
                'payment_method' => 'tunai',
                'items' => [['id' => $menu->id, 'qty' => 1]],
            ])
            ->assertOk()
            ->assertJsonPath('success', true);

        $order = Order::query()->with('details')->firstOrFail();
        $this->assertSame('100000.00', $order->subtotal);
        $this->assertSame('5000.00', $order->service_fee);
        $this->assertSame('10500.00', $order->tax);
        $this->assertSame('115500.00', $order->total_amount);
        $this->assertSame(100000.0, (float) $order->details->first()->price);

        $menu->update(['price' => 150000]);

        $this->actingAs($cashier)
            ->get(route('kasir.pesanan.struk', $order->id))
            ->assertOk()
            ->assertSee('@ Rp 100.000')
            ->assertSee('Rp 5.000')
            ->assertSee('Rp 10.500')
            ->assertSee('Rp 115.500')
            ->assertDontSee('Rp 150.000');
    }

    public function test_imported_recipe_in_grams_uses_kilogram_stock_correctly(): void
    {
        $cashier = $this->createCashier();
        [$menu, $ingredient] = $this->createMenuWithIngredient(
            stock: 5,
            recipeQuantity: 18,
            unit: 'kg',
            unitPrice: 180000,
        );

        $menu->load('recipes.ingredient');
        $this->assertSame(3240.0, $menu->calculateHppFromRecipes());

        $this->actingAs($cashier)
            ->get(route('kasir.dashboard'))
            ->assertOk()
            ->assertSee('PESAN')
            ->assertSee('Rp 100');

        $this->actingAs($cashier)
            ->postJson(route('kasir.pesanan.store'), [
                'order_code' => '#RSJ-789-GHI',
                'table_number' => 3,
                'customer_name' => 'Pelanggan',
                'payment_method' => 'tunai',
                'items' => [['id' => $menu->id, 'qty' => 1]],
            ])
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->assertSame('4.982000', $ingredient->fresh()->stock);
    }

    public function test_unsupported_ingredient_unit_is_unavailable_without_crashing(): void
    {
        $cashier = $this->createCashier();
        [$menu, $ingredient] = $this->createMenuWithIngredient(stock: 5, recipeQuantity: 18);
        Ingredient::query()->whereKey($ingredient->id)->update(['unit' => 'oz']);

        $this->actingAs($cashier)
            ->get(route('kasir.dashboard'))
            ->assertOk()
            ->assertSee('Satuan bahan tidak didukung')
            ->assertSee('HABIS');

        $this->actingAs($cashier)
            ->postJson(route('kasir.pesanan.store'), [
                'order_code' => '#RSJ-987-XYZ',
                'table_number' => 3,
                'customer_name' => 'Pelanggan',
                'payment_method' => 'tunai',
                'items' => [['id' => $menu->id, 'qty' => 1]],
            ])
            ->assertUnprocessable()
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'Satuan bahan "Bahan Tes" tidak didukung: oz.');
    }

    public function test_recipe_csv_quantity_is_normalized_to_the_ingredient_base_unit(): void
    {
        $ingredient = Ingredient::create([
            'kode' => 'BHN-COFFEE',
            'name' => 'Biji Kopi',
            'unit' => 'kg',
            'stock' => 5,
            'minimum_stock' => 1,
            'harga_bahan_terakhir' => 180000,
        ]);
        $menu = Menu::create([
            'kode' => 'MNU-ESPRESSO',
            'name' => 'Espresso',
            'category' => 'minuman',
            'price' => 100,
            'is_active' => true,
        ]);
        $csvPath = tempnam(sys_get_temp_dir(), 'recipes-');

        try {
            file_put_contents(
                $csvPath,
                "kode_menu,nama_bahan,takaran,satuan\nMNU-ESPRESSO,Biji Kopi,18,g\n",
            );
            $result = app(InitialCsvImporter::class)->importRecipes($csvPath);
        } finally {
            unlink($csvPath);
        }

        $this->assertSame(1, $result['imported']);
        $this->assertSame(18.0, (float) MenuRecipe::query()->value('quantity'));
        $this->assertSame(3240.0, $menu->fresh()->calculateHppFromRecipes());
        $this->assertSame('BHN-COFFEE', $ingredient->fresh()->kode);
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

        $this->assertSame('6.000000', $ingredient->fresh()->stock);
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

    private function createMenuWithIngredient(
        float $stock,
        float $recipeQuantity,
        string $unit = 'g',
        float $unitPrice = 10,
    ): array {
        $ingredient = Ingredient::create([
            'kode' => 'BHN-TEST',
            'name' => 'Bahan Tes',
            'unit' => $unit,
            'stock' => $stock,
            'minimum_stock' => 1,
            'harga_bahan_terakhir' => $unitPrice,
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
