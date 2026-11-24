<?php

namespace App\Filament\Resources\MenuRecipes\Tables;

use App\Models\MenuRecipe;
use App\Services\InitialCsvImporter;
use App\Support\IngredientUnitConverter;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Forms\Components\FileUpload;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Storage;

class MenuRecipesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('menu.kode')
                    ->label('Kode Menu')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('menu.name')
                    ->label('Nama Menu')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('ingredient.name')
                    ->label('Nama Bahan')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('quantity')
                    ->label('Takaran')
                    ->sortable(),
                TextColumn::make('recipe_unit')
                    ->label('Satuan')
                    ->state(function (MenuRecipe $record): string {
                        $unit = $record->ingredient?->unit;

                        if (! $unit) {
                            return '-';
                        }

                        return IngredientUnitConverter::normalize($unit)
                            ? IngredientUnitConverter::baseUnit($unit)
                            : $unit;
                    })
                    ->sortable(),
                TextColumn::make('subtotal_hpp')
                    ->label('Biaya Bahan / Porsi')
                    ->state(function (MenuRecipe $record): float {
                        $qty = (float) ($record->quantity ?? 0);
                        $ingredient = $record->ingredient;
                        $price = (float) ($ingredient?->harga_bahan_terakhir ?? 0);

                        return round(
                            $qty * $price / ($ingredient
                                ? IngredientUnitConverter::factor($ingredient->unit)
                                : 1),
                            2,
                        );
                    })
                    ->money('IDR', locale: 'id')
                    ->sortable(false),
            ])
            ->headerActions([
                Action::make('import_recipes_csv')
                    ->label('Impor CSV Resep')
                    ->icon('heroicon-o-arrow-up-tray')
                    ->form([
                        FileUpload::make('csv_file')
                            ->label('File CSV Resep (resep.csv)')
                            ->disk('local')
                            ->directory('temp-imports')
                            ->rules(['file', 'mimes:csv,txt'])
                            ->required(),
                    ])
                    ->action(function (array $data, InitialCsvImporter $importer): void {
                        $fullPath = Storage::disk('local')->path($data['csv_file']);
                        $result = $importer->importRecipes($fullPath);
                        Storage::disk('local')->delete($data['csv_file']);

                        $notes = [];
                        if (! empty($result['corrected'])) {
                            $notes[] = 'Dikoreksi: '.implode('; ', array_slice($result['corrected'], 0, 5));
                        }
                        if (! empty($result['skipped'])) {
                            $notes[] = 'Dilewati: '.implode(' | ', array_slice($result['skipped'], 0, 5));
                        }

                        Notification::make()
                            ->title("Impor Resep Selesai: {$result['imported']} baris masuk")
                            ->body(empty($notes) ? 'Semua baris resep valid dan cocok.' : implode(' | ', $notes))
                            ->success()
                            ->send();
                    }),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
