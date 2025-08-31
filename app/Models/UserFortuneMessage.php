<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UserFortuneMessage extends Model
{
    protected $fillable = [
        'user_id',
        'fortune_message_id',
        'lotto'
    ];

    protected $casts = [
        'lotto' => 'array',
        'created_at' => 'datetime:Y-m-d H:i:s',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function fortuneMessage()
    {
        return $this->belongsTo(FortuneMessage::class);
    }
}
