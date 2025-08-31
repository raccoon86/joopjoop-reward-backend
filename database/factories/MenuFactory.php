<?php

namespace Database\Factories;

use App\Models\Menu;
use App\Models\Shop; // Shop 모델을 import
use Illuminate\Database\Eloquent\Factories\Factory;

class MenuFactory extends Factory
{
    protected $model = Menu::class;

    public function definition()
    {
        return [
            'shop_id' => Shop::factory(), // 랜덤한 Shop ID 생성
            'name' => $this->faker->word, // 랜덤한 메뉴 이름 생성
        ];
    }
}