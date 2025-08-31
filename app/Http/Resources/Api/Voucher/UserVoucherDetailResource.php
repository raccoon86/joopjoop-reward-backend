<?php

namespace App\Http\Resources\Api\Voucher;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserVoucherDetailResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'voucher_id' => $this->voucher_id,
            'voucher_name' => $this->voucher->name,
            'description' => $this->voucher->description,
            'exchange_description' => $this->voucher->exchange_description,
            'warning_description' => $this->voucher->warning_description,
            'guide_description' => $this->voucher->guide_description,
            'voucher_image' => $this->voucher->image_url,
            'value' => $this->value,
            'limit_day' => $this->voucherValue->limit_day,
            'status' => $this->status,
            'purchased_date' => $this->purchased_date,
            'coupon_images' => $this->coupon_images,
            'voucher_code' => $this->voucherValue->code,
        ];
    }
}
