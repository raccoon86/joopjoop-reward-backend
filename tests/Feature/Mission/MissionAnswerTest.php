<?php

namespace Tests\Feature\Mission;

use App\Models\User;
use App\Models\Mission;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MissionAnswerTest extends TestCase
{
    use RefreshDatabase;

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
     * 미션 정답 제출 성공 테스트
     */
    public function test_미션_정답_제출_성공_테스트(): void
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

        // 미션 생성
        $mission = Mission::factory()->create([
            'correct_answer' => '정답',
            'user_id' => User::first()->id,
        ]);

        // 정답 제출 요청
        $response = $this->withHeaders(['Authorization' => 'Bearer ' . $token])
            ->postJson('/api/mission/submit-answer', [
                'mission_id' => $mission->id,
                'user_answer' => '정답',
                'is_place' => false,
            ]);

        // 응답 검증
        $response->assertStatus(200)
            ->assertJsonStructure([
                'status',
                'data' => [
                    'result' => [
                        'mission_id',
                        'reward',
                        'is_done',
                    ],
                ],
            ]);
    }

    /**
     * 미션 정답 제출 실패 테스트 (유효하지 않은 미션)
     */
    public function test_미션_정답_제출_실패_테스트_유효하지_않은_미션(): void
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

        // 정답 제출 요청 (존재하지 않는 미션 ID)
        $response = $this->withHeaders(['Authorization' => 'Bearer ' . $token])
            ->postJson('/api/mission/submit-answer', [
                'mission_id' => 9999, // 존재하지 않는 미션 ID
                'user_answer' => '정답',
                'is_place' => false,
            ]);

        // 응답 검증
        $response->assertStatus(400)
            ->assertJson([
                'status' => 'fail',
                'data' => [
                    'error' => '유효하지 않은 미션입니다.',
                ],
            ]);
    }

    /**
     * 미션 정답 제출 실패 테스트 (정답 틀림)
     */
    public function test_미션_정답_제출_실패_테스트_정답_틀림(): void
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

        // 미션 생성
        $mission = Mission::factory()->create([
            'correct_answer' => '정답',
            'user_id' => User::first()->id,
        ]);

        // 정답 제출 요청 (틀린 정답)
        $response = $this->withHeaders(['Authorization' => 'Bearer ' . $token])
            ->postJson('/api/mission/submit-answer', [
                'mission_id' => $mission->id,
                'user_answer' => '틀린 정답',
                'is_place' => false,
            ]);

        // 응답 검증
        $response->assertStatus(400)
            ->assertJson([
                'status' => 'fail',
                'data' => [
                    'error' => '정답이 틀렸습니다.',
                ],
            ]);
    }
} 