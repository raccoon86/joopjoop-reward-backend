<?php

declare(strict_types=1);

namespace App\Http\Resources\Admin\Shop;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ShopResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'shop_type' => $this->whenLoaded('shopType', fn() => $this->shopType->name),
            'address' => $this->address,
            'phone_number' => $this->phone_number,
            'place_id' => $this->place_id,
            'place_url' => $this->place_url,
            'attraction' => $this->attraction,
            'is_active' => $this->is_active,
            'mission_active_status' => $this->mission_active_status,
            'start_date' => $this->contract_start_date,
            'end_date' => $this->contract_end_date,
            'keywords' => $this->whenLoaded('keywords', fn() => ShopKeywordResource::collection($this->keywords)),
            'created_at' => $this->created_at?->format('Y-m-d H:i:s'),
            'updated_at' => $this->updated_at?->format('Y-m-d H:i:s'),
        ];
    }
}
