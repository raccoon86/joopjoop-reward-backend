<?php

namespace Database\Factories;

use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;

class ProductFactory extends Factory
{
    protected $model = Product::class;

    public function definition()
    {
        return [
            'name' => $this->faker->word, // 랜덤한 상품 이름 생성
            'click_count' => $this->faker->numberBetween(1, 100), // 클릭 횟수
            'place_count' => $this->faker->numberBetween(1, 100), // 플레이스 저장 횟수
        ];
    }
}