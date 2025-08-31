<?php

namespace Database\Factories;

use App\Models\GemInventory;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\GemInventory>
 */
class GemInventoryFactory extends Factory
{
    protected $model = GemInventory::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $quantity = fake()->numberBetween(0, 50);
        $totalObtained = $quantity + fake()->numberBetween(0, 100);
        $totalUsed = $totalObtained - $quantity;

        return [
            'user_id' => User::factory(),
            'item_type' => fake()->randomElement([
                GemInventory::ITEM_TYPE_ENHANCEMENT_STONE,
                GemInventory::ITEM_TYPE_PROTECTION_STONE
            ]),
            'quantity' => $quantity,
            'total_obtained' => $totalObtained,
            'total_used' => $totalUsed,
            'last_obtained_at' => fake()->optional()->dateTimeBetween('-1 month', 'now'),
            'last_used_at' => fake()->optional()->dateTimeBetween('-1 month', 'now'),
        ];
    }

    /**
     * 강화권 타입으로 설정
     */
    public function enhancementStone(): static
    {
        return $this->state(fn (array $attributes) => [
            'item_type' => GemInventory::ITEM_TYPE_ENHANCEMENT_STONE,
        ]);
    }

    /**
     * 파괴방지권 타입으로 설정
     */
    public function protectionStone(): static
    {
        return $this->state(fn (array $attributes) => [
            'item_type' => GemInventory::ITEM_TYPE_PROTECTION_STONE,
        ]);
    }

    /**
     * 빈 인벤토리 상태
     */
    public function empty(): static
    {
        return $this->state(fn (array $attributes) => [
            'quantity' => 0,
            'total_obtained' => fake()->numberBetween(0, 20),
            'total_used' => fake()->numberBetween(0, 20),
        ]);
    }
}
