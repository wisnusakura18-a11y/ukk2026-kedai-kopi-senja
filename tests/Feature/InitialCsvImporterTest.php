<?php

namespace Tests\Feature;

use App\Models\Ingredient;
use App\Models\Menu;
use App\Models\MenuRecipe;
use App\Services\InitialCsvImporter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InitialCsvImporterTest extends TestCase
{
    use RefreshDatabase;

    public function test_ingredient_import_normalizes_units_and_starts_minimum_stock_at_zero(): void
    {
        $path = $this->createCsv(
            "kode,nama_bahan,satuan,stok_awal,batas_minimum,harga_per_satuan\n"
                ."BHN-COFFEE,Biji Kopi,kilogram,5,700,180000\n"
                ."BHN-MILK,Susu UHT,L,1.5,900,20000\n"
                ."BHN-CUP,Gelas,pcs,10,4,1000\n",
        );

        try {
            $result = app(InitialCsvImporter::class)->importIngredients($path);
        } finally {
            unlink($path);
        }

        $this->assertSame(3, $result['imported']);
        $this->assertDatabaseHas('ingredients', [
            'name' => 'Biji Kopi',
            'unit' => 'kg',
            'stock' => 5,
            'minimum_stock' => 0,
            'harga_bahan_terakhir' => 180000,
        ]);
        $this->assertDatabaseHas('ingredients', [
            'name' => 'Susu UHT',
            'unit' => 'liter',
            'stock' => 1.5,
            'minimum_stock' => 0,
            'harga_bahan_terakhir' => 20000,
        ]);
        $this->assertDatabaseHas('ingredients', [
            'name' => 'Gelas',
            'unit' => 'pcs',
            'minimum_stock' => 0,
        ]);
    }

    public function test_recipe_import_matches_typos_and_skips_unknown_ingredients(): void
    {
        $ingredient = Ingredient::create([
            'kode' => 'BHN-COFFEE',
            'name' => 'Biji Kopi',
            'unit' => 'kg',
            'stock' => 5,
            'minimum_stock' => 0,
            'harga_bahan_terakhir' => 180000,
        ]);
        $menu = Menu::create([
            'kode' => 'MNU-LATTE',
            'name' => 'Latte',
            'category' => 'minuman',
            'price' => 20000,
            'is_active' => true,
        ]);
        $path = $this->createCsv(
            "kode_menu,nama_menu,nama_bahan,takaran,satuan\n"
                ."MNU-LATTE,Latte,Biji Kpoi,18,g\n"
                ."MNU-LATTE,Latte,Bahan Misterius,10,g\n",
        );

        try {
            $result = app(InitialCsvImporter::class)->importRecipes($path);
        } finally {
            unlink($path);
        }

        $this->assertSame(1, $result['imported']);
        $this->assertSame(1, count($result['corrected']));
        $this->assertSame(1, count($result['skipped']));
        $this->assertStringContainsString('Bahan "Bahan Misterius" tidak dikenal', $result['skipped'][0]);
        $this->assertDatabaseHas('menu_recipes', [
            'menu_id' => $menu->id,
            'ingredient_id' => $ingredient->id,
            'quantity' => 18,
        ]);
        $this->assertSame(3240.0, $menu->fresh()->calculateHppFromRecipes());
        $this->assertSame(1, MenuRecipe::query()->count());
    }

    private function createCsv(string $contents): string
    {
        $path = tempnam(sys_get_temp_dir(), 'initial-csv-');
        file_put_contents($path, $contents);

        return $path;
    }
}
