<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InvitationRanking extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'period_type',
        'period_key',
        'total_points',
        'current_rank',
        'previous_rank',
        'rank_change',
        'notified_at',
    ];

    protected $casts = [
        'total_points' => 'integer',
        'current_rank' => 'integer',
        'previous_rank' => 'integer',
        'rank_change' => 'integer',
        'created_at' => 'datetime:Y-m-d H:i:s',
        'updated_at' => 'datetime:Y-m-d H:i:s',
        'notified_at' => 'datetime:Y-m-d H:i:s',
    ];

    /**
     * 사용자 관계
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * 주간 랭킹 범위
     */
    public function scopeWeekly($query)
    {
        return $query->where('period_type', 'weekly');
    }

    /**
     * 월간 랭킹 범위
     */
    public function scopeMonthly($query)
    {
        return $query->where('period_type', 'monthly');
    }

    /**
     * 특정 기간의 랭킹 범위
     */
    public function scopeForPeriod($query, $periodKey)
    {
        return $query->where('period_key', $periodKey);
    }

    /**
     * 랭킹 순으로 정렬
     */
    public function scopeOrderByRank($query)
    {
        return $query->orderBy('current_rank', 'asc');
    }

    /**
     * 포인트 순으로 정렬
     */
    public function scopeOrderByPoints($query)
    {
        return $query->orderBy('total_points', 'desc');
    }
}
