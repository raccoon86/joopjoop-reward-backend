<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LotterySession extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id','animal_first','animal_second','reward_amount','is_win','is_committed','committed_at'
    ];

    protected $casts = [
        'is_win' => 'boolean',
        'is_committed' => 'boolean',
        'committed_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function isCommitted(): bool
    {
        return $this->committed_at !== null;
    }
}
