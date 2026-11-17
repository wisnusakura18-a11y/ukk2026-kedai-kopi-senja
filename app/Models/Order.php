<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    protected $fillable = [
        'order_code', 'user_id', 'table_number', 'customer_name',
        'subtotal', 'service_fee', 'tax', 'total_amount',
        'payment_method', 'status'
    ];

    public function details()
    {
        return $this->hasMany(OrderDetail::class);
    }
}