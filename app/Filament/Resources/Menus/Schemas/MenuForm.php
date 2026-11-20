<?php

namespace App\Filament\Resources\Menus\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class MenuForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->label('Nama Menu')
                    ->required(),
                Select::make('category')
                    ->label('Kategori')
                    ->options([
                        'minuman' => 'Minuman',
                        'snack' => 'Snack',
                    ])
                    ->required(),
                TextInput::make('price')
                    ->label('Harga Jual')
                    ->required()
                    ->numeric()
                    ->minValue(0)
                    ->step('0.01')
                    ->prefix('Rp'),
                TextInput::make('hpp')
                    ->label('HPP')
                    ->required()
                    ->numeric()
                    ->minValue(0)
                    ->step('0.01')
                    ->prefix('Rp')
                    ->default(0.0),
                TextInput::make('margin')
                    ->label('Margin')
                    ->required()
                    ->numeric()
                    ->step('0.01')
                    ->prefix('Rp')
                    ->default(0.0),
                Toggle::make('is_active')
                    ->label('Menu Aktif')
                    ->default(true),
            ]);
    }
}
