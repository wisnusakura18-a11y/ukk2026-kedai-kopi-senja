<?php

namespace App\Filament\Resources\Menus\Tables;

use App\Models\Menu;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;

class MenusTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label('Nama Menu')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('category')
                    ->label('Kategori')
                    ->badge()
                    ->sortable(),
                TextColumn::make('price')
                    ->label('Harga Jual')
                    ->money('IDR', locale: 'id')
                    ->sortable(),
                TextColumn::make('hpp')
                    ->label('HPP')
                    ->money('IDR', locale: 'id')
                    ->sortable(),
                TextColumn::make('margin')
                    ->label('Margin')
                    ->money('IDR', locale: 'id')
                    ->sortable(),
                TextColumn::make('hpp_resep')
                    ->label('HPP (Resep)')
                    ->state(fn (Menu $record): float => $record->calculated_hpp)
                    ->money('IDR', locale: 'id')
                    ->sortable(false),
                TextColumn::make('margin_resep')
                    ->label('Margin (Resep)')
                    ->state(fn (Menu $record): string => number_format($record->margin_amount, 0, ',', '.').' ('.$record->margin_percent.'%)')
                    ->sortable(false),
                ToggleColumn::make('is_active')
                    ->label('Aktif')
                    ->sortable(),
                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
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
