<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Gem extends Model
{
    use HasFactory;

    const STATUS_NORMAL = 'normal';
    const STATUS_DESTROYED = 'destroyed';
    const STATUS_SOLD = 'sold';

    const MAX_LEVEL = 12;
    const MIN_LEVEL = 1;

    const MAX_PROTECTION_STONE_COUNT = 3;
    const GAME_LIMIT = 50;

    protected $fillable = [
        'user_id',
        'level',
        'status',
        'value',
    ];

    protected $casts = [
        'level' => 'integer',
    ];

    /**
     * 소유자 유저
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * 강화 로그들
     */
    public function logs()
    {
        return $this->hasMany(GemLog::class);
    }

    /**
     * 강화 가능 여부 확인
     */
    public function canEnhance(): bool
    {
        return $this->status === self::STATUS_NORMAL && $this->level < self::MAX_LEVEL;
    }

    /**
     * 레벨별 기본 성공률 조회
     */
    public function getBaseSuccessRate(): float
    {
        $rates = [
            1 => 90.0,
            2 => 80.0,
            3 => 70.0,
            4 => 60.0,
            5 => 45.0,
            6 => 20.0,
            7 => 10.0,
            8 => 5.0,
            9 => 2.0,
            10 => 1.0,
            11 => 0.5,
            12 => 0
        ];

        return $rates[$this->level] ?? 0.1;
    }

    /**
     * 레벨별 보상 포인트 조회
     */
    public function getRewardPoints(): int
    {
        $points = [
            1 => 0,
            2 => 1,
            3 => 2,
            4 => 3,
            5 => 5,
            6 => 10,
            7 => 20,
            8 => 40,
            9 => 80,
            10 => 200,
            11 => 500,
            12 => 10000,
        ];

        return $points[$this->level] ?? 1;
    }

    /**
     * 강화권 사용시 최종 성공률 계산
     */
    public function getFinalSuccessRate(bool $useEnhancementStone = false): float
    {
        if ($useEnhancementStone) {
            $rates = [
                1 => 100.0,
                2 => 90.0,
                3 => 80.0,
                4 => 66.0,
                5 => 49.5,
                6 => 22.0,
                7 => 11.0,
                8 => 5.5,
                9 => 2.2,
                10 => 1.1,
                11 => 0.55,
                12 => 0.15,
            ];
            return $rates[$this->level] ?? 0.15;
        } else {
            return $this->getBaseSuccessRate();
        }
    }

    /**
     * 강화 시도
     */
    public function enhance(bool $useEnhancementStone = false, bool $useProtectionStone = false): array
    {
        if (!$this->canEnhance()) {
            $result = [
                'success' => false,
                'result' => 'failure',
                'message' => '강화할 수 없는 상태입니다.'
            ];

            return $result;
        }

        $successRate = $this->getFinalSuccessRate($useEnhancementStone);
        $random = mt_rand(1, 10000) / 100; // 0.01 ~ 100.00

        info("확률 :" . $successRate);
        $levelBefore = $this->level;

        if ($random <= $successRate) {
            // 성공
            $this->level++;
            $this->save();

            $result = [
                'success' => true,
                'result' => 'success',
                'level_before' => $levelBefore,
                'level_after' => $this->level,
                'message' => '강화에 성공했습니다!'
            ];
        } else if ($useProtectionStone) {
            $result = [
                'success' => false,
                'result' => 'protection',
                'message' => '파괴방지석을 사용하여 보석이 파괴되지 않았습니다..'
            ];
        } else {
            $userGemGame = $this->user->userGemGame;
            $userGemGame->increment('daily_attempts_used');

            $this->status = self::STATUS_DESTROYED;
            $this->save();

            $result = [
                'success' => false,
                'result' => 'destruction',
                'level_before' => $levelBefore,
                'level_after' => 0,
                'message' => '강화에 실패하여 보석이 파괴되었습니다.'
            ];
        }
        return $result;
    }

    /**
     * 현재 레벨에서 파괴방지석 사용 가능 여부 (레벨당 3회 제한)
     */
    public function canUseProtectionStone(): bool
    {
        $count = $this->logs()
            ->where('level_before', $this->level)
            ->where('used_protection_stone', true)
            ->count();
        return $count < self::MAX_PROTECTION_STONE_COUNT;
    }

    /**
     * 정상 상태인 보석만 조회
     */
    public function scopeNormal($query)
    {
        return $query->where('status', self::STATUS_NORMAL);
    }

    /**
     * 파괴된 보석만 조회
     */
    public function scopeDestroyed($query)
    {
        return $query->where('status', self::STATUS_DESTROYED);
    }

    /**
     * 레벨별 정렬
     */
    public function scopeOrderByLevel($query, $direction = 'desc')
    {
        return $query->orderBy('level', $direction);
    }
}
