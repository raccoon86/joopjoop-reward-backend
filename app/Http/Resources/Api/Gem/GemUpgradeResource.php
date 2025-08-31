<?php

namespace App\Http\Resources\Api\Gem;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class GemUpgradeResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'status' => $this->resource['status'],
            'user' => [
                'user_id' => $this->resource['user']->id,
                'nickname' => $this->resource['user']->nickname ?? '',
                'profile_photo_url' => $this->resource['user']->profile_photo_url ?? '',
                'currency' => $this->resource['user']->currency->amount ?? 0,
            ],
            'gem' => [
                'gem_id' => $this->resource['gem']->id,
                'level' => $this->resource['gem']->level ?? 1,
                'success_rate' => $this->resource['gem']->getBaseSuccessRate(),
                'is_enhancement_stone' => $this->resource['can_use_enhancement_stone'] ?? false,
                'is_protection_stone' => $this->resource['can_use_protection_stone'] ?? false,
                'is_destruction' => $this->resource['is_destruction'] ?? false,
                'protection_stone_used_count' => $this->resource['protection_stone_used_count'] ?? 0,
                'value' => $this->resource['value'] ?? 0,
            ],
            'inventory' => $this->resource['inventory'],
        ];
    }
}
