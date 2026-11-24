<?php

namespace Tests\Unit;

use App\Models\Ingredient;
use App\Models\Menu;
use App\Models\MenuRecipe;
use Illuminate\Database\Eloquent\Collection;
use Tests\TestCase;

class MenuCostTest extends TestCase
{
    public function test_recipe_quantities_determine_menu_cost_and_margin(): void
    {
        $coffee = new Ingredient(['unit' => 'g', 'harga_bahan_terakhir' => 12]);
        $water = new Ingredient(['unit' => 'ml', 'harga_bahan_terakhir' => 2]);

        $coffeeRecipe = new MenuRecipe(['quantity' => 3]);
        $coffeeRecipe->setRelation('ingredient', $coffee);

        $waterRecipe = new MenuRecipe(['quantity' => 10]);
        $waterRecipe->setRelation('ingredient', $water);

        $menu = new Menu(['price' => 100]);
        $menu->setRelation('recipes', new Collection([$coffeeRecipe, $waterRecipe]));

        $this->assertSame(56.0, $menu->calculateHppFromRecipes());
        $this->assertSame(44.0, $menu->calculateMarginFromRecipes());
    }
}
