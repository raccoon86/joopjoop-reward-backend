<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

/**
 * @OA\Schema(
 *     schema="ShopKeyword",
 *     title="Shop Keyword",
 *     description="가맹점 키워드 모델",
 *     @OA\Property(property="id", type="integer", example=1, description="키워드 ID"),
 *     @OA\Property(property="shop_id", type="integer", example=1, description="가맹점 ID"),
 *     @OA\Property(property="keyword", type="string", example="맛집", description="키워드"),
 *     @OA\Property(property="is_visit", type="boolean", example=true, description="방문 키워드 여부"),
 *     @OA\Property(property="is_available", type="boolean", example=true, description="활성화 여부"),
 *     @OA\Property(property="created_at", type="string", format="date-time", description="생성일"),
 *     @OA\Property(property="updated_at", type="string", format="date-time", description="수정일")
 * )
 */
class ShopKeyword extends Model
{
    use HasFactory;

    protected $fillable = [
        'shop_id',
        'keyword',
        'is_visit',
        'is_available'
    ]; // 대량 할당 가능한 속성

    protected $casts = [
        'created_at' => 'datetime:Y-m-d H:i:s',
        'updated_at' => 'datetime:Y-m-d H:i:s',
        'is_visit' => 'boolean',
        'is_available' => 'boolean',
    ];

    public function shop()
    {
        return $this->belongsTo(Shop::class); // 가맹점과의 관계
    }
}
