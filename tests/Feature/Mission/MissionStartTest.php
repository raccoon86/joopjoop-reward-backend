<?php

namespace Tests\Feature\Mission;

use App\Models\User;
use App\Models\Shop;
use App\Models\ShopProduct;
use App\Models\Mission;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MissionStartTest extends TestCase
{

    private array $defaultUserData;

    protected function setUp(): void
    {
        parent::setUp();
        $this->defaultUserData = [
            'email' => fake()->unique()->safeEmail(),
            'password' => 'password123',
            'nickname' => fake()->userName(),
            'gender' => 'male',
        ];
    }

    /**
     * 미션 시작 성공 테스트
     */
    public function test_미션_시작_성공_테스트(): void
    {
        // 사용자 등록
        $userData = array_merge($this->defaultUserData, ['name' => fake()->name()]);
        $this->postJson('/api/auth/register', $userData);

        // 사용자 로그인
        $loginResponse = $this->postJson('/api/auth/login', [
            'email' => $this->defaultUserData['email'],
            'password' => $this->defaultUserData['password'],
        ]);

        $loginResponse->assertStatus(200); // 로그인 성공 확인

        $token = $loginResponse->json('data.result.access_token');

        // 필요한 상점 및 상품 데이터 생성
        $shop = Shop::factory()->create(); // Shop 생성

        ShopProduct::factory()->create([
            'shop_id' => $shop->id,
            'is_available' => true,
            'click_count' => random_int(1, 100),
            'place_count' => random_int(1, 100)
        ]);

        // 미션 생성
        $mission = Mission::factory()->create([
            'shop_id' => $shop->id,
        ]);

        // 미션 시작 요청
        $response = $this->withHeaders(['Authorization' => 'Bearer ' . $token])
            ->get('/api/mission/start');

        // 응답 검증
        $response->assertStatus(200)
            ->assertJsonStructure([
                'status',
                'data' => [
                    'result' => [
                        'mission_id',
                        'type',
                        'shop_name',
                        'remaining_missions',
                        'remaining_rewards',
                    ],
                    'meta' => [
                        'timestamp',
                        'processing_time',
                    ],
                ],
            ]);
    }

    /**
     * 유효하지 않은 미션 ID로 시작 시 실패 테스트
     */
    public function test_미션_시작_실패_테스트_유효하지_않은_미션_ID(): void
    {
        // 사용자 등록
        $userData = array_merge($this->defaultUserData, ['name' => fake()->name()]);
        $this->postJson('/api/auth/register', $userData);

        // 사용자 로그인
        $loginResponse = $this->postJson('/api/auth/login', [
            'email' => $this->defaultUserData['email'],
            'password' => $this->defaultUserData['password'],
        ]);

        $token = $loginResponse->json('data.result.access_token');

        // 미션 시작 요청 (유효하지 않은 미션 ID)
        $response = $this->withHeaders(['Authorization' => 'Bearer ' . $token])
            ->get('/api/mission/start');

        // 응답 검증
        $response->assertStatus(400)
            ->assertJson([
                'status' => 'fail',
                'data' => [
                    'error' => '가능한 미션이 없습니다.',
                ],
                'meta' => [
                    'timestamp' => now()->toIso8601String(),
                    'processing_time' => self::getProcessingTime()
                ]
            ]);
    }

    /**
     * 미션 디테일 조회 테스트
     */
    public function test_미션_디테일_조회_테스트(): void
    {
        // 사용자 등록
        $userData = array_merge($this->defaultUserData, ['name' => fake()->name()]);
        $this->postJson('/api/auth/register', $userData);

        // 사용자 로그인
        $loginResponse = $this->postJson('/api/auth/login', [
            'email' => $this->defaultUserData['email'],
            'password' => $this->defaultUserData['password'],
        ]);

        $token = $loginResponse->json('data.result.access_token');

        // 필요한 상점 및 상품 데이터 생성
        $shop = Shop::factory()->create(); // Shop 생성
        $shopProduct = ShopProduct::factory()->create([
            'shop_id' => $shop->id,
            'is_available' => true,
        ]);

        // 미션 생성
        $mission = Mission::factory()->create([
            'shop_id' => $shop->id,
        ]);

        // 미션 디테일 요청
        $response = $this->withHeaders(['Authorization' => 'Bearer ' . $token])
            ->get('/api/mission/' . $mission->id);

        // 응답 검증
        $response->assertStatus(200)
            ->assertJsonStructure([
                'status',
                'data' => [
                    'result' => [
                        'id',
                        'type',
                        'shop_name',
                        'keywords',
                        'answer_required',
                        'is_completed',
                        'reward',
                        'place_id',
                        'place_url',
                    ],
                ],
            ]);
    }
} 