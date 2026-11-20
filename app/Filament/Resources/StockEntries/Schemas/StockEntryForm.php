<?php

namespace App\Filament\Resources\StockEntries\Schemas;

use App\Models\Ingredient;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class StockEntryForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('ingredient_id')
                    ->label('Bahan Baku')
                    ->relationship('ingredient', 'name')
                    ->searchable()
                    ->preload()
                    ->required()
                    ->live()
                    ->afterStateUpdated(function ($state, callable $set): void {
                        $ingredient = Ingredient::find($state);
                        $set('unit_label', $ingredient?->unit ?? '');

                        if ($ingredient && ! is_null($ingredient->harga_bahan_terakhir)) {
                            $set('unit_price', $ingredient->harga_bahan_terakhir);
                        }
                    }),

                TextInput::make('quantity')
                    ->label('Jumlah Stok Masuk')
                    ->numeric()
                    ->minValue(0.01)
                    ->step('0.01')
                    ->required()
                    ->suffix(fn ($get) => $get('unit_label') ?: Ingredient::find($get('ingredient_id'))?->unit),

                TextInput::make('unit_price')
                    ->label('Harga Satuan Beli')
                    ->numeric()
                    ->minValue(0)
                    ->step('0.01')
                    ->prefix('Rp'),

                DateTimePicker::make('entry_date')
                    ->label('Tanggal Masuk')
                    ->default(now())
                    ->required(),

                TextInput::make('note')
                    ->label('Catatan / Keterangan')
                    ->maxLength(255)
                    ->columnSpanFull(),
            ]);
    }
}
