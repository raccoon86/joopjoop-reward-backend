<?php

namespace App\Http\Resources\Api\Notification;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class NotificationResource extends JsonResource
{
    /**
     * @OA\Schema(
     *     schema="NotificationResource",
     *     type="object",
     *     @OA\Property(property="id", type="integer"),
     *     @OA\Property(property="thumbnail", type="string"),
     *     @OA\Property(property="title", type="string"),
     *     @OA\Property(property="date", type="string"),
     * )
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'notification_type_id' => $this->type->id,
            'notification_type_name' => $this->type->name,
            'notification_type_color' => $this->type->color,
            'thumbnail' => $this->thumbnail,
            'title' => $this->title,
            'date' => $this->created_at->format('Y년 m월 d일'),
            'start_date' => $this->start_date->format('Y-m-d'),
            'end_date' => $this->end_date->format('Y-m-d'),
        ];
    }
}
