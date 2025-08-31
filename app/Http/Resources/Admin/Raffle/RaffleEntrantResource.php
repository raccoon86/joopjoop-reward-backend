<?php

declare(strict_types=1);

namespace App\Http\Resources\Admin\Raffle;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class RaffleEntrantResource extends JsonResource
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
            'user_id' => $this->user_id,
            'nickname' => $this->whenLoaded('user', fn() => $this->user->nickname),
            'name' => $this->whenLoaded('user', fn() => $this->user->name),
            'email' => $this->whenLoaded('user', fn() => $this->user->email),
            'phone_number' => $this->whenLoaded('user', fn() => $this->user->phone_number),
            'profile_image' => $this->whenLoaded('user', fn() => $this->user->profile_photo_url),
            'entries_count' => $this->entries_count,
            'status' => $this->status,
            'entry_data' => $this->entry_data,
            'created_at' => $this->created_at->format('Y-m-d H:i'),
            'updated_at' => $this->updated_at->format('Y-m-d H:i'),
        ];
    }
}
