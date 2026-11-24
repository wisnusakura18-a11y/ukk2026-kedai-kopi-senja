<?php

namespace App\Filament\Resources\MenuRecipes;

use App\Filament\Resources\MenuRecipes\Pages\ListMenuRecipes;
use App\Filament\Resources\MenuRecipes\Tables\MenuRecipesTable;
use App\Models\MenuRecipe;
use Filament\Resources\Resource;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class MenuRecipeResource extends Resource
{
    protected static ?string $model = MenuRecipe::class;

    protected static string|UnitEnum|null $navigationGroup = 'Manajemen Menu & Resep';

    protected static ?string $navigationLabel = 'Resep';

    protected static ?string $modelLabel = 'Resep';

    protected static ?string $pluralModelLabel = 'Resep';

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with(['menu', 'ingredient']);
    }

    public static function table(Table $table): Table
    {
        return MenuRecipesTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListMenuRecipes::route('/'),
        ];
    }
}
