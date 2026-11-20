<?php

namespace Database\Seeders;

use App\Models\Ingredient;
use App\Models\Menu;
use App\Models\MenuRecipe;
use Illuminate\Database\Seeder;

class MenuRecipeSeeder extends Seeder
{
    public function run(): void
    {
        $recipes = [
            'Kopi Jawa' => [
                ['ingredient' => 'Kopi Jawa', 'quantity' => 15],
                ['ingredient' => 'Air Panas', 'quantity' => 150],
            ],
            'Kopi Sunda' => [
                ['ingredient' => 'Kopi Sunda', 'quantity' => 18],
                ['ingredient' => 'Air Panas', 'quantity' => 150],
            ],
            'Kopi Batak' => [
                ['ingredient' => 'Kopi Mandailing', 'quantity' => 15],
                ['ingredient' => 'Air Panas', 'quantity' => 120],
            ],
            'Kopi Bali' => [
                ['ingredient' => 'Kopi Kintamani', 'quantity' => 20],
                ['ingredient' => 'Air V60', 'quantity' => 180],
            ],
            'Mie Sumatra' => [
                ['ingredient' => 'Mie', 'quantity' => 1],
                ['ingredient' => 'Bumbu Rempah', 'quantity' => 10],
                ['ingredient' => 'Telur', 'quantity' => 1],
            ],
            'Cilung Papua' => [
                ['ingredient' => 'Tepung Tapioka', 'quantity' => 50],
                ['ingredient' => 'Telur Kocok', 'quantity' => 1],
                ['ingredient' => 'Bumbu Tabur', 'quantity' => 5],
            ],
        ];

        foreach ($recipes as $menuName => $items) {
            $menu = Menu::where('name', $menuName)->first();
            if (! $menu) {
                continue;
            }

            foreach ($items as $item) {
                $ingredient = Ingredient::where('name', $item['ingredient'])->first();
                if (! $ingredient) {
                    continue;
                }

                MenuRecipe::updateOrCreate(
                    [
                        'menu_id' => $menu->id,
                        'ingredient_id' => $ingredient->id,
                    ],
                    [
                        'quantity' => $item['quantity'],
                    ]
                );
            }
        }
    }
}