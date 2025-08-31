<?php

declare(strict_types=1);

namespace App\Http\Resources\Admin\Raffle;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class RaffleDetailResource extends JsonResource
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
            'voucher_name' => $this->whenLoaded('voucher', fn() => $this->voucher->name),
            'voucher_value' => $this->voucher_value,
            'total_winners' => $this->total_winners,
            'entry_limit_per_user' => $this->entry_limit_per_user,
            'start_at' => $this->start_at->format('Y-m-d H:i'),
            'end_at' => $this->end_at->format('Y-m-d H:i'),
            'is_active' => $this->is_active,
            'status' => $this->status,
            'remaining_time' => $this->when(isset($this->remaining_time), $this->remaining_time),
            'entries' => $this->whenLoaded('entries', function () {
                return RaffleEntrantResource::collection($this->entries);
            }),
            'winners' => $this->whenLoaded('winners', function () {
                return RaffleWinnerResource::collection($this->winners);
            }),
            'created_at' => $this->created_at->format('Y-m-d H:i'),
            'updated_at' => $this->updated_at->format('Y-m-d H:i'),
        ];
    }
}
