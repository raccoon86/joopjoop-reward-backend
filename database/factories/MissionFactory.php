<?php

namespace Database\Factories;

use App\Models\Mission;
use App\Models\Shop;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class MissionFactory extends Factory
{
    protected $model = Mission::class;

    public function definition()
    {
        return [
            'shop_id' => Shop::factory(), // Shop 모델의 팩토리를 사용하여 가맹점 ID 생성
            'user_id' => User::factory(), // User 모델의 팩토리를 사용하여 유저 ID 생성
            'type' => $this->faker->randomElement(['phone', 'address', 'sights', 'menu', 'place']),
            'correct_answer' => $this->faker->sentence(),
            'answer_required' => $this->faker->boolean(),
            'is_completed' => false,
        ];
    }
}