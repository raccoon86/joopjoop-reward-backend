<?php

declare(strict_types=1);

namespace App\Http\Resources\Admin\Raffle;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class RaffleWinnerResource extends JsonResource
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
            'user_id' => $this->user->id,
            'nickname' => $this->user->nickname,
            'name' => $this->user->name,
            'email' => $this->user->email,
            'entries_count' => $this->entry->entries_count,
            'awarded_at' => $this->awarded_at ? $this->awarded_at->format('Y-m-d H:i') : null,
            'created_at' => $this->created_at->format('Y-m-d H:i'),
            'updated_at' => $this->updated_at->format('Y-m-d H:i'),
        ];
    }
}
