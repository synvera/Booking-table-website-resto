<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Reservation extends Model
{
    protected $fillable = [
        'party_size',
        'reservation_date',
        'reservation_time',
        'table_number',
        'area_preference',
        'status',
        'customer_name',
        'customer_phone',
        'customer_email',
        'special_requests', // Tambahan baru
    ];
}