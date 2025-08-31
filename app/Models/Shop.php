<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * @OA\Schema(
 *     schema="Shop",
 *     title="Shop",
 *     description="가맹점 모델",
 *     @OA\Property(property="id", type="integer", example=1, description="가맹점 ID"),
 *     @OA\Property(property="name", type="string", example="테스트 가맹점", description="가맹점명"),
 *     @OA\Property(property="shop_type", type="string", example="테스트 가맹점 카테고리", description="가맹점 카테고리"),
 *     @OA\Property(property="address", type="string", example="서울시 강남구", description="주소"),
 *     @OA\Property(property="phone_number", type="string", example="02-1234-5678", description="전화번호"),
 *     @OA\Property(property="place_id", type="string", example="12345", description="플레이스 ID"),
 *     @OA\Property(property="place_url", type="string", example="https://place.example.com/12345", description="플레이스 URL"),
 *     @OA\Property(property="attraction", type="string", example="첫번째 명소", description="명소"),
 *     @OA\Property(property="is_active", type="boolean", example=true, description="활성화 여부"),
 *     @OA\Property(property="mission_active_status", type="boolean", example=true, description="미션 활성화 상태"),
 *     @OA\Property(property="start_date", type="string", format="date", example="2023-01-01", description="시작일"),
 *     @OA\Property(
 *         property="phone_keywords",
 *         type="array",
 *         description="전화번호 키워드",
 *         @OA\Items(
 *             type="object",
 *             @OA\Property(property="id", type="integer", example=1),
 *             @OA\Property(property="shop_id", type="integer", example=1),
 *             @OA\Property(property="is_visit_mission", type="boolean", example=true),
 *             @OA\Property(property="is_report", type="boolean", example=true),
 *             @OA\Property(property="is_active", type="boolean", example=true),
 *             @OA\Property(property="is_phone", type="boolean", example=true),
 *             @OA\Property(property="is_address", type="boolean", example=true),
 *             @OA\Property(property="is_attraction", type="boolean", example=true),
 *             @OA\Property(property="created_at", type="string", example="2023-01-01 12:00:00"),
 *             @OA\Property(property="updated_at", type="string", example="2023-01-01 12:00:00")
 *         )
 *     ),
 *     @OA\Property(
 *         property="address_keywords",
 *         type="array",
 *         description="주소 키워드",
 *         @OA\Items(
 *             type="object",
 *             @OA\Property(property="id", type="integer", example=1),
 *             @OA\Property(property="shop_id", type="integer", example=1),
 *             @OA\Property(property="is_visit_mission", type="boolean", example=true),
 *             @OA\Property(property="is_report", type="boolean", example=true),
 *             @OA\Property(property="is_active", type="boolean", example=true),
 *             @OA\Property(property="is_phone", type="boolean", example=true),
 *             @OA\Property(property="is_address", type="boolean", example=true),
 *             @OA\Property(property="is_attraction", type="boolean", example=true),
 *             @OA\Property(property="created_at", type="string", example="2023-01-01 12:00:00"),
 *             @OA\Property(property="updated_at", type="string", example="2023-01-01 12:00:00")
 *         )
 *     ),
 *     @OA\Property(
 *         property="attraction_keywords",
 *         type="array",
 *         description="명소 키워드",
 *         @OA\Items(
 *             type="object",
 *             @OA\Property(property="id", type="integer", example=1),
 *             @OA\Property(property="shop_id", type="integer", example=1),
 *             @OA\Property(property="is_visit_mission", type="boolean", example=true),
 *             @OA\Property(property="is_report", type="boolean", example=true),
 *             @OA\Property(property="is_active", type="boolean", example=true),
 *             @OA\Property(property="is_phone", type="boolean", example=true),
 *             @OA\Property(property="is_address", type="boolean", example=true),
 *             @OA\Property(property="is_attraction", type="boolean", example=true),
 *             @OA\Property(property="created_at", type="string", example="2023-01-01 12:00:00"),
 *             @OA\Property(property="updated_at", type="string", example="2023-01-01 12:00:00")
 *         )
 *     ),
 *     @OA\Property(
 *         property="save_keywords",
 *         type="array",
 *         description="방문 키워드",
 *         @OA\Items(
 *             type="object",
 *             @OA\Property(property="id", type="integer", example=1),
 *             @OA\Property(property="shop_id", type="integer", example=1),
 *             @OA\Property(property="is_visit_mission", type="boolean", example=true),
 *             @OA\Property(property="is_report", type="boolean", example=true),
 *             @OA\Property(property="is_active", type="boolean", example=true),
 *             @OA\Property(property="is_phone", type="boolean", example=true),
 *             @OA\Property(property="is_address", type="boolean", example=true),
 *             @OA\Property(property="is_attraction", type="boolean", example=true),
 *             @OA\Property(property="created_at", type="string", example="2023-01-01 12:00:00"),
 *             @OA\Property(property="updated_at", type="string", example="2023-01-01 12:00:00")
 *         )
 *     ),
 *     @OA\Property(property="created_at", type="string", format="date-time", example="2023-01-01 12:00:00", description="생성일"),
 *     @OA\Property(property="updated_at", type="string", format="date-time", example="2023-01-01 12:00:00", description="수정일")
 * )
 */
class Shop extends Model
{
    use HasFactory;
    
    const MISSION_ACTIVE_STATUS_READY = 'ready';
    const MISSION_ACTIVE_STATUS_ACTIVE = 'active';
    const MISSION_ACTIVE_STATUS_PAUSED = 'paused';
    const MISSION_ACTIVE_STATUS_COMPLETED = 'completed';

    const MISSION_ACTIVE_STATUS_LIST = [
        self::MISSION_ACTIVE_STATUS_READY,
        self::MISSION_ACTIVE_STATUS_ACTIVE,
        self::MISSION_ACTIVE_STATUS_PAUSED,
        self::MISSION_ACTIVE_STATUS_COMPLETED,
    ];

    protected $fillable = [
        'name',
        'shop_type_id',
        'address',
        'phone_number',
        'place_id',
        'place_url',
        'keywords',
        'attraction',
        'is_active',
        'mission_active_status',
        'start_date',
        'end_date',
        'is_phone',
        'is_address',
        'is_attraction',
    ];

    protected $casts = [
        'created_at' => 'datetime:Y-m-d H:i:s',
        'updated_at' => 'datetime:Y-m-d H:i:s',
        'is_active' => 'boolean',
        'attraction' => 'string',
        'start_date' => 'date',
        'end_date' => 'date',
        'is_phone' => 'boolean',
        'is_address' => 'boolean',
        'is_attraction' => 'boolean',
    ];

    public function shopType()
    {
        return $this->belongsTo(ShopType::class); // 가맹점 타입과의 관계
    }

    public function keywords()
    {
        return $this->hasMany(Keyword::class);
    }

    public function missions()
    {
        return $this->hasMany(Mission::class); // 미션과의 관계
    }

    public function contracts()
    {
        return $this->hasMany(ShopContract::class); // 계약과의 관계
    }

    public function trafficKeywords()
    {
        return $this->hasMany(Keyword::class, 'shop_id', 'id')->where('is_visit_mission', true);
    }

    public function saveKeywords()
    {
        return $this->hasMany(Keyword::class, 'shop_id', 'id')->where('is_visit_mission', false);
    }
}
