<?php

namespace Tests\Feature;

use App\Models\Ingredient;
use App\Models\Menu;
use App\Models\MenuRecipe;
use App\Models\StockEntry;
use App\Models\User;
use App\Services\SupplierPriceSyncService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class StockAndSupplierTest extends TestCase
{
    use RefreshDatabase;

    public function test_low_stock_compares_purchase_stock_to_minimum_in_base_units(): void
    {
        $ingredient = $this->createIngredient('kg', stock: 0.4, minimumStock: 500);

        $this->assertSame(400.0, $ingredient->stock_in_base_unit);
        $this->assertTrue($ingredient->isLowStock());
        $this->assertSame(1, Ingredient::query()->lowStock()->count());

        $ingredient->update(['stock' => 0.6]);

        $this->assertFalse($ingredient->fresh()->isLowStock());
        $this->assertSame(0, Ingredient::query()->lowStock()->count());
    }

    public function test_stock_entry_adds_quantity_and_records_manual_price_date(): void
    {
        $ingredient = $this->createIngredient('liter', stock: 0.3, minimumStock: 0);
        $user = User::create([
            'username' => 'manager',
            'email' => 'manager@example.test',
            'role' => 'manager',
            'password' => 'password',
        ]);

        StockEntry::create([
            'ingredient_id' => $ingredient->id,
            'user_id' => $user->id,
            'quantity' => 0.2,
            'unit_price' => 24000,
            'entry_date' => '2026-11-23 09:30:00',
        ]);

        $ingredient->refresh();

        $this->assertSame('0.500000', $ingredient->stock);
        $this->assertSame('24000.00', $ingredient->harga_bahan_terakhir);
        $this->assertSame('2026-11-23', $ingredient->harga_diperbarui_pada->format('Y-m-d'));
        $this->assertDatabaseCount('stock_entries', 1);
    }

    public function test_supplier_prices_use_server_api_key_and_convert_to_purchase_unit(): void
    {
        $ingredient = $this->createIngredient('kg', stock: 5, minimumStock: 0, unitPrice: 180000);
        $menu = Menu::create([
            'name' => 'Espresso',
            'category' => 'minuman',
            'price' => 10000,
            'is_active' => true,
        ]);
        MenuRecipe::create([
            'menu_id' => $menu->id,
            'ingredient_id' => $ingredient->id,
            'quantity' => 18,
        ]);
        Config::set('services.supplier.url', 'https://supplier.test/kafe');
        Config::set('services.supplier.key', 'test-api-key');

        Http::fake(fn (Request $request) => Http::response([
            'diperbarui' => '2026-11-01',
            'data' => [[
                'kode' => $ingredient->kode,
                'nama' => $ingredient->name,
                'satuan_dasar' => 'g',
                'harga_per_satuan' => 185.4,
            ]],
        ]));

        $result = app(SupplierPriceSyncService::class)->sync();

        $this->assertTrue($result['success']);
        $this->assertSame(1, $result['updated']);
        $this->assertSame(0, $result['skipped']);
        $this->assertSame('2026-11-01', $ingredient->fresh()->harga_diperbarui_pada->format('Y-m-d'));
        $this->assertSame('185400.00', $ingredient->fresh()->harga_bahan_terakhir);
        $this->assertEquals(3337.2, $menu->fresh()->calculateHppFromRecipes());

        Http::assertSent(fn (Request $request): bool => $request->url() === 'https://supplier.test/kafe/harga-bahan'
            && $request->hasHeader('X-API-Key', 'test-api-key'));
    }

    public function test_supplier_authentication_failure_keeps_last_price_and_date(): void
    {
        $ingredient = $this->createIngredient('kg', stock: 5, minimumStock: 0, unitPrice: 180000);
        $ingredient->update(['harga_diperbarui_pada' => '2026-10-01']);
        Config::set('services.supplier.url', 'https://supplier.test/kafe');
        Config::set('services.supplier.key', 'test-api-key');
        Http::fake(['*' => Http::response(['error' => 'API key tidak valid'], 401)]);

        $result = app(SupplierPriceSyncService::class)->sync();

        $this->assertFalse($result['success']);
        $this->assertStringContainsString('harga terakhir tetap digunakan', $result['message']);
        $this->assertSame('180000.00', $ingredient->fresh()->harga_bahan_terakhir);
        $this->assertSame('2026-10-01', $ingredient->fresh()->harga_diperbarui_pada->format('Y-m-d'));
    }

    private function createIngredient(
        string $unit,
        float $stock,
        float $minimumStock,
        float $unitPrice = 10,
    ): Ingredient {
        return Ingredient::create([
            'kode' => 'BHN-TEST',
            'name' => 'Bahan Tes',
            'unit' => $unit,
            'stock' => $stock,
            'minimum_stock' => $minimumStock,
            'harga_bahan_terakhir' => $unitPrice,
        ]);
    }
}
