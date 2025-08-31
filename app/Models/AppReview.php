<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AppReview extends Model
{
    use HasFactory;
    
    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'user_id',
        'is_reviewed',
        'platform',
    ];
    
    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'is_reviewed' => 'boolean',
    ];
    
    /**
     * 이 리뷰 기록을 가진 사용자
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }
    
    /**
     * 리뷰 상태가 확인되었는지 여부
     */
    public function isVerified(): bool
    {
        return $this->is_reviewed;
    }
}
