<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Fortune extends Model
{
    protected $fillable = [
        'user_id',
        'total_fortune',
        'love_fortune',
        'health_fortune',
        'wealth_fortune',
        'family_fortune',
        'gpt_model',
        'prompt_tokens',
        'completion_tokens',
        'total_tokens',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
