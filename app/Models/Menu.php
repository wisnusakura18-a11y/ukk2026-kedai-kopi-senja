<?php

namespace App\Models;

use App\Support\IngredientUnitConverter;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Menu extends Model
{
    protected $fillable = [
        'kode',
        'name',
        'category',
        'description',
        'price',
        'hpp',
        'margin',
        'is_active',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'hpp' => 'decimal:2',
        'margin' => 'decimal:2',
        'is_active' => 'boolean',
    ];

    public function recipes(): HasMany
    {
        return $this->hasMany(MenuRecipe::class);
    }

    public function orderDetails(): HasMany
    {
        return $this->hasMany(OrderDetail::class);
    }

    /**
     * Menghitung HPP 1 porsi menu berdasarkan (takaran resep x harga_bahan_terakhir).
     */
    public function calculateHppFromRecipes(): float
    {
        $this->loadMissing('recipes.ingredient');

        $totalHpp = 0.0;

        foreach ($this->recipes as $recipe) {
            $qty = (float) ($recipe->quantity ?? 0);
            $ingredient = $recipe->ingredient;
            $unitCost = (float) ($ingredient?->harga_bahan_terakhir ?? 0);
            $costPerBaseUnit = $ingredient
                ? $unitCost / IngredientUnitConverter::factor($ingredient->unit)
                : 0;
            $totalHpp += $qty * $costPerBaseUnit;
        }

        return round($totalHpp, 2);
    }

    /**
     * Menghitung margin nominal (harga jual - HPP).
     */
    public function calculateMarginFromRecipes(): float
    {
        $price = (float) ($this->price ?? 0);
        $hpp = $this->calculateHppFromRecipes();

        return round($price - $hpp, 2);
    }

    /**
     * Accessor: $menu->calculated_hpp
     */
    public function getCalculatedHppAttribute(): float
    {
        return $this->calculateHppFromRecipes();
    }

    /**
     * Accessor: $menu->margin_amount
     */
    public function getMarginAmountAttribute(): float
    {
        return $this->calculateMarginFromRecipes();
    }

    /**
     * Accessor: $menu->margin_percent (persentase terhadap harga jual)
     */
    public function getMarginPercentAttribute(): float
    {
        $price = (float) ($this->price ?? 0);
        if ($price <= 0) {
            return 0.0;
        }

        $margin = $this->calculateMarginFromRecipes();

        return round(($margin / $price) * 100, 2);
    }

    /**
     * Sinkronisasi nilai hpp & margin ke kolom tabel menus (bila kolom tersedia).
     */
    public function syncCostAndMargin(): void
    {
        $hpp = $this->calculateHppFromRecipes();
        $margin = round((float) ($this->price ?? 0) - $hpp, 2);

        $this->updateQuietly([
            'hpp' => $hpp,
            'margin' => $margin,
        ]);
    }
}
