<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LotteryWinner extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id','play_id','amount','rank'
    ];

    protected $casts = [
        'amount' => 'integer',
        'rank' => 'integer',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function play()
    {
        return $this->belongsTo(LotteryPlay::class, 'play_id');
    }
}
