<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Carbon\Carbon;

class Raffle extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'episode',
        'voucher_id',
        'voucher_value',
        'total_winners',
        'entry_limit_per_user',
        'start_at',
        'end_at',
        'is_active',
        'status',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'start_at' => 'datetime',
        'end_at' => 'datetime',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'deleted_at' => 'datetime',
        'total_winners' => 'integer',
        'entry_limit_per_user' => 'integer',
    ];

    // 관계 정의
    public function voucher(): BelongsTo
    {
        return $this->belongsTo(Voucher::class);
    }

    public function entries(): HasMany
    {
        return $this->hasMany(RaffleEntry::class);
    }

    public function winners(): HasMany
    {
        return $this->hasMany(RaffleWinner::class);
    }

    // 스코프 및 액세서
    
    // 진행 중인 이벤트
    public function scopeActive($query)
    {
        return $query->where('is_active', true)
                     ->where('status', 'active')
                     ->where('start_at', '<=', now())
                     ->where('end_at', '>=', now());
    }

    // 예정된 이벤트
    public function scopeUpcoming($query)
    {
        return $query->where('is_active', true)
                     ->where('start_at', '>', now());
    }

    // 종료된 이벤트
    public function scopeEnded($query)
    {
        return $query->where('end_at', '<', now());
    }

    // 남은 시간 계산
    public function getRemainingTimeAttribute()
    {
        if ($this->end_at < now()) {
            return 0;
        }
        
        $now = Carbon::now();
        $endAt = Carbon::parse($this->end_at);
        $seconds = $now->diffInSeconds($endAt, false);
        
        if ($seconds <= 0) {
            return 0;
        }        
        return ceil($seconds);
    }

    // 현재 응모 현황
    public function getEntryCountAttribute()
    {
        return $this->entries()->count();
    }

    // 현재 응모자 수
    public function getUniqueEntrantsCountAttribute()
    {
        return $this->entries()->distinct('user_id')->count('user_id');
    }

    // 당첨자 수
    public function getWinnerCountAttribute()
    {
        return $this->winners()->count();
    }

    // 남은 당첨자 수
    public function getRemainingWinnersAttribute()
    {
        return $this->total_winners - $this->winner_count;
    }
}
