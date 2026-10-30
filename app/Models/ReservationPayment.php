<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ReservationPayment extends Model
{
    protected $fillable = [
        'reservation_id',
        'order_id',
        'amount',
        'status',
        'redirect_url',
    ];

    public function reservation()
    {
        return $this->belongsTo(Reservation::class);
    }
}