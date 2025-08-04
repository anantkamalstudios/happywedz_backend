<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Vendor extends Model
{
    protected $fillable = [
        'name',
        'city',
        'sector_type',
        'category',
        'email',
        'phone',
        'password',
        'otp',
        'otp_expires_at',
        'is_verified',
    ];

    protected $hidden = ['password'];
}
