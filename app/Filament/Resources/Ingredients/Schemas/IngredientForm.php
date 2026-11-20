<?php

namespace App\Filament\Resources\Ingredients\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class IngredientForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('kode')
                    ->required(),
                TextInput::make('name')
                    ->required()
                    ->unique(ignoreRecord: true),
                Select::make('unit')
                    ->options(['g' => 'g', 'ml' => 'ml', 'pcs' => 'pcs'])
                    ->required(),
                TextInput::make('stock')
                    ->required()
                    ->numeric()
                    ->step('0.01'),
                TextInput::make('minimum_stock')
                    ->required()
                    ->numeric()
                    ->step('0.01'),
                TextInput::make('harga_bahan_terakhir')
                    ->required()
                    ->numeric()
                    ->prefix('Rp')
                    ->step('0.01'),
            ]);
    }
}
