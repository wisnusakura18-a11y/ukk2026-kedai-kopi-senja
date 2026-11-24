<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;

class StockEntry extends Model
{
    protected $fillable = [
        'ingredient_id',
        'user_id',
        'quantity',
        'unit_price',
        'note',
        'entry_date',
    ];

    protected $casts = [
        'quantity' => 'decimal:6',
        'unit_price' => 'decimal:2',
        'entry_date' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(function (StockEntry $entry): void {
            if (! $entry->user_id && auth()->check()) {
                $entry->user_id = auth()->id();
            }

            if (! $entry->entry_date) {
                $entry->entry_date = now();
            }
        });

        static::created(function (StockEntry $entry): void {
            DB::transaction(function () use ($entry): void {
                $ingredient = Ingredient::query()
                    ->lockForUpdate()
                    ->findOrFail($entry->ingredient_id);

                $ingredient->stock = (float) $ingredient->stock + (float) $entry->quantity;

                if (! is_null($entry->unit_price) && (float) $entry->unit_price > 0) {
                    $ingredient->harga_bahan_terakhir = (float) $entry->unit_price;
                    $ingredient->harga_diperbarui_pada = $entry->entry_date->toDateString();
                }

                $ingredient->save();
            });
        });
    }

    public function ingredient(): BelongsTo
    {
        return $this->belongsTo(Ingredient::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
