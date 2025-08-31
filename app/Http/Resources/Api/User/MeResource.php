<?php

namespace App\Http\Resources\Api\User;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MeResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @param  mixed  $request
     * @return array
     */
    public function toArray($request): array
    {
        return [
            'id' => $this->id,
            'email' => $this->email,
            'name' => $this->name,
            'nickname' => $this->nickname,
            'phone_number' => $this->phone_number,
            'profile' => $this->profile_photo_url,
            'gender' => $this->gender,
            'birth_date' => $this->birth_date,
            'lunar_birth_date' => $this->lunar_birth_date,
            'is_leap_month' => $this->is_leap_month,
            'points' => $this->currency->points,
            'tickets' => $this->currency->tickets,
            'is_marketing_agreed' => $this->is_marketing_agreed,
            'is_active' => $this->is_active,
            'is_referral_used' => $this->is_referral_used,
            'is_phone_verified' => $this->is_phone_verified,
            'referral_code' => $this->referral_code,
            'provider' => $this->provider,
            'created_at' => $this->created_at,
        ];
    }
}

