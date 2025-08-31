<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Gem;
use App\Models\GemInventory;
use App\Models\Currency;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use Tymon\JWTAuth\Facades\JWTAuth;

class GemGameApiTest extends TestCase
{
    use RefreshDatabase;

    protected $user;
    protected $token;

    protected function setUp(): void
    {
        parent::setUp();
        
        // 테스트 유저 생성
        $this->user = User::factory()->create([
            'email' => 'test@example.com',
            'password' => bcrypt('password'),
        ]);
        
        // JWT 토큰 생성
        $this->token = JWTAuth::fromUser($this->user);
    }

    /** @test */
    public function 보상_지급_API_테스트()
    {
        $response = $this->postJson('/api/game/gem/reward', [], [
            'Authorization' => 'Bearer ' . $this->token
        ]);

        $response->assertStatus(200)
                 ->assertJsonStructure([
                     'status',
                     'data' => [
                         'result' => [
                             'reward' => [
                                 'item_id',
                                 'item_name',
                                 'quantity',
                                 'total_quantity'
                             ],
                             'message'
                         ]
                     ]
                 ]);

        // 보상이 강화석 또는 파괴방지석인지 확인
        $itemName = $response->json('data.result.reward.item_name');
        $this->assertContains($itemName, ['강화석', '파괴방지석']);
    }

    /** @test */
    public function 인벤토리_조회_API_테스트()
    {
        // 테스트 아이템 생성
        GemInventory::factory()->create([
            'user_id' => $this->user->id,
            'item_type' => GemInventory::ITEM_TYPE_ENHANCEMENT_STONE,
            'quantity' => 5,
            'total_obtained' => 10,
            'total_used' => 5,
        ]);

        GemInventory::factory()->create([
            'user_id' => $this->user->id,
            'item_type' => GemInventory::ITEM_TYPE_PROTECTION_STONE,
            'quantity' => 3,
            'total_obtained' => 5,
            'total_used' => 2,
        ]);

        $response = $this->getJson('/api/game/gem/inventory', [
            'Authorization' => 'Bearer ' . $this->token
        ]);

        $response->assertStatus(200)
                 ->assertJsonStructure([
                     'status',
                     'data' => [
                         'result' => [
                             'enhancement_stone' => [
                                 'item_id',
                                 'item_name',
                                 'quantity',
                                 'total_obtained',
                                 'total_used'
                             ],
                             'protection_stone' => [
                                 'item_id',
                                 'item_name',
                                 'quantity',
                                 'total_obtained',
                                 'total_used'
                             ]
                         ]
                     ]
                 ])
                 ->assertJson([
                     'data' => [
                         'result' => [
                             'enhancement_stone' => [
                                 'item_name' => '강화석',
                                 'quantity' => 5
                             ],
                             'protection_stone' => [
                                 'item_name' => '파괴방지석',
                                 'quantity' => 3
                             ]
                         ]
                     ]
                 ]);
    }

    /** @test */
    public function 인증_없이_보상_요청시_실패_테스트()
    {
        $response = $this->postJson('/api/game/gem/reward');

        $response->assertStatus(401);
    }

    /** @test */
    public function 여러번_보상_지급_테스트()
    {
        // 첫 번째 보상
        $response1 = $this->postJson('/api/game/gem/reward', [], [
            'Authorization' => 'Bearer ' . $this->token
        ]);

        $response1->assertStatus(200);

        // 두 번째 보상
        $response2 = $this->postJson('/api/game/gem/reward', [], [
            'Authorization' => 'Bearer ' . $this->token
        ]);

        $response2->assertStatus(200);

        // 두 번 모두 성공해야 함
        $this->assertEquals('success', $response1->json('status'));
        $this->assertEquals('success', $response2->json('status'));
    }

    /** @test */
    public function 보석_강화_API_성공_테스트()
    {
        // 테스트 보석 생성 (레벨 1)
        $gem = Gem::factory()->create([
            'user_id' => $this->user->id,
            'level' => 1,
            'status' => Gem::STATUS_NORMAL,
        ]);

        // 사용자 통화 생성
        Currency::factory()->create([
            'user_id' => $this->user->id,
            'amount' => 0,
        ]);

        $response = $this->postJson('/api/game/gem/upgrade', [
            'gem_id' => $gem->id,
            'use_enhancement_stone' => false,
            'use_protection_stone' => false,
        ], [
            'Authorization' => 'Bearer ' . $this->token
        ]);

        $response->assertStatus(200)
                 ->assertJsonStructure([
                     'status',
                     'data' => [
                         'result' => [
                             'result',
                             'user' => [
                                 'user_id',
                                 'nickname',
                                 'profile_photo_url',
                                 'currency'
                             ],
                             'gem' => [
                                 'level',
                                 'success_rate',
                                 'is_enhancement_stone',
                                 'is_protection_stone'
                             ],
                             'inventory'
                         ]
                     ]
                 ]);

        // 결과가 boolean인지 확인
        $this->assertIsBool($response->json('data.result.result'));
    }

    /** @test */
    public function 강화권_사용_보석_강화_테스트()
    {
        // 테스트 보석 생성
        $gem = Gem::factory()->create([
            'user_id' => $this->user->id,
            'level' => 5,
            'status' => Gem::STATUS_NORMAL,
        ]);

        // 강화권 생성
        GemInventory::factory()->create([
            'user_id' => $this->user->id,
            'item_type' => GemInventory::ITEM_TYPE_ENHANCEMENT_STONE,
            'quantity' => 5,
        ]);

        // 사용자 통화 생성
        Currency::factory()->create([
            'user_id' => $this->user->id,
            'amount' => 0,
        ]);

        $response = $this->postJson('/api/game/gem/upgrade', [
            'gem_id' => $gem->id,
            'use_enhancement_stone' => true,
            'use_protection_stone' => false,
        ], [
            'Authorization' => 'Bearer ' . $this->token
        ]);

        $response->assertStatus(200);

        // 강화권이 소모되었는지 확인
        $enhancementStone = GemInventory::where('user_id', $this->user->id)
            ->where('item_type', GemInventory::ITEM_TYPE_ENHANCEMENT_STONE)
            ->first();
        
        $this->assertEquals(4, $enhancementStone->quantity);
    }

    /** @test */
    public function 파괴방지권_사용_보석_강화_테스트()
    {
        // 테스트 보석 생성 (파괴 가능한 레벨)
        $gem = Gem::factory()->create([
            'user_id' => $this->user->id,
            'level' => 7,
            'status' => Gem::STATUS_NORMAL,
        ]);

        // 파괴방지권 생성
        GemInventory::factory()->create([
            'user_id' => $this->user->id,
            'item_type' => GemInventory::ITEM_TYPE_PROTECTION_STONE,
            'quantity' => 3,
        ]);

        // 사용자 통화 생성
        Currency::factory()->create([
            'user_id' => $this->user->id,
            'amount' => 0,
        ]);

        $response = $this->postJson('/api/game/gem/upgrade', [
            'gem_id' => $gem->id,
            'use_enhancement_stone' => false,
            'use_protection_stone' => true,
        ], [
            'Authorization' => 'Bearer ' . $this->token
        ]);

        $response->assertStatus(200);

        // 파괴방지권이 소모되었는지 확인
        $protectionStone = GemInventory::where('user_id', $this->user->id)
            ->where('item_type', GemInventory::ITEM_TYPE_PROTECTION_STONE)
            ->first();
        
        $this->assertEquals(2, $protectionStone->quantity);
    }

    /** @test */
    public function 존재하지_않는_보석_강화시_새_보석_생성_테스트()
    {
        // 사용자 통화 생성
        Currency::factory()->create([
            'user_id' => $this->user->id,
            'amount' => 0,
        ]);

        // 기존 보석이 없는 상태에서 요청
        $response = $this->postJson('/api/game/gem/upgrade', [
            'gem_id' => 99999,
            'use_enhancement_stone' => false,
            'use_protection_stone' => false,
        ], [
            'Authorization' => 'Bearer ' . $this->token
        ]);

        $response->assertStatus(200);

        // 새로운 보석이 생성되었는지 확인
        $this->assertDatabaseHas('gems', [
            'user_id' => $this->user->id,
            'level' => 1,
            'status' => Gem::STATUS_NORMAL,
        ]);

        // 응답에서 보석 레벨이 1인지 확인 (새로 생성된 보석의 결과)
        $gemLevel = $response->json('data.result.gem.level');
        $this->assertTrue($gemLevel >= 1); // 강화 성공 시 2, 실패 시 1
    }

    /** @test */
    public function 강화권_부족시_실패_테스트()
    {
        // 테스트 보석 생성
        $gem = Gem::factory()->create([
            'user_id' => $this->user->id,
            'level' => 1,
            'status' => Gem::STATUS_NORMAL,
        ]);

        // 강화권 없음 (수량 0)
        GemInventory::factory()->create([
            'user_id' => $this->user->id,
            'item_type' => GemInventory::ITEM_TYPE_ENHANCEMENT_STONE,
            'quantity' => 0,
        ]);

        $response = $this->postJson('/api/game/gem/upgrade', [
            'gem_id' => $gem->id,
            'use_enhancement_stone' => true,
            'use_protection_stone' => false,
        ], [
            'Authorization' => 'Bearer ' . $this->token
        ]);

        $response->assertStatus(500)
                 ->assertJson([
                     'status' => 'error'
                 ]);
    }

    /** @test */
    public function 파괴된_보석_강화시_실패_테스트()
    {
        // 파괴된 보석 생성
        $gem = Gem::factory()->create([
            'user_id' => $this->user->id,
            'level' => 0,
            'status' => Gem::STATUS_DESTROYED,
        ]);

        $response = $this->postJson('/api/game/gem/upgrade', [
            'gem_id' => $gem->id,
            'use_enhancement_stone' => false,
            'use_protection_stone' => false,
        ], [
            'Authorization' => 'Bearer ' . $this->token
        ]);

        $response->assertStatus(500)
                 ->assertJson([
                     'status' => 'error'
                 ]);
    }

    /** @test */
    public function 인증_없이_강화_요청시_실패_테스트()
    {
        $response = $this->postJson('/api/game/gem/upgrade', [
            'gem_id' => 1,
            'use_enhancement_stone' => false,
            'use_protection_stone' => false,
        ]);

        $response->assertStatus(401);
    }

    /** @test */
    public function 게임_시작_API_테스트()
    {
        // 사용자 통화 생성
        Currency::factory()->create([
            'user_id' => $this->user->id,
            'amount' => 1000,
        ]);

        $response = $this->getJson('/api/game/gem/start', [
            'Authorization' => 'Bearer ' . $this->token
        ]);

        $response->assertStatus(200)
                 ->assertJsonStructure([
                     'status',
                     'data' => [
                         'result' => [
                             'result',
                             'user' => [
                                 'user_id',
                                 'nickname',
                                 'profile_photo_url',
                                 'currency'
                             ],
                             'gem' => [
                                 'gem_id',
                                 'level',
                                 'success_rate',
                                 'is_enhancement_stone',
                                 'is_protection_stone'
                             ],
                             'inventory'
                         ]
                     ]
                 ]);

        // 게임 시작 성공 여부 확인
        $this->assertTrue($response->json('data.result.result'));

        // 새로운 보석이 생성되었는지 확인
        $this->assertDatabaseHas('gems', [
            'user_id' => $this->user->id,
            'level' => 1,
            'status' => Gem::STATUS_NORMAL,
        ]);

        // 보석 레벨이 1인지 확인
        $this->assertEquals(1, $response->json('data.result.gem.level'));
    }

    /** @test */
    public function 기존_보석이_있는_경우_게임_시작_테스트()
    {
        // 기존 보석 생성
        $gem = Gem::factory()->create([
            'user_id' => $this->user->id,
            'level' => 5,
            'status' => Gem::STATUS_NORMAL,
        ]);

        // 사용자 통화 생성
        Currency::factory()->create([
            'user_id' => $this->user->id,
            'amount' => 500,
        ]);

        // 강화석 인벤토리 생성
        GemInventory::factory()->create([
            'user_id' => $this->user->id,
            'item_type' => GemInventory::ITEM_TYPE_ENHANCEMENT_STONE,
            'quantity' => 3,
            'total_obtained' => 5,
            'total_used' => 2,
        ]);

        $response = $this->getJson('/api/game/gem/start', [
            'Authorization' => 'Bearer ' . $this->token
        ]);

        $response->assertStatus(200);

        // 기존 보석 정보가 반환되는지 확인
        $this->assertEquals($gem->id, $response->json('data.result.gem.gem_id'));
        $this->assertEquals(5, $response->json('data.result.gem.level'));
        $this->assertTrue($response->json('data.result.gem.is_enhancement_stone'));
        $this->assertFalse($response->json('data.result.gem.is_protection_stone'));

        // 인벤토리 정보 확인
        $inventory = $response->json('data.result.inventory');
        $this->assertEquals(3, $inventory[0]['quantity']); // 강화석
        $this->assertEquals(0, $inventory[1]['quantity']); // 파괴방지석
    }

    /** @test */
    public function 인증_없이_게임_시작_요청시_실패_테스트()
    {
        $response = $this->getJson('/api/game/gem/start');

        $response->assertStatus(401);
    }

    /** @test */
    public function 보석_판매_API_성공_테스트()
    {
        // 테스트 보석 생성
        $gem = Gem::factory()->create([
            'user_id' => $this->user->id,
            'level' => 5,
            'status' => Gem::STATUS_NORMAL,
        ]);

        // 사용자 통화 생성
        Currency::factory()->create([
            'user_id' => $this->user->id,
            'amount' => 100,
        ]);

        $response = $this->postJson("/api/game/gem/{$gem->id}/sell", [], [
            'Authorization' => 'Bearer ' . $this->token
        ]);

        $response->assertStatus(200)
                 ->assertJsonStructure([
                     'status',
                     'data' => [
                         'result' => [
                             'result',
                             'user' => [
                                 'user_id',
                                 'nickname',
                                 'profile_photo_url',
                                 'currency'
                             ],
                             'gem' => [
                                 'gem_id',
                                 'level',
                                 'status'
                             ],
                             'sell_info' => [
                                 'points_earned',
                                 'daily_attempts_remaining'
                             ]
                         ]
                     ]
                 ]);

        // 판매 성공 여부 확인
        $this->assertTrue($response->json('data.result.result'));

        // 보석 상태가 sold로 변경되었는지 확인
        $this->assertDatabaseHas('gems', [
            'id' => $gem->id,
            'status' => Gem::STATUS_SOLD,
        ]);

        // 포인트가 지급되었는지 확인 (레벨 5 = 80포인트)
        $this->assertEquals(180, $response->json('data.result.user.currency')); // 100 + 80

        // 일일 강화 횟수가 차감되었는지 확인 (5회 차감)
        $this->assertEquals(25, $response->json('data.result.sell_info.daily_attempts_remaining')); // 30 - 5
    }

    /** @test */
    public function 파괴된_보석_판매시_실패_테스트()
    {
        // 파괴된 보석 생성
        $gem = Gem::factory()->create([
            'user_id' => $this->user->id,
            'level' => 5,
            'status' => Gem::STATUS_DESTROYED,
        ]);

        $response = $this->postJson("/api/game/gem/{$gem->id}/sell", [], [
            'Authorization' => 'Bearer ' . $this->token
        ]);

        $response->assertStatus(500)
                 ->assertJson([
                     'status' => 'error'
                 ]);
    }

    /** @test */
    public function 이미_판매된_보석_판매시_실패_테스트()
    {
        // 이미 판매된 보석 생성
        $gem = Gem::factory()->create([
            'user_id' => $this->user->id,
            'level' => 5,
            'status' => Gem::STATUS_SOLD,
        ]);

        $response = $this->postJson("/api/game/gem/{$gem->id}/sell", [], [
            'Authorization' => 'Bearer ' . $this->token
        ]);

        $response->assertStatus(500)
                 ->assertJson([
                     'status' => 'error'
                 ]);
    }

    /** @test */
    public function 다른_사용자의_보석_판매시_실패_테스트()
    {
        // 다른 사용자 생성
        $otherUser = User::factory()->create();

        // 다른 사용자의 보석 생성
        $gem = Gem::factory()->create([
            'user_id' => $otherUser->id,
            'level' => 5,
            'status' => Gem::STATUS_NORMAL,
        ]);

        $response = $this->postJson("/api/game/gem/{$gem->id}/sell", [], [
            'Authorization' => 'Bearer ' . $this->token
        ]);

        $response->assertStatus(500)
                 ->assertJson([
                     'status' => 'error'
                 ]);
    }

    /** @test */
    public function 인증_없이_보석_판매_요청시_실패_테스트()
    {
        $response = $this->postJson('/api/game/gem/1/sell');

        $response->assertStatus(401);
    }

    /** @test */
    public function 레벨별_판매_포인트_테스트()
    {
        // 레벨 1 보석
        $gem1 = Gem::factory()->create([
            'user_id' => $this->user->id,
            'level' => 1,
            'status' => Gem::STATUS_NORMAL,
        ]);

        // 레벨 10 보석
        $gem10 = Gem::factory()->create([
            'user_id' => $this->user->id,
            'level' => 10,
            'status' => Gem::STATUS_NORMAL,
        ]);

        // 사용자 통화 생성
        Currency::factory()->create([
            'user_id' => $this->user->id,
            'amount' => 0,
        ]);

        // 레벨 1 보석 판매
        $response1 = $this->postJson("/api/game/gem/{$gem1->id}/sell", [], [
            'Authorization' => 'Bearer ' . $this->token
        ]);

        $response1->assertStatus(200);
        $this->assertEquals(10, $response1->json('data.result.sell_info.points_earned')); // 레벨 1 = 10포인트

        // 레벨 10 보석 판매
        $response10 = $this->postJson("/api/game/gem/{$gem10->id}/sell", [], [
            'Authorization' => 'Bearer ' . $this->token
        ]);

        $response10->assertStatus(200);
        $this->assertEquals(800, $response10->json('data.result.sell_info.points_earned')); // 레벨 10 = 800포인트
    }
} 