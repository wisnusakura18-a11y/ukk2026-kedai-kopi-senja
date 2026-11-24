<?php

namespace App\Filament\Resources\Ingredients\Schemas;

use App\Support\IngredientUnitConverter;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Utilities\Get;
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
                    ->helperText('Nama dianggap sama tanpa membedakan kapitalisasi atau spasi di awal/akhir.')
                    ->unique(ignoreRecord: true),
                Select::make('unit')
                    ->options([
                        'kg' => 'kg',
                        'g' => 'g',
                        'liter' => 'liter',
                        'ml' => 'ml',
                        'pcs' => 'pcs',
                    ])
                    ->live()
                    ->required(),
                TextInput::make('stock')
                    ->label('Stok Saat Ini')
                    ->required()
                    ->numeric()
                    ->step('0.001')
                    ->suffix(fn (Get $get): ?string => $get('unit')),
                TextInput::make('minimum_stock')
                    ->label('Batas Minimum (satuan dasar)')
                    ->required()
                    ->numeric()
                    ->step('0.001')
                    ->suffix(function (Get $get): ?string {
                        $unit = $get('unit');

                        return $unit ? IngredientUnitConverter::baseUnit($unit) : null;
                    }),
                TextInput::make('harga_bahan_terakhir')
                    ->required()
                    ->numeric()
                    ->prefix('Rp')
                    ->step('0.01'),
            ]);
    }
}
