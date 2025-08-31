<?php

declare(strict_types=1);

namespace App\Http\Resources\Api\Event;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class EventListResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'notification_type_name' => $this->type->name,
            'notification_type_color' => $this->type->color,
            'thumbnail' => $this->thumbnail,
            'title' => $this->title,
            'date' => $this->created_at?->format('Y년 m월 d일'),
            'start_date' => $this->start_date->format('Y-m-d'),
            'end_date' => $this->end_date->format('Y-m-d'),
        ];
    }
}
