<?php

namespace Database\Factories;

use App\Models\Attraction;
use App\Models\Shop; // Shop 모델을 import
use Illuminate\Database\Eloquent\Factories\Factory;

class AttractionFactory extends Factory
{
    protected $model = Attraction::class;

    public function definition()
    {
        return [
            'shop_id' => Shop::factory(), // 랜덤한 Shop ID 생성
            'name' => $this->faker->word, // 랜덤한 명소 이름 생성
        ];
    }
}