<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Gem;
use App\Models\GemInventory;
use App\Models\UserGemGame;
use Illuminate\Database\Seeder;

class GemGameSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // 테스트용 유저가 있는지 확인
        $testUser = User::where('email', 'test@example.com')->first();
        
        if (!$testUser) {
            // 테스트 유저 생성
            $testUser = User::create([
                'name' => '테스트 유저',
                'nickname' => '테스터',
                'email' => 'test@example.com',
                'password' => bcrypt('password'),
                'provider' => User::PROVIDER_EMAIL,
                'is_active' => true,
                'is_marketing_agreed' => true,
            ]);
        }

        // 유저의 게임 데이터 생성
        UserGemGame::firstOrCreate(
            ['user_id' => $testUser->id],
            [
                'daily_attempts_used' => 0,
                'enhancement_stone_enabled' => false,
                'protection_stone_enabled' => false,
                'total_points_earned' => 0,
            ]
        );

        // 테스트용 보석 생성 (레벨 1~5)
        for ($level = 1; $level <= 5; $level++) {
            Gem::firstOrCreate(
                [
                    'user_id' => $testUser->id,
                    'level' => $level,
                ],
                [
                    'status' => Gem::STATUS_NORMAL,
                ]
            );
        }

        // 테스트용 강화권과 파괴방지권 지급
        $enhancementStone = GemInventory::firstOrCreate(
            [
                'user_id' => $testUser->id,
                'item_type' => GemInventory::ITEM_TYPE_ENHANCEMENT_STONE
            ],
            [
                'quantity' => 10,
                'total_obtained' => 10,
                'total_used' => 0,
                'last_obtained_at' => now(),
            ]
        );

        $protectionStone = GemInventory::firstOrCreate(
            [
                'user_id' => $testUser->id,
                'item_type' => GemInventory::ITEM_TYPE_PROTECTION_STONE
            ],
            [
                'quantity' => 5,
                'total_obtained' => 5,
                'total_used' => 0,
                'last_obtained_at' => now(),
            ]
        );

        // 기존에 수량이 0이면 추가 지급
        if ($enhancementStone->quantity === 0) {
            $enhancementStone->addItem(10, 'seeder');
        }

        if ($protectionStone->quantity === 0) {
            $protectionStone->addItem(5, 'seeder');
        }
    }
} 