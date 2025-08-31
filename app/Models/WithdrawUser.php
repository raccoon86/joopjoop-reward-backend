<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WithdrawUser extends Model
{
    protected $fillable = [
        'username',
        'total_point',
        'message',
        'date',
        'phone_number',
        'provider',
        'social_id',
        'social_email',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
