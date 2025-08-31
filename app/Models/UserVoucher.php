<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class UserVoucher extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'voucher_id',
        'value',
        'status',
        'purchased_date',
        'used_date',
        'voucher_code',
        'coupon_images',
        'order_number',
    ];

    protected $casts = [
        'purchase_date' => 'datetime:Y-m-d H:i:s',
        'used_date' => 'datetime:Y-m-d H:i:s',
        'created_at' => 'datetime:Y-m-d H:i:s',
        'updated_at' => 'datetime:Y-m-d H:i:s',
    ];

    public function user()
    {
        return $this->belongsTo(User::class); // 유저와의 관계
    }

    public function voucher()
    {
        return $this->belongsTo(Voucher::class); // 상품권과의 관계
    }

    public function voucherValue()
    {
        return $this->belongsTo(VoucherValue::class, 'voucher_code', 'voucher_code'); // 상품권 가치와의 관계
    }
}
