<?php

namespace App\Models;

use App\Support\IngredientUnitConverter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class Ingredient extends Model
{
    protected $hidden = ['name_key'];

    protected $fillable = [
        'kode',
        'name',
        'unit',
        'stock',
        'minimum_stock',
        'harga_bahan_terakhir',
        'harga_diperbarui_pada',
    ];

    protected static function booted(): void
    {
        static::saving(function (Ingredient $ingredient): void {
            $ingredient->name = trim((string) $ingredient->name);
            $nameKey = hash('sha256', Str::lower($ingredient->name));

            $duplicate = static::query()
                ->where('name_key', $nameKey)
                ->when(
                    $ingredient->exists,
                    fn (Builder $query) => $query->where('id', '!=', $ingredient->getKey()),
                )
                ->exists();

            if ($duplicate) {
                throw ValidationException::withMessages([
                    'name' => 'Nama bahan sudah digunakan. Kapitalisasi dan spasi di awal/akhir diabaikan.',
                ]);
            }

            $ingredient->name_key = $nameKey;
        });
    }

    protected $casts = [
        'stock' => 'decimal:6',
        'minimum_stock' => 'decimal:6',
        'harga_bahan_terakhir' => 'decimal:2',
        'harga_diperbarui_pada' => 'date',
    ];

    public function recipes(): HasMany
    {
        return $this->hasMany(MenuRecipe::class);
    }

    public function stockEntries(): HasMany
    {
        return $this->hasMany(StockEntry::class);
    }

    public function isLowStock(): bool
    {
        return $this->stockInBaseUnit <= (float) $this->minimum_stock;
    }

    public function scopeLowStock(Builder $query): Builder
    {
        return $query->whereRaw(
            'CASE WHEN LOWER(unit) IN (?, ?) THEN stock * 1000 ELSE stock END <= minimum_stock',
            ['kg', 'liter'],
        );
    }

    public function getBaseUnitAttribute(): string
    {
        return IngredientUnitConverter::baseUnit($this->unit);
    }

    public function getStockInBaseUnitAttribute(): float
    {
        return IngredientUnitConverter::toBase((float) $this->stock, $this->unit);
    }
}
