<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UserEventMissionStatus extends Model
{
    protected $table = 'user_event_mission_status';
    protected $fillable = [
        'user_id',
        'event_mission_type',
        'status',
        'start_date',
        'end_date'
    ];

    // 상태 상수 정의
    public const STATUS_WAITING = 'waiting';
    public const STATUS_STARTED = 'started';
    public const STATUS_SUCCESS = 'success';
    public const STATUS_FAILED = 'failed';
    public const STATUS_COMPLETED = 'completed';

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
