<?php

declare(strict_types=1);

namespace App\Http\Resources\Api\Raffle;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class RaffleResource extends JsonResource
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
            'voucher_image' => $this->voucher->image_url,
            'voucher_name' => $this->voucher->name,
            'voucher_value' => $this->voucher_value,
            'total_winners' => $this->total_winners,
            'remaining_time' => $this->remaining_time,
            'total_entries' => $this->total_entries,
            'user_entry' => $this->user_entry,
            'user_tickets' => $this->user_tickets,
        ];
    }
}
