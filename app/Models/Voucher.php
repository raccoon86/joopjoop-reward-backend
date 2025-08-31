<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Voucher extends Model
{
    use HasFactory;

    protected $fillable = [
        'voucher_type_id',
        'name',
        'description',
        'exchange_description',
        'warning_description',
        'guide_description',
        'image_url',
        'barcode',
        'is_active', // 활성화 여부
        'is_goal', // 목표 여부
    ];



    protected $casts = [
        'is_active' => 'boolean',
        'is_goal' => 'boolean',
        'created_at' => 'datetime:Y-m-d H:i:s',
        'updated_at' => 'datetime:Y-m-d H:i:s',
    ];

    public function voucherType(): BelongsTo
    {
        return $this->belongsTo(VoucherType::class);
    }
}
