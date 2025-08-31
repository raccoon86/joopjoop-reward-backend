<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MonthlyRankingAward extends Model
{
    protected $fillable = [
        'user_id',
        'rank',
        'points',
        'month_key',
    ];

    protected $casts = [
        'rank' => 'integer',
        'points' => 'integer',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
} 