<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * @OA\Schema(
 *     schema="ShopType",
 *     title="Shop Type",
 *     description="가맹점 카테고리 모델",
 *     @OA\Property(property="id", type="integer", example=1, description="카테고리 ID"),
 *     @OA\Property(property="name", type="string", example="음식점", description="카테고리명"),
 *     @OA\Property(property="created_at", type="string", format="date-time", description="생성일"),
 *     @OA\Property(property="updated_at", type="string", format="date-time", description="수정일")
 * )
 */
class ShopType extends Model
{
    use HasFactory;

    protected $fillable = ['name']; // 대량 할당 가능한 속성

    protected $casts = [
        'created_at' => 'datetime:Y-m-d H:i:s',
        'updated_at' => 'datetime:Y-m-d H:i:s',
    ];

    public function shops()
    {
        return $this->hasMany(Shop::class); // 가맹점과의 관계
    }
} 