<?php

namespace App\Http\Resources\Api\Voucher;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserVoucherResource extends JsonResource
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
            'voucher_image' => $this->voucher->image_url,
            'value' => $this->value,
            'status' => $this->status,
            'purchased_date' => $this->purchased_date,
        ];
    }
}
