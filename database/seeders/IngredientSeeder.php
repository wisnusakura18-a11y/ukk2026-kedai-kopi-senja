<?php

namespace Database\Seeders;

use App\Models\Ingredient;
use Illuminate\Database\Seeder;

class IngredientSeeder extends Seeder
{
    public function run(): void
    {
        $ingredients = [
            ['kode' => 'BHN-01', 'name' => 'Kopi Jawa', 'unit' => 'g', 'stock' => 1000, 'minimum_stock' => 100, 'harga_bahan_terakhir' => 200],
            ['kode' => 'BHN-02', 'name' => 'Air Panas', 'unit' => 'ml', 'stock' => 10000, 'minimum_stock' => 1000, 'harga_bahan_terakhir' => 10],
            ['kode' => 'BHN-03', 'name' => 'Kopi Sunda', 'unit' => 'g', 'stock' => 1000, 'minimum_stock' => 100, 'harga_bahan_terakhir' => 250],
            ['kode' => 'BHN-04', 'name' => 'Kopi Mandailing', 'unit' => 'g', 'stock' => 1000, 'minimum_stock' => 100, 'harga_bahan_terakhir' => 220],
            ['kode' => 'BHN-05', 'name' => 'Air V60', 'unit' => 'ml', 'stock' => 10000, 'minimum_stock' => 1000, 'harga_bahan_terakhir' => 15],
            ['kode' => 'BHN-06', 'name' => 'Kopi Kintamani', 'unit' => 'g', 'stock' => 1000, 'minimum_stock' => 100, 'harga_bahan_terakhir' => 300],
            ['kode' => 'BHN-07', 'name' => 'Mie', 'unit' => 'pcs', 'stock' => 100, 'minimum_stock' => 20, 'harga_bahan_terakhir' => 3000],
            ['kode' => 'BHN-08', 'name' => 'Bumbu Rempah', 'unit' => 'g', 'stock' => 1000, 'minimum_stock' => 100, 'harga_bahan_terakhir' => 100],
            ['kode' => 'BHN-09', 'name' => 'Telur', 'unit' => 'pcs', 'stock' => 100, 'minimum_stock' => 20, 'harga_bahan_terakhir' => 2000],
            ['kode' => 'BHN-10', 'name' => 'Tepung Tapioka', 'unit' => 'g', 'stock' => 2000, 'minimum_stock' => 200, 'harga_bahan_terakhir' => 50],
            ['kode' => 'BHN-11', 'name' => 'Telur Kocok', 'unit' => 'pcs', 'stock' => 100, 'minimum_stock' => 20, 'harga_bahan_terakhir' => 2000],
            ['kode' => 'BHN-12', 'name' => 'Bumbu Tabur', 'unit' => 'g', 'stock' => 1000, 'minimum_stock' => 100, 'harga_bahan_terakhir' => 100],
        ];

        foreach ($ingredients as $item) {
            Ingredient::updateOrCreate(
                ['name' => $item['name']],
                $item
            );
        }
    }
}
