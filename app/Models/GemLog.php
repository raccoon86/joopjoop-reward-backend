<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class GemLog extends Model
{
    use HasFactory;

    const RESULT_SUCCESS = 'success';
    const RESULT_DESTRUCTION = 'destruction';

    protected $fillable = [
        'user_id',
        'gem_id',
        'attempt_level',
        'result',
        'used_enhancement_stone',
        'used_protection_stone',
        'success_rate_used',
        'points_earned',
        'level_before',
        'level_after',
    ];

    protected $casts = [
        'used_enhancement_stone' => 'boolean',
        'used_protection_stone' => 'boolean',
        'success_rate_used' => 'decimal:2',
    ];

    /**
     * 유저
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * 보석
     */
    public function gem()
    {
        return $this->belongsTo(Gem::class);
    }

    /**
     * 로그 생성
     */
    public static function createLog(array $data): self
    {
        return self::create([
            'user_id' => $data['user_id'],
            'gem_id' => $data['gem_id'],
            'attempt_level' => $data['attempt_level'],
            'result' => $data['result'],
            'used_enhancement_stone' => $data['used_enhancement_stone'] ?? false,
            'used_protection_stone' => $data['used_protection_stone'] ?? false,
            'success_rate_used' => $data['success_rate_used'],
            'points_earned' => $data['points_earned'] ?? 0,
            'level_before' => $data['level_before'],
            'level_after' => $data['level_after'],
        ]);
    }

    /**
     * 성공한 로그만 조회
     */
    public function scopeSuccessful($query)
    {
        return $query->where('result', self::RESULT_SUCCESS);
    }

    /**
     * 파괴된 로그만 조회
     */
    public function scopeDestroyed($query)
    {
        return $query->where('result', self::RESULT_DESTRUCTION);
    }

    /**
     * 오늘 로그만 조회
     */
    public function scopeToday($query)
    {
        return $query->whereDate('created_at', today());
    }

    /**
     * 강화권 사용한 로그만 조회
     */
    public function scopeWithEnhancementStone($query)
    {
        return $query->where('used_enhancement_stone', true);
    }

    /**
     * 파괴방지권 사용한 로그만 조회
     */
    public function scopeWithProtectionStone($query)
    {
        return $query->where('used_protection_stone', true);
    }

    /**
     * 최신순 정렬
     */
    public function scopeLatest($query)
    {
        return $query->orderBy('created_at', 'desc');
    }

    /**
     * 특정 유저의 로그 조회
     */
    public function scopeForUser($query, int $userId)
    {
        return $query->where('user_id', $userId);
    }

    /**
     * 결과 메시지 조회
     */
    public function getResultMessage(): string
    {
        return match($this->result) {
            self::RESULT_SUCCESS => '강화 성공',
            self::RESULT_DESTRUCTION => '보석 파괴',
            default => '알 수 없는 결과'
        };
    }

    /**
     * 사용된 아이템 목록 조회
     */
    public function getUsedItems(): array
    {
        $items = [];
        
        if ($this->used_enhancement_stone) {
            $items[] = '강화권';
        }
        
        if ($this->used_protection_stone) {
            $items[] = '파괴방지권';
        }
        
        return $items;
    }
}
