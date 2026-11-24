<?php

namespace Tests\Feature;

use App\Models\Ingredient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class IngredientNameTest extends TestCase
{
    use RefreshDatabase;

    public function test_ingredient_names_are_unique_ignoring_case_and_outer_whitespace(): void
    {
        $ingredient = Ingredient::create([
            'kode' => 'BHN-001',
            'name' => '  Susu UHT  ',
            'unit' => 'liter',
            'stock' => 1,
            'minimum_stock' => 0,
            'harga_bahan_terakhir' => 10000,
        ]);

        $this->assertSame('Susu UHT', $ingredient->fresh()->name);

        $this->expectException(ValidationException::class);

        Ingredient::create([
            'kode' => 'BHN-002',
            'name' => 'sUsU uht',
            'unit' => 'liter',
            'stock' => 1,
            'minimum_stock' => 0,
            'harga_bahan_terakhir' => 10000,
        ]);
    }

    public function test_ingredient_can_be_updated_without_conflicting_with_itself(): void
    {
        $ingredient = Ingredient::create([
            'kode' => 'BHN-001',
            'name' => 'Susu UHT',
            'unit' => 'liter',
            'stock' => 1,
            'minimum_stock' => 0,
            'harga_bahan_terakhir' => 10000,
        ]);

        $ingredient->update(['stock' => 2]);

        $this->assertSame('2.000000', $ingredient->fresh()->stock);
    }
}
