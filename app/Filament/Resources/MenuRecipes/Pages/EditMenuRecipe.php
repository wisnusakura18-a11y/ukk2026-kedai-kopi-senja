<?php

namespace App\Filament\Resources\MenuRecipes\Pages;

use App\Filament\Resources\MenuRecipes\MenuRecipeResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditMenuRecipe extends EditRecord
{
    protected static string $resource = MenuRecipeResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
