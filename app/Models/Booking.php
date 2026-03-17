<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Booking extends Model
{
    protected $table = 'bookings';

    protected $primaryKey = 'booking_id';

    public $timestamps = true;

    protected $fillable = [
        'room_id',
        'student_code',
        'student_name',
        'phone',
        'email',
        'booking_date',
        'payment_due'
    ];
}