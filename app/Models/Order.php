<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Order extends Model
{
    use HasFactory;

    protected $guarded = [];

    // کاربر سفارش
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    // آیتم های سفارش
    public function items()
    {
        return $this->hasMany(OrderItem::class);
    }

    // پرداخت سفارش
    public function payment()
    {
        return $this->hasOne(Payment::class);
    }
}
