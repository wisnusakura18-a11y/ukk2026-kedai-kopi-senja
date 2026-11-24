<?php

namespace App\Filament\Resources\Ingredients\Tables;

use App\Models\Ingredient;
use App\Services\InitialCsvImporter;
use App\Services\SupplierPriceSyncService;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Storage;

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
                    ->numeric(decimalPlaces: 3)
                    ->sortable(),
                TextColumn::make('minimum_stock')
                    ->label('Batas Minimum')
                    ->state(fn (Ingredient $record): string => number_format(
                        (float) $record->minimum_stock,
                        3,
                        ',',
                        '.',
                    ).' '.$record->base_unit)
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
                TextColumn::make('harga_diperbarui_pada')
                    ->label('Tanggal Harga Terakhir')
                    ->date('d M Y')
                    ->placeholder('Belum tercatat')
                    ->sortable(),
            ])
            ->filters([
                Filter::make('low_stock')
                    ->label('Hanya Bahan Menipis')
                    ->query(fn (Builder $query): Builder => $query->lowStock()),
            ])
            ->headerActions([
                Action::make('sync_supplier_prices')
                    ->label('Perbarui Harga Supplier')
                    ->icon('heroicon-o-arrow-path')
                    ->action(function (SupplierPriceSyncService $supplier): void {
                        $result = $supplier->sync();
                        $body = "Diperbarui: {$result['updated']}; dilewati: {$result['skipped']}.";

                        if ($result['updated_at']) {
                            $body .= " Tanggal data Supplier: {$result['updated_at']}.";
                        }

                        $notification = Notification::make()
                            ->title($result['message'])
                            ->body($body);

                        if ($result['success']) {
                            $notification->success();
                        } else {
                            $notification->warning();
                        }

                        $notification->send();
                    }),
                Action::make('import_ingredients_csv')
                    ->label('Impor CSV Bahan Baku')
                    ->icon('heroicon-o-arrow-up-tray')
                    ->form([
                        FileUpload::make('csv_file')
                            ->label('File CSV Bahan Baku')
                            ->disk('local')
                            ->directory('temp-imports')
                            ->rules(['file', 'mimes:csv,txt'])
                            ->required(),
                    ])
                    ->action(function (array $data, InitialCsvImporter $importer): void {
                        $fullPath = Storage::disk('local')->path($data['csv_file']);
                        $result = $importer->importIngredients($fullPath);
                        Storage::disk('local')->delete($data['csv_file']);

                        $skippedSummary = empty($result['skipped'])
                            ? 'Semua baris valid.'
                            : 'Dilewati: '.implode(' | ', array_slice($result['skipped'], 0, 5));

                        Notification::make()
                            ->title("Impor Selesai: {$result['imported']} bahan diproses")
                            ->body($skippedSummary)
                            ->success()
                            ->send();
                    }),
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
