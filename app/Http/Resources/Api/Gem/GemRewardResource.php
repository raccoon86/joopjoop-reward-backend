<?php

namespace App\Http\Resources\Api\Gem;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class GemRewardResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'reward' => [
                'item_id' => $this->resource['item_id'],
                'item_name' => $this->resource['item_name'],
                'quantity' => $this->resource['quantity'],
                'total_quantity' => $this->resource['total_quantity'],
            ],
            'message' => $this->resource['item_name'] . ' ' . $this->resource['quantity'] . '개를 획득했습니다!'
        ];
    }
}
