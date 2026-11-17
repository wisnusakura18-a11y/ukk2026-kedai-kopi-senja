<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OrderDetail extends Model
{
    protected $fillable = ['order_id', 'menu_id', 'quantity', 'price', 'note'];

    public function menu()
    {
        return $this->belongsTo(Menu::class);
    }
}