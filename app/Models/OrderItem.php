<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class OrderItem extends Model
{
    use HasFactory;

    protected $guarded = [];

    // سفارش
    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    // محصول
    public function product()
    {
        return $this->belongsTo(Product::class);
    }
}
