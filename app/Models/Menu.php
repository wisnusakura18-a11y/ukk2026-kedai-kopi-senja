<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Menu extends Model
{
    protected $fillable = ['name', 'description', 'category', 'price', 'recipe', 'hpp', 'margin'];

    // Menyembunyikan data rahasia dari Kasir secara otomatis
    protected $hidden = ['recipe', 'hpp', 'margin'];
}