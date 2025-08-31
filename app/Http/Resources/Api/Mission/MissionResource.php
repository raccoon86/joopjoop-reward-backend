<?php

namespace App\Http\Resources\Api\Mission;

use Illuminate\Http\Resources\Json\JsonResource;

class MissionResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @param  mixed  $request
     * @return array
     */
    public function toArray($request)
    {
        return [
            'id' => $this->id,
            'type' => $this->missionType->name ?? "",
            'shop_name' => $this->shop->name ?? "",
            'keywords' => $this->keyword ?? "",
            'answer_required' => $this->answer_required ?? false,
            'reward' => isset($this->shopContract) ? $this->shopContract->getReward($this->missionType->name) : 5,
            'is_completed' => $this->is_completed ?? false,
            'place_id' => $this->shop->place_id ?? 0,
            'place_url' => $this->shop->place_url ?? "",
        ];
    }
}
