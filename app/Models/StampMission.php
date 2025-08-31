<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StampMission extends Model
{
    use HasFactory;

    // 상태 상수
    const STATUS_WAITING = 'waiting';       // 대기 상태
    const STATUS_IN_PROGRESS = 'in_progress'; // 진행 중
    const STATUS_COMPLETED = 'completed';   // 완료됨
    const STATUS_FAILED = 'failed';         // 실패

    protected $fillable = [
        'user_id',
        'level',
        'mission_count',
        'target_mission_count',
        'is_completed',
        'is_rewarded',
        'status',
        'reward_points',
        'mission_date',
    ];

    protected $casts = [
        'is_completed' => 'boolean',
        'is_rewarded' => 'boolean',
        'mission_date' => 'date',
        'created_at' => 'datetime:Y-m-d H:i:s',
        'updated_at' => 'datetime:Y-m-d H:i:s',
    ];

    /**
     * 스탬프 미션에 해당하는 사용자
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * 스탬프 미션의 당첨자들
     */
    public function winners(): HasMany
    {
        return $this->hasMany(StampMissionWinner::class);
    }

    /**
     * 출석체크 버튼이 활성화되었는지 확인
     */
    public function isCheckButtonActive(): bool
    {
        return $this->mission_count >= $this->target_mission_count;
    }
}
