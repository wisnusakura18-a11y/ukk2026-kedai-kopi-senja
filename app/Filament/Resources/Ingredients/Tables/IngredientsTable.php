<?php

namespace App\Filament\Resources\Ingredients\Tables;

use App\Models\Ingredient;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class IngredientsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label('Nama Bahan')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('unit')
                    ->label('Satuan')
                    ->sortable(),
                TextColumn::make('stock')
                    ->label('Stok Saat Ini')
                    ->sortable(),
                TextColumn::make('minimum_stock')
                    ->label('Batas Minimum')
                    ->sortable(),
                TextColumn::make('status_stok')
                    ->label('Status Stok')
                    ->badge()
                    ->state(fn (Ingredient $record): string => $record->isLowStock() ? 'Menipis' : 'Aman')
                    ->color(fn (Ingredient $record): string => $record->isLowStock() ? 'danger' : 'success'),
                TextColumn::make('harga_bahan_terakhir')
                    ->label('Harga Terakhir')
                    ->money('IDR', locale: 'id')
                    ->sortable(),
            ])
            ->filters([
                Filter::make('low_stock')
                    ->label('Hanya Bahan Menipis')
                    ->query(fn (Builder $query): Builder => $query->lowStock()),
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
