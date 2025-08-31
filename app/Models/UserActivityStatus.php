<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UserActivityStatus extends Model
{
    protected $table = 'user_activity_status';
    protected $fillable = [
        'user_id',
        'is_mission_available',
        'last_mission_available_at',
        'is_quiz_available',
        'last_quiz_available_at',
    ];

    protected $casts = [
        'is_mission_available' => 'boolean',
        'is_quiz_available' => 'boolean',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
