<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Mission extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'shop_id',
        'user_id',
        'mission_type_id',
        'keyword',
        'keyword_id',
        'correct_answer',
        'answer_required',
        'is_completed',
        'is_report',
        'user_ip',
        'user_agent',
        'completed_at',
        'report_at',
        'is_phone',
        'is_address',
        'is_attractions',
        'reward',
    ];

    protected $casts = [
        'completed_at' => 'datetime:Y-m-d H:i:s',
        'report_at' => 'datetime:Y-m-d H:i:s',
        'answer_required' => 'boolean',
        'is_completed' => 'boolean',
        'is_report' => 'boolean',
        'created_at' => 'datetime:Y-m-d H:i:s',
        'updated_at' => 'datetime:Y-m-d H:i:s',
        'is_phone' => 'boolean',
        'is_address' => 'boolean',
        'is_attractions' => 'boolean',
        'reward' => 'integer',
        'expired_at' => 'datetime:Y-m-d H:i:s',
    ];

    public function user()
    {
        return $this->belongsTo(User::class); // 유저와의 관계
    }

    public function shop()
    {
        return $this->belongsTo(Shop::class); // 가맹점과의 관계
    }

    public function userMissionLogs()
    {
        return $this->hasMany(UserMissionLog::class); // 유저 미션 로그와의 관계
    }

    public function missionType()
    {
        return $this->belongsTo(MissionType::class); // 미션 유형과의 관계
    }

    public function shopContract()
    {
        return $this->belongsTo(ShopContract::class, 'shop_id', 'shop_id'); // 계약과의 관계
    }

    public function keyword()
    {
        return $this->belongsTo(Keyword::class);
    }
}
