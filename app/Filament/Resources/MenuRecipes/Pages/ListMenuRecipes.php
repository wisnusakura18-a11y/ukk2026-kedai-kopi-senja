<?php

namespace App\Filament\Resources\MenuRecipes\Pages;

use App\Filament\Resources\MenuRecipes\MenuRecipeResource;
use Filament\Resources\Pages\ListRecords;

class ListMenuRecipes extends ListRecords
{
    protected static string $resource = MenuRecipeResource::class;
}
