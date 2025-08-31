<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RankingAward extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'period_type',
        'period_key',
        'ranking',
        'points_awarded',
        'total_points',
    ];

    protected $casts = [
        'ranking' => 'integer',
        'points_awarded' => 'integer',
        'total_points' => 'integer',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * 사용자 관계
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * 월간 랭킹 범위
     */
    public function scopeMonthly($query)
    {
        return $query->where('period_type', 'monthly');
    }
} 