<?php

namespace Database\Factories;

use App\Models\ShopType;
use Illuminate\Database\Eloquent\Factories\Factory;

class ShopTypeFactory extends Factory
{
    protected $model = ShopType::class;

    public function definition()
    {
        return [
            'name' => $this->faker->word, // 가맹점 타입 이름
        ];
    }
} 