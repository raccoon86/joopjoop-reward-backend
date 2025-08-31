<?php

declare(strict_types=1);

namespace App\Http\Resources\Admin\Shop;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ShopContractResource extends JsonResource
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
            'shop_id' => $this->shop_id,
            'shop_name' => $this->whenLoaded('shop', fn() => $this->shop->name),
            'visit_mission' => $this->visit_mission,
            'place_mission' => $this->place_mission,
            'visit_mission_reward' => $this->visit_mission_reward,
            'place_mission_reward' => $this->place_mission_reward,
            'contract_start_date' => $this->contract_start_date?->format('Y-m-d H:i:s'),
            'contract_end_date' => $this->contract_end_date?->format('Y-m-d H:i:s'),
            'status' => $this->status,
            'content' => $this->content,
            'created_at' => $this->created_at?->format('Y-m-d H:i:s'),
            'updated_at' => $this->updated_at?->format('Y-m-d H:i:s'),
        ];
    }
}
