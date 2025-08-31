<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class RaffleEntry extends Model
{
    use HasFactory;

    protected $fillable = [
        'raffle_id',
        'user_id',
        'entries_count',
        'status',
        'entry_data',
    ];

    protected $casts = [
        'entries_count' => 'integer',
        'entry_data' => 'array',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    // 관계 정의
    public function raffle(): BelongsTo
    {
        return $this->belongsTo(Raffle::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function winner(): HasOne
    {
        return $this->hasOne(RaffleWinner::class);
    }

    // 스코프 및 액세서
    
    // 활성화된 응모 항목
    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    // 취소된 응모 항목
    public function scopeCanceled($query)
    {
        return $query->where('status', 'canceled');
    }

    // 이미 당첨된 응모 여부
    public function getIsWinnerAttribute()
    {
        return $this->winner()->exists();
    }

    // 사용자별 응모 횟수
    public static function getUserEntryCount($userId, $raffleId)
    {
        return self::where('user_id', $userId)
                   ->where('raffle_id', $raffleId)
                   ->where('status', 'active')
                   ->sum('entries_count');
    }
}
