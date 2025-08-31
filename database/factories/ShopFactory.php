<?php

namespace Database\Factories;

use App\Models\Shop;
use Illuminate\Database\Eloquent\Factories\Factory;

class ShopFactory extends Factory
{
    protected $model = Shop::class;

    public function definition()
    {
        return [
            'name' => $this->faker->company, // 가맹점 이름
            'shop_type_id' => \App\Models\ShopType::factory(), // ShopType 모델의 팩토리를 사용하여 가맹점 타입 생성
            'address' => $this->faker->address, // 가맹점 주소
            'phone_number' => $this->faker->phoneNumber, // 전화번호
            'place_id' => $this->faker->uuid, // 플레이스 ID
            'place_url' => $this->faker->url, // 장소 URL
            'keywords' => $this->faker->words(3, true), // 키워드
            'is_active' => $this->faker->boolean(80), // 활성화 여부 (80% 확률로 true)
        ];
    }
}
