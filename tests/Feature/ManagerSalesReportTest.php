<?php

namespace Tests\Feature;

use App\Models\Ingredient;
use App\Models\Menu;
use App\Models\MenuRecipe;
use App\Models\Order;
use App\Models\OrderDetail;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ManagerSalesReportTest extends TestCase
{
    use RefreshDatabase;

    public function test_manager_report_shows_sales_history_low_stock_and_menu_costs(): void
    {
        $manager = User::create([
            'username' => 'manager',
            'email' => 'manager@example.test',
            'role' => 'manager',
            'password' => 'password',
        ]);
        $ingredient = Ingredient::create([
            'kode' => 'BHN-REPORT',
            'name' => 'Bahan Laporan',
            'unit' => 'g',
            'stock' => 0.5,
            'minimum_stock' => 1,
            'harga_bahan_terakhir' => 20,
        ]);
        $menu = Menu::create([
            'name' => 'Menu Laporan',
            'category' => 'minuman',
            'price' => 100,
            'is_active' => true,
        ]);
        MenuRecipe::create([
            'menu_id' => $menu->id,
            'ingredient_id' => $ingredient->id,
            'quantity' => 2,
        ]);

        $completedOrder = $this->createOrder($manager, 'ORD-SELESAI', 'selesai', 220);
        OrderDetail::create([
            'order_id' => $completedOrder->id,
            'menu_id' => $menu->id,
            'quantity' => 2,
            'price' => 100,
        ]);

        $cancelledOrder = $this->createOrder($manager, 'ORD-BATAL', 'dibatalkan', 330);
        OrderDetail::create([
            'order_id' => $cancelledOrder->id,
            'menu_id' => $menu->id,
            'quantity' => 3,
            'price' => 100,
        ]);

        $this->actingAs($manager)
            ->get(route('filament.manager.pages.laporan-penjualan'))
            ->assertOk()
            ->assertSee('Laporan Penjualan per Menu')
            ->assertSee('Riwayat Pesanan')
            ->assertSee('ORD-SELESAI')
            ->assertSee('ORD-BATAL')
            ->assertSee('HPP & Margin Menu')
            ->assertSee('Bahan Menipis')
            ->assertSee('Menu Laporan')
            ->assertSee('Bahan Laporan')
            ->assertSee('0,500 g')
            ->assertSee('Rp 200')
            ->assertSee('Rp 40')
            ->assertSee('Rp 60');
    }

    private function createOrder(User $manager, string $code, string $status, int $total): Order
    {
        return Order::create([
            'order_code' => $code,
            'user_id' => $manager->id,
            'table_number' => 1,
            'customer_name' => 'Pelanggan Laporan',
            'subtotal' => $total,
            'service_fee' => 0,
            'tax' => 0,
            'total_amount' => $total,
            'payment_method' => 'tunai',
            'status' => $status,
        ]);
    }
}
