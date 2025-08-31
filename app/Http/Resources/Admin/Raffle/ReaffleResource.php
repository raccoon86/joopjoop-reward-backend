<?php

namespace App\Http\Resources\Admin\Raffle;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ReaffleResource extends JsonResource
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
            'episode' => $this->episode,
            'voucher_id' => $this->voucher_id,
            'voucher_name' => $this->voucher->name,
            'total_winners' => $this->total_winners,
            'entry_limit_per_user' => $this->entry_limit_per_user,
            'start_at' => $this->start_at,
            'end_at' => $this->end_at,
            'entry_count' => $this->entry_count,
            'unique_entrants_count' => $this->unique_entrants_count,
            'winner_count' => $this->winner_count,
            'is_active' => $this->is_active,
            'status' => $this->status,
            'remaining_time' => $this->remaining_time,
            'created_at' => $this->created_at->format('Y-m-d H:i'),
            'updated_at' => $this->updated_at->format('Y-m-d H:i'),
        ];
    }
}
