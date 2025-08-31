<?php

namespace App\Http\Resources\Api\Goal;


use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class GoalResource extends JsonResource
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
            'target_points' => $this->value,
            'start_date' => $this->start_date,
            'is_completed' => $this->is_completed ?? false,
            'is_acquired' => $this->is_acquired ?? false,
            'completed_date' => $this->completed_date,
            'acquired_date' => $this->acquired_date,
        ];
    }
}
