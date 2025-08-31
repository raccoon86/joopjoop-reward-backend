<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InvitationRankingAward extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'period_type',
        'period_key',
        'ranking',
        'points_awarded',
        'total_points',
        'notified_at',
        'week_number',
    ];

    protected $casts = [
        'ranking' => 'integer',
        'points_awarded' => 'integer',
        'total_points' => 'integer',
        'notified_at' => 'datetime',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'week_number' => 'integer',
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
     * 특정 기간의 어워드 범위
     */
    public function scopeForPeriod($query, $periodKey)
    {
        return $query->where('period_key', $periodKey);
    }

    /**
     * 알림 발송된 어워드 범위
     */
    public function scopeNotified($query)
    {
        return $query->whereNotNull('notified_at');
    }

    /**
     * 알림 미발송 어워드 범위
     */
    public function scopeUnnotified($query)
    {
        return $query->whereNull('notified_at');
    }

} 