<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

/**
 * @OA\Schema(
 *     schema="ShopContract",
 *     title="Shop Contract",
 *     description="가맹점 계약 모델",
 *     @OA\Property(property="id", type="integer", example=1, description="계약 ID"),
 *     @OA\Property(property="shop_id", type="integer", example=1, description="가맹점 ID"),
 *     @OA\Property(property="visit_mission", type="integer", example=5, description="방문 미션 수"),
 *     @OA\Property(property="place_mission", type="integer", example=3, description="장소 미션 수"),
 *     @OA\Property(property="visit_mission_reward", type="integer", example=1000, description="방문 미션 보상"),
 *     @OA\Property(property="place_mission_reward", type="integer", example=500, description="장소 미션 보상"),
 *     @OA\Property(property="contract_start_date", type="string", format="date-time", example="2025-01-01 00:00:00", description="계약 시작일"),
 *     @OA\Property(property="contract_end_date", type="string", format="date-time", example="2025-12-31 23:59:59", description="계약 종료일"),
 *     @OA\Property(property="status", type="string", enum={"pending", "active", "suspended", "expired"}, example="active", description="계약 상태"),
 *     @OA\Property(property="content", type="string", example="계약 내용", description="계약 내용"),
 *     @OA\Property(property="created_at", type="string", format="date-time", description="생성일"),
 *     @OA\Property(property="updated_at", type="string", format="date-time", description="수정일")
 * )
 */
class ShopContract extends Model
{
    use HasFactory;

    // 상태 상수 정의
    public const STATUS_PENDING = 'pending';
    public const STATUS_ACTIVE = 'active';
    public const STATUS_SUSPENDED = 'suspended';
    public const STATUS_EXPIRED = 'expired';

    protected $fillable = [
        'shop_id',
        'visit_mission',
        'place_mission',
        'visit_mission_reward',
        'place_mission_reward',
        'contract_start_date',
        'contract_end_date',
        'status',
        'content'
    ]; // 대량 할당 가능한 속성
    protected $casts = [
        'contract_start_date' => 'datetime:Y-m-d H:i:s',
        'contract_end_date' => 'datetime:Y-m-d H:i:s',
        'created_at' => 'datetime:Y-m-d H:i:s',
        'updated_at' => 'datetime:Y-m-d H:i:s',
    ];

    public function shop()
    {
        return $this->belongsTo(Shop::class); // 가맹점과의 관계
    }

    public function getReward($mission_type)
    {
        return $mission_type == 'place' ? $this->place_mission_reward : $this->visit_mission_reward;
    }
}
