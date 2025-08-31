<?php

declare(strict_types=1);

namespace App\Http\Resources\Admin\Voucher;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class VoucherValueResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @param  Request  $request
     * @return array
     */
    public function toArray($request): array
    {
        return [
            'id' => $this->id,
            'voucher_name' => $this->voucher->name,
            'voucher_code' => $this->voucher_code,
            'value' => $this->value,
            'limit_day' => $this->limit_day,
            'created_at' => $this->created_at?->format('Y-m-d H:i:s'),
            'updated_at' => $this->updated_at?->format('Y-m-d H:i:s'),
        ];
    }
}
