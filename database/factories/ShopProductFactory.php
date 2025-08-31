<?php

namespace Database\Factories;

use App\Models\ShopProduct;
use Illuminate\Database\Eloquent\Factories\Factory;

class ShopProductFactory extends Factory
{
    protected $model = ShopProduct::class;

    public function definition()
    {
        return [
            'shop_id' => \App\Models\Shop::factory(), // Shop 모델의 팩토리를 사용하여 가맹점 ID 생성
            'click_count' => $this->faker->numberBetween(1, 100), // 클릭 횟수
            'place_count' => $this->faker->numberBetween(1, 100), // 플레이스 저장 횟수
            'click_reward' => $this->faker->numberBetween(1, 100), // 클릭 리워드 포인트
            'place_reward' => $this->faker->numberBetween(1, 100), // 플레이스 리워드 포인트
            'click_start_date' => $this->faker->dateTimeBetween('-1 month', 'now'), // 클릭 시작 날짜
            'click_end_date' => $this->faker->dateTimeBetween('now', '+1 month'), // 클릭 종료 날짜
            'place_start_date' => $this->faker->dateTimeBetween('-1 month', 'now'), // 플레이스 저장 시작 날짜
            'place_end_date' => $this->faker->dateTimeBetween('now', '+1 month'), // 플레이스 저장 종료 날짜
            'is_available' => $this->faker->boolean(chanceOfGettingTrue: 80), // 활성화 여부 (80% 확률로 true)
        ];
    }
} 