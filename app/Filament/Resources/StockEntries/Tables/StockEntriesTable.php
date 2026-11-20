<?php

namespace App\Filament\Resources\StockEntries\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class StockEntriesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('entry_date')
                    ->label('Tanggal Masuk')
                    ->dateTime('d M Y H:i')
                    ->sortable(),

                TextColumn::make('ingredient.kode')
                    ->label('Kode')
                    ->searchable(),

                TextColumn::make('ingredient.name')
                    ->label('Bahan Baku')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('quantity')
                    ->label('Jumlah Masuk')
                    ->numeric(decimalPlaces: 2)
                    ->sortable(),

                TextColumn::make('ingredient.unit')
                    ->label('Satuan')
                    ->badge(),

                TextColumn::make('unit_price')
                    ->label('Harga Satuan')
                    ->money('IDR', locale: 'id')
                    ->sortable(),

                TextColumn::make('user.username')
                    ->label('Dicatat Oleh')
                    ->placeholder('-'),

                TextColumn::make('note')
                    ->label('Catatan')
                    ->limit(35)
                    ->placeholder('-'),
            ])
            ->defaultSort('entry_date', 'desc')
            ->filters([
                SelectFilter::make('ingredient_id')
                    ->label('Bahan Baku')
                    ->relationship('ingredient', 'name')
                    ->searchable()
                    ->preload(),
            ])
            ->recordActions([])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
