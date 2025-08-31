<?php

namespace App\Http\Resources\Api\Gem;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class GemSellResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'result' => $this->resource['result'],
            'user' => [
                'user_id' => $this->resource['user']->id,
                'nickname' => $this->resource['user']->nickname ?? '',
                'profile_photo_url' => $this->resource['user']->profile_photo_url ?? '',
                'currency' => $this->resource['user']->currency->amount ?? 0,
            ],
            'gem' => [
                'gem_id' => $this->resource['gem']->id,
                'level' => $this->resource['gem']->level ?? 1,
                'success_rate' => $this->resource['gem']->success_rate ?? 100,
                'is_enhancement_stone' => $this->resource['gem']->is_enhancement_stone ?? false,
                'is_protection_stone' => $this->resource['gem']->is_protection_stone ?? false,
            ],
            'sell_info' => [
                'points_earned' => $this->resource['points_earned'] ?? 0,
                'daily_attempts_remaining' => $this->resource['daily_attempts_remaining'] ?? 30,
            ],
        ];
    }
}
