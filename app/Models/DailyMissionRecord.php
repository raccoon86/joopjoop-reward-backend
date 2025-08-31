<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class DailyMissionRecord extends Model
{
    use HasFactory;

    protected $fillable = [
        'shop_id',
        'visit_mission_count',
        'place_mission_count',
        'date',
        'visit_start_date',
        'visit_end_date',
        'place_start_date',
        'place_end_date',
    ]; // 대량 할당 가능한 속성

    protected $casts = [
        'date' => 'datetime:Y-m-d H:i:s',
        'visit_start_date' => 'datetime:Y-m-d H:i:s',
        'visit_end_date' => 'datetime:Y-m-d H:i:s',
        'place_start_date' => 'datetime:Y-m-d H:i:s',
        'place_end_date' => 'datetime:Y-m-d H:i:s',
        'created_at' => 'datetime:Y-m-d H:i:s',
        'updated_at' => 'datetime:Y-m-d H:i:s',
    ];

    public function shop()
    {
        return $this->belongsTo(Shop::class); // 가맹점과의 관계
    }
}
