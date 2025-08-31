<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AttendanceMission extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'date',
        'status',
        'points',
        'level',
        'complete_mission_count',
        'target_mission_count',
        'chance',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
