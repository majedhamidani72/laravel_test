<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Payment extends Model
{
    protected $fillable = [

        'order_id',

        'amount',

        'gateway',

        'track_id',

        'ref_number',

        'card_number',

        'fee',

        'status',

    ];

    public function order()
    {
        return $this->belongsTo(Order::class);
    }
}
