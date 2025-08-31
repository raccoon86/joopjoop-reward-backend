<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class MissionType extends Model
{
    use HasFactory;

    protected $fillable = ['name']; // 대량 할당 가능한 속성

    protected $casts = [
        'created_at' => 'datetime:Y-m-d H:i:s',
        'updated_at' => 'datetime:Y-m-d H:i:s',
    ];

    public function missions()
    {
        return $this->hasMany(Mission::class); // 미션과의 관계
    }
}