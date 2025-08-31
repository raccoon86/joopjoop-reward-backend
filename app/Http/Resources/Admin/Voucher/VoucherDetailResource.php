<?php

namespace App\Http\Resources\Admin\Voucher;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class VoucherDetailResource extends JsonResource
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
            'name' => $this->name,
            'description' => $this->description,
            'exchange_description' => $this->exchange_description,
            'guide_description' => $this->guide_description,
            'warning_description' => $this->warning_description,
            'image_url' => $this->image_url,
            'is_active' => $this->is_active,
            'is_goal' => $this->is_goal,
        ];
    }
}
