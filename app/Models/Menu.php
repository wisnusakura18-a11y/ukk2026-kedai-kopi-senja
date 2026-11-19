<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Menu extends Model
{
    protected $fillable = [
        'name', 
        'description', 
        'category', 
        'price', 
        'is_active',
        'recipe', 
        'hpp', 
        'margin'
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'is_active' => 'boolean',
        'hpp' => 'decimal:2',
        'margin' => 'decimal:2',
    ];
    // Menyembunyikan data rahasia dari Kasir secara otomatis
    protected $hidden = ['recipe', 'hpp', 'margin'];

    public function recipes(): HashMany
    {
        return $this->hashMany(MenuRecipe::class);
    }
}