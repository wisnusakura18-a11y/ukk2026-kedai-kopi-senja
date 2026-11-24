<?php

namespace App\Filament\Resources\Menus\Tables;

use App\Models\Menu;
use App\Services\InitialCsvImporter;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Storage;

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
            ->headerActions([
                Action::make('import_menus_csv')
                    ->label('Impor CSV Menu')
                    ->icon('heroicon-o-arrow-up-tray')
                    ->form([
                        FileUpload::make('csv_file')
                            ->label('File CSV Menu (menu.csv)')
                            ->disk('local')
                            ->directory('temp-imports')
                            ->rules(['file', 'mimes:csv,txt'])
                            ->required(),
                    ])
                    ->action(function (array $data, InitialCsvImporter $importer): void {
                        $fullPath = Storage::disk('local')->path($data['csv_file']);
                        $result = $importer->importMenus($fullPath);
                        Storage::disk('local')->delete($data['csv_file']);

                        $skippedPreview = empty($result['skipped'])
                            ? 'Semua baris menu berhasil diimpor.'
                            : 'Dilewati: '.implode(' | ', array_slice($result['skipped'], 0, 5));

                        Notification::make()
                            ->title("Impor Menu Selesai: {$result['imported']} menu masuk")
                            ->body($skippedPreview)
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
