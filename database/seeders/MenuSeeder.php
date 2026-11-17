<?php

namespace Database\Seeders;

use App\Models\Menu;
use Illuminate\Database\Seeder;

class MenuSeeder extends Seeder
{
    public function run(): void
    {
        $menus = [
            [
                'name' => 'Kopi Jawa',
                'description' => 'Kopi hitam khas Jawa dengan aroma kuat',
                'category' => 'minuman',
                'price' => 40,
                'recipe' => '15gr Kopi Jawa, 150ml Air Panas',
                'hpp' => 15,
                'margin' => 25,
            ],
            [
                'name' => 'Kopi Sunda',
                'description' => 'Kopi arabika Sunda dengan rasa lembut',
                'category' => 'minuman',
                'price' => 60,
                'recipe' => '18gr Kopi Sunda, 150ml Air Panas',
                'hpp' => 25,
                'margin' => 35,
            ],
            [
                'name' => 'Kopi Batak',
                'description' => 'Kopi tubruk kental khas Sumatera Utara',
                'category' => 'minuman',
                'price' => 20,
                'recipe' => '15gr Kopi Mandailing, 120ml Air Panas',
                'hpp' => 8,
                'margin' => 12,
            ],
            [
                'name' => 'Kopi Bali',
                'description' => 'Kopi Kintamani dengan sentuhan citrus segar',
                'category' => 'minuman',
                'price' => 90,
                'recipe' => '20gr Kopi Kintamani, 180ml Air V60',
                'hpp' => 40,
                'margin' => 50,
            ],
            [
                'name' => 'Mie Sumatra',
                'description' => 'Mie goreng rempah pedas gurih',
                'category' => 'snack',
                'price' => 25,
                'recipe' => '1 Porsi Mie, Bumbu Rempah, Telur',
                'hpp' => 10,
                'margin' => 15,
            ],
            [
                'name' => 'Cilung Papua',
                'description' => 'Aci gulung gurih renyah hangat',
                'category' => 'snack',
                'price' => 10,
                'recipe' => '50gr Tepung Tapioka, Telur Kocok, Bumbu Tabur',
                'hpp' => 4,
                'margin' => 6,
            ],
        ];

        foreach ($menus as $menu) {
            Menu::create($menu);
        }
    }
}