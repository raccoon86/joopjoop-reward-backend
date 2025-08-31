<?php

namespace App\Models;

use App\Models\Gem;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class UserGemGame extends Model
{
    use HasFactory;


    protected $fillable = [
        'user_id',
        'daily_attempts_used',
        'last_attempt_date',
        'enhancement_stone_enabled',
        'protection_stone_enabled',
        'total_points_earned',
    ];

    protected $casts = [
        'last_attempt_date' => 'date',
        'enhancement_stone_enabled' => 'boolean',
        'protection_stone_enabled' => 'boolean',
    ];

    /**
     * 유저
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * 오늘 시도 가능한 횟수 확인
     */
    public function canAttemptToday(): bool
    {
        if ($this->updated_at && $this->updated_at->isToday()) {
            return ($this->daily_attempts_used ?? 0) < Gem::GAME_LIMIT;
        }

        return true; // 오늘 첫 시도
    }

    /**
     * 남은 시도 횟수
     */
    public function getRemainingAttempts(): int
    {
        if (!$this->updated_at || !$this->updated_at->isToday()) {
            return Gem::GAME_LIMIT;
        }

        return max(0, Gem::GAME_LIMIT - ($this->daily_attempts_used ?? 0));
    }

    /**
     * 일일 시도 횟수 초기화
     */
    public function resetDailyAttempts(): void
    {
        $this->update([
            'daily_attempts_used' => 0,
            'last_attempt_date' => now()->toDateString(),
        ]);
    }

    /**
     * 시도 횟수 증가
     */
    public function incrementAttempts(): void
    {
        if (!$this->updated_at || !$this->updated_at->isToday()) {
            $this->resetDailyAttempts();
        }

        $this->increment('daily_attempts_used');
        $this->update(['last_attempt_date' => now()->toDateString()]);
    }

    /**
     * 포인트 추가
     */
    public function addPoints(int $points): void
    {
        $this->increment('total_points_earned', $points);
    }

    /**
     * 강화권 토글
     */
    public function toggleEnhancementStone(): bool
    {
        $this->enhancement_stone_enabled = !$this->enhancement_stone_enabled;
        $this->save();

        return $this->enhancement_stone_enabled;
    }

    /**
     * 파괴방지권 토글
     */
    public function toggleProtectionStone(): bool
    {
        $this->protection_stone_enabled = !$this->protection_stone_enabled;
        $this->save();

        return $this->protection_stone_enabled;
    }

    /**
     * 강화권 사용 가능 여부
     */
    public function canUseEnhancementStone(): bool
    {
        if (!$this->enhancement_stone_enabled) {
            return false;
        }

        $inventory = $this->user->gemInventories()
            ->where('item_type', GemInventory::ITEM_TYPE_ENHANCEMENT_STONE)
            ->first();

        return $inventory && $inventory->quantity > 0;
    }

    /**
     * 파괴방지권 사용 가능 여부
     */
    public function canUseProtectionStone(): bool
    {
        if (!$this->protection_stone_enabled) {
            return false;
        }

        $inventory = $this->user->gemInventories()
            ->where('item_type', GemInventory::ITEM_TYPE_PROTECTION_STONE)
            ->first();

        return $inventory && $inventory->quantity > 0;
    }

    /**
     * 유저별 게임 데이터 조회 또는 생성
     */
    public static function getOrCreateForUser(int $userId): self
    {
        return self::firstOrCreate(
            ['user_id' => $userId],
            [
                'daily_attempts_used' => 0,
                'enhancement_stone_enabled' => false,
                'protection_stone_enabled' => false,
                'total_points_earned' => 0,
            ]
        );
    }

    /**
     * 모든 사용자의 일일 시도 횟수 초기화 (스케줄러용)
     */
    public static function resetAllDailyAttempts(): void
    {
        self::query()->update(['daily_attempts_used' => 0]);
    }
}
