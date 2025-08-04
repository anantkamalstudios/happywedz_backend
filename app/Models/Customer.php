<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Customer extends Model
{
    protected $fillable = [
        'name',
        'email',
        'password',
        'event_location',
        'country',
        'event_date',
        'phone',
        'otp',
        'otp_expires_at',
        'is_verified',
    ];

    protected $hidden = ['password'];
}
