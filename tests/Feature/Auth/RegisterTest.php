<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegisterTest extends TestCase
{
    // 테스트 데이터 초기화
    use RefreshDatabase;

    private array $defaultPassword = ['password' => 'password123'];

    /**
     * 회원가입 성공 테스트
     */
    public function test_user_can_register(): void
    {
        $userData = array_merge(
            User::factory()->make()->toArray(),
            $this->defaultPassword,
            ['gender' => 'male']
        );

        $response = $this->postJson('/api/auth/register', $userData);

        $response->assertStatus(201)
            ->assertJsonStructure([
                'status',
                'data' => [
                    'result' => [
                        'access_token',
                        'token_type',
                        'expires_in',
                        'message'
                    ],
                    'meta' => [
                        'timestamp',
                        'processing_time'
                    ]
                ]
            ]);

        $this->assertDatabaseHas('users', collect($userData)
            ->except(['password', 'remember_token', 'referral_code', 'last_login_at'])
            ->toArray()
        );
    }

    /**
     * 필수 필드 누락 시 실패 테스트
     */
    public function test_register_fails_with_missing_required_fields(): void
    {
        $response = $this->postJson('/api/auth/register', [
            'email' => fake()->email()
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['password', 'name', 'nickname']);
    }

    /**
     * 이메일 중복 시 실패 테스트
     */
    public function test_register_fails_with_duplicate_email(): void
    {
        $existingUser = User::factory()->create();
        
        $userData = array_merge(
            User::factory()->make(['email' => $existingUser->email])->toArray(),
            $this->defaultPassword
        );

        $response = $this->postJson('/api/auth/register', $userData);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['email']);
    }

    /**
     * 닉네임 중복 시 실패 테스트
     */
    public function test_register_fails_with_duplicate_nickname(): void
    {
        $existingUser = User::factory()->create();
        
        $userData = array_merge(
            User::factory()->make(['nickname' => $existingUser->nickname])->toArray(),
            $this->defaultPassword
        );

        $response = $this->postJson('/api/auth/register', $userData);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['nickname']);
    }

    /**
     * 추천 코드 생성 테스트
     */
    public function test_referral_code_is_generated(): void
    {
        $userData = array_merge(
            User::factory()->make()->toArray(),
            $this->defaultPassword
        );

        $response = $this->postJson('/api/auth/register', $userData);

        $response->assertStatus(201);

        $user = User::where('email', $userData['email'])->first();
        $this->assertNotNull($user->referral_code);
        $this->assertEquals(8, strlen($user->referral_code));
    }
} 