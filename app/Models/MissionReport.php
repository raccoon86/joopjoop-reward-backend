<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MissionReport extends Model
{
    protected $fillable = [
        'user_id',
        'mission_id',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function mission()
    {
        return $this->belongsTo(Mission::class);
    }
}
