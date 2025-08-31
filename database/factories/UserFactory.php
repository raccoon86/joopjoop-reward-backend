<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class UserFactory extends Factory
{
    protected $model = User::class;

    public function definition()
    {
        return [
            'name' => $this->faker->name,
            'nickname' => $this->faker->unique()->userName,
            'email' => $this->faker->unique()->safeEmail,
            'phone_number' => $this->faker->phoneNumber,
            'gender' => $this->faker->randomElement(['male', 'female', 'other']),
            'birth_date' => $this->faker->date(),
            'referral_code' => strtoupper($this->faker->unique()->lexify('???????')),
            'provider' => 'email',
            'social_id' => null,
            'profile_photo_url' => null,
            'social_nickname' => null,
            'social_email' => null,
            'social_data' => null,
            'is_active' => true,
            'is_marketing_agreed' => false,
            'is_dormant' => false,
            'last_login_at' => null,
            'email_verified_at' => null,
            'password' => bcrypt('password123'),
            'remember_token' => null,
        ];
    }
}
