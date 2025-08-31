<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LotteryPlay extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id', 'animal_first', 'animal_second', 'reward_amount', 'is_win', 'points_change'
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
