<?php

namespace App\Http\Resources\Admin\User;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserDetailResource extends JsonResource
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
            'name' => $this->name,
            'nickname' => $this->nickname,
            'email' => $this->email,
            'phone_number' => $this->phone_number,
            'gender' => $this->gender,
            'birth_date' => $this->birth_date,
            'lunar_birth_date' => $this->lunar_birth_date,
            'is_leap_month' => $this->is_leap_month,
            'referral_code' => $this->referral_code,
            'user_role' => $this->user_role,
            'provider' => $this->provider,
            'profile_photo_url' => $this->profile_photo_url,
            'social_nickname' => $this->social_nickname,
            'social_email' => $this->social_email,
            'is_active' => $this->is_active,
            'is_marketing_agreed' => $this->is_marketing_agreed,
            'last_login_at' => $this->last_login_at,
            'email_verified_at' => $this->email_verified_at,
            'currency' => $this->currency->points,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
