<?php

declare(strict_types=1);

namespace App\Http\Resources\Admin\Shop;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ShopKeywordResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        if($this->is_active == false && $this->is_report == true) {
            $status = 'stop';
        } else {
            $status = 'warning';
        }
        return [
            'id' => $this->id,
            'shop_id' => $this->shop_id,
            'keyword' => $this->name,
            'is_visit_mission' => $this->is_visit_mission,
            'is_report' => $this->is_report,
            'is_active' => $this->is_active,
            'is_phone' => $this->is_phone,
            'is_address' => $this->is_address,
            'is_attraction' => $this->is_attraction,
            'created_at' => $this->created_at?->format('Y-m-d H:i:s'),
            'updated_at' => $this->updated_at?->format('Y-m-d H:i:s'),
        ];
    }
}
