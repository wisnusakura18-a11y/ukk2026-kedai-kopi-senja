<?php

namespace App\Filament\Resources\Menus\RelationManagers;

use App\Models\Ingredient;
use App\Models\MenuRecipe;
use App\Support\IngredientUnitConverter;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Validation\Rules\Unique;

class RecipesRelationManager extends RelationManager
{
    protected static string $relationship = 'recipes';

    protected static ?string $title = 'Resep & Takaran Bahan';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('ingredient_id')
                    ->label('Bahan Baku')
                    ->relationship('ingredient', 'name')
                    ->searchable()
                    ->preload()
                    ->required()
                    ->unique(
                        table: 'menu_recipes',
                        column: 'ingredient_id',
                        ignoreRecord: true,
                        modifyRuleUsing: fn (Unique $rule) => $rule->where('menu_id', $this->getOwnerRecord()->id),
                    )
                    ->validationMessages([
                        'unique' => 'Bahan baku ini sudah ditambahkan ke resep menu.',
                    ])
                    ->live(),

                TextInput::make('quantity')
                    ->label('Takaran per Porsi')
                    ->numeric()
                    ->minValue(0.01)
                    ->step('0.01')
                    ->required()
                    ->suffix(function (Get $get): ?string {
                        $ingredient = Ingredient::find($get('ingredient_id'));
                        $unit = $ingredient
                            ? IngredientUnitConverter::normalize($ingredient->unit)
                            : null;

                        return $unit
                            ? IngredientUnitConverter::baseUnit($unit)
                            : null;
                    }),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('ingredient.name')
            ->columns([
                TextColumn::make('ingredient.kode')
                    ->label('Kode')
                    ->searchable(),

                TextColumn::make('ingredient.name')
                    ->label('Nama Bahan')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('quantity')
                    ->label('Takaran')
                    ->numeric(decimalPlaces: 2)
                    ->sortable(),

                TextColumn::make('unit')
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
                    ->badge(),
            ])
            ->headerActions([
                CreateAction::make()
                    ->label('Tambah Bahan Resep'),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
