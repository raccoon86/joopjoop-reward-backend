<?php

declare(strict_types=1);

namespace App\Http\Resources\Admin\Award;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AwardResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'ranking' => $this->ranking,
            'user_id' => $this->user_id,
            'nickname' => $this->user?->nickname,
            'profile_image' => $this->user?->profile_photo_url,
            'points_awarded' => $this->points_awarded,
            'total_points' => $this->total_points ?? 0,
        ];
    }
}
