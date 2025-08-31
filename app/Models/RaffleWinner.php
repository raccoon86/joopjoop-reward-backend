<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RaffleWinner extends Model
{
    use HasFactory;

    protected $fillable = [
        'raffle_id',
        'user_id',
        'raffle_entry_id',
        'prize_status',
        'awarded_at',
        'claimed_at',
        'prize_data',
    ];

    protected $casts = [
        'awarded_at' => 'datetime',
        'claimed_at' => 'datetime',
        'prize_data' => 'array',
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

    public function entry(): BelongsTo
    {
        return $this->belongsTo(RaffleEntry::class, 'raffle_entry_id');
    }

    // 스코프 및 액세서
    
    // 수령 대기 중인 당첨 항목
    public function scopePending($query)
    {
        return $query->where('prize_status', 'pending');
    }

    // 배송 완료된 당첨 항목
    public function scopeDelivered($query)
    {
        return $query->where('prize_status', 'delivered');
    }

    // 만료된 당첨 항목
    public function scopeExpired($query)
    {
        return $query->where('prize_status', 'expired');
    }
}
