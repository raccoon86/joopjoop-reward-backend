<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StampMissionWinner extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'stamp_mission_id',
        'level',
        'reward_points',
        'won_at',
    ];

    protected $casts = [
        'won_at' => 'date',
        'created_at' => 'datetime:Y-m-d H:i:s',
        'updated_at' => 'datetime:Y-m-d H:i:s',
    ];

    /**
     * 당첨자에 해당하는 사용자
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * 당첨된 스탬프 미션
     */
    public function stampMission(): BelongsTo
    {
        return $this->belongsTo(StampMission::class);
    }
}
