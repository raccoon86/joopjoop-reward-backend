<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
/**
 * @OA\Schema(
 *     schema="VoucherValue",
 *     title="Voucher Value",
 *     description="바우처 값 모델",
 *     @OA\Property(property="id", type="integer", example=1, description="바우처 값 ID"),
 *     @OA\Property(property="value", type="string", example="10000", description="바우처 값"),
 *     @OA\Property(property="created_at", type="string", format="date-time", example="2023-01-01 00:00:00", description="생성일"),
 *     @OA\Property(property="updated_at", type="string", format="date-time", example="2023-01-01 00:00:00", description="수정일")
 * )
 */
class VoucherValue extends Model
{
    use HasFactory;

    protected $fillable = [
        'value',
        'voucher_id',
        'voucher_code',
        'limit_day',
    ]; // 대량 할당 가능한 속성

    protected $casts = [
        'created_at' => 'datetime:Y-m-d H:i:s',
        'updated_at' => 'datetime:Y-m-d H:i:s',
    ];

    public function voucher(): BelongsTo      
    {
        return $this->belongsTo(Voucher::class);
    }
}