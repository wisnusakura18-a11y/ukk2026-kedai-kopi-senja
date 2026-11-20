<?php

namespace App\Filament\Resources\Ingredients\Tables;

use App\Models\Ingredient;
use App\Models\StockEntry;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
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
                TextColumn::make('kode')
                    ->label('Kode')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('name')
                    ->label('Nama Bahan')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('unit')
                    ->label('Satuan')
                    ->badge(),

                TextColumn::make('stock')
                    ->label('Stok Saat Ini')
                    ->numeric(decimalPlaces: 2)
                    ->sortable(),

                TextColumn::make('minimum_stock')
                    ->label('Batas Minimum')
                    ->numeric(decimalPlaces: 2)
                    ->sortable(),

                TextColumn::make('status_stok')
                    ->label('Status')
                    ->badge()
                    ->state(fn (Ingredient $record): string => $record->is_low_stock ? 'Menipis' : 'Aman')
                    ->color(fn (Ingredient $record): string => $record->is_low_stock ? 'danger' : 'success'),

                TextColumn::make('harga_bahan_terakhir')
                    ->label('Harga Terakhir')
                    ->money('IDR', locale: 'id')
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
            ->filters([
                Filter::make('low_stock')
                    ->label('Stok Menipis')
                    ->query(fn (Builder $query): Builder => $query->lowStock()),
            ])
            ->recordActions([
                Action::make('add_stock')
                    ->label('Stok Masuk')
                    ->icon('heroicon-o-plus-circle')
                    ->color('success')
                    ->schema([
                        TextInput::make('quantity')
                            ->label('Jumlah Masuk')
                            ->numeric()
                            ->minValue(0.01)
                            ->step('0.01')
                            ->required()
                            ->suffix(fn (Ingredient $record): string => $record->unit),

                        TextInput::make('unit_price')
                            ->label('Harga Satuan Beli')
                            ->numeric()
                            ->minValue(0)
                            ->step('0.01')
                            ->prefix('Rp')
                            ->default(fn (Ingredient $record) => $record->harga_bahan_terakhir),

                        TextInput::make('note')
                            ->label('Catatan')
                            ->maxLength(255),
                    ])
                    ->action(function (Ingredient $record, array $data): void {
                        StockEntry::create([
                            'ingredient_id' => $record->id,
                            'quantity' => $data['quantity'],
                            'unit_price' => $data['unit_price'] ?? null,
                            'note' => $data['note'] ?? null,
                            'entry_date' => now(),
                        ]);

                        Notification::make()
                            ->title('Stok masuk berhasil dicatat')
                            ->body("Stok {$record->name} bertambah +{$data['quantity']} {$record->unit}.")
                            ->success()
                            ->send();
                    }),

                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}