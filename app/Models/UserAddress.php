<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UserAddress extends Model
{
    protected $fillable = [
        'user_id',
        'recipient_name',
        'phone',
        'delivery_type',
        'dormitory_block',
        'address_detail',
        'is_default',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
