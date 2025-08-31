<?php

namespace Tests\Feature;

use App\Models\InvitationRanking;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use Tymon\JWTAuth\Facades\JWTAuth;

class InvitationRankingApiTest extends TestCase
{
    use RefreshDatabase;

    protected $user;
    protected $token;

    protected function setUp(): void
    {
        parent::setUp();
        
        // 테스트 사용자 생성 및 토큰 발급
        $this->user = User::factory()->create();
        $this->token = JWTAuth::fromUser($this->user);
    }

    /** @test */
    public function 주간_랭킹_API_엔드포인트가_올바르게_동작한다()
    {
        // 현재 주 키
        $weekKey = Carbon::now()->format('Y-W');
        
        // 여러 사용자 및 랭킹 생성
        $users = User::factory()->count(5)->create();
        
        // 랭킹 데이터 생성
        foreach ($users as $index => $user) {
            InvitationRanking::create([
                'user_id' => $user->id,
                'period_type' => 'weekly',
                'period_key' => $weekKey,
                'total_points' => 100 - ($index * 10), // 0번째가 가장 높은 점수
                'current_rank' => $index + 1,          // 1, 2, 3, 4, 5 순위
                'previous_rank' => 0,
                'rank_change' => 0,
            ]);
        }
        
        // 로그인한 사용자의 랭킹 생성
        InvitationRanking::create([
            'user_id' => $this->user->id,
            'period_type' => 'weekly',
            'period_key' => $weekKey,
            'total_points' => 30,
            'current_rank' => 6,
            'previous_rank' => 0,
            'rank_change' => 0,
        ]);
        
        // API 호출
        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
        ])->getJson('/api/invitation/rankings/weekly');
        
        // 응답 검증
        $response->assertStatus(200)
                ->assertJsonStructure([
                    'status',
                    'data' => [
                        'rankings',
                        'my_ranking'
                    ]
                ]);
        
        // 랭킹 데이터 검증
        $response->assertJsonCount(5, 'data.rankings'); // 상위 5개 랭킹만 반환
        $response->assertJsonPath('data.rankings.0.rank', 1); // 첫 번째 항목이 1위
        $response->assertJsonPath('data.my_ranking.rank', 6); // 내 랭킹이 6위
    }
    
    /** @test */
    public function 월간_랭킹_API_엔드포인트가_올바르게_동작한다()
    {
        // 현재 월 키
        $monthKey = Carbon::now()->format('Y-m');
        
        // 여러 사용자 및 랭킹 생성
        $users = User::factory()->count(5)->create();
        
        // 랭킹 데이터 생성
        foreach ($users as $index => $user) {
            InvitationRanking::create([
                'user_id' => $user->id,
                'period_type' => 'monthly',
                'period_key' => $monthKey,
                'total_points' => 200 - ($index * 20), // 0번째가 가장 높은 점수
                'current_rank' => $index + 1,          // 1, 2, 3, 4, 5 순위
                'previous_rank' => 0,
                'rank_change' => 0,
            ]);
        }
        
        // 로그인한 사용자의 랭킹 생성
        InvitationRanking::create([
            'user_id' => $this->user->id,
            'period_type' => 'monthly',
            'period_key' => $monthKey,
            'total_points' => 40,
            'current_rank' => 8,
            'previous_rank' => 10,
            'rank_change' => 2,
        ]);
        
        // API 호출
        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
        ])->getJson('/api/invitation/rankings/monthly');
        
        // 응답 검증
        $response->assertStatus(200)
                ->assertJsonStructure([
                    'status',
                    'data' => [
                        'rankings',
                        'my_ranking'
                    ]
                ]);
        
        // 랭킹 데이터 검증
        $response->assertJsonCount(5, 'data.rankings'); // 상위 5개 랭킹만 반환
        $response->assertJsonPath('data.rankings.0.rank', 1); // 첫 번째 항목이 1위
        $response->assertJsonPath('data.my_ranking.rank', 8); // 내 랭킹이 8위
        $response->assertJsonPath('data.my_ranking.rank_change', 2); // 랭킹 변화량이 2
    }
    
    /** @test */
    public function 인증되지_않은_사용자는_랭킹_API_접근이_거부된다()
    {
        // 인증 헤더 없이 API 호출
        $response = $this->getJson('/api/invitation/rankings/weekly');
        
        // 401 Unauthorized 응답 확인
        $response->assertStatus(401);
    }
    
    /** @test */
    public function 랭킹이_없는_경우_빈_결과를_반환한다()
    {
        // 랭킹 데이터 없음
        
        // API 호출
        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
        ])->getJson('/api/invitation/rankings/weekly');
        
        // 응답 검증
        $response->assertStatus(200)
                ->assertJsonStructure([
                    'status',
                    'data' => [
                        'rankings',
                        'my_ranking'
                    ]
                ]);
        
        // 빈 랭킹 리스트 및 내 랭킹 없음 확인
        $response->assertJsonCount(0, 'data.rankings');
        $response->assertJsonPath('data.my_ranking', null);
    }
    
    /** @test */
    public function limit_파라미터로_결과_개수를_제한할_수_있다()
    {
        // 현재 주 키
        $weekKey = Carbon::now()->format('Y-W');
        
        // 여러 사용자 및 랭킹 생성
        $users = User::factory()->count(10)->create();
        
        // 랭킹 데이터 생성
        foreach ($users as $index => $user) {
            InvitationRanking::create([
                'user_id' => $user->id,
                'period_type' => 'weekly',
                'period_key' => $weekKey,
                'total_points' => 100 - ($index * 5),
                'current_rank' => $index + 1,
                'previous_rank' => 0,
                'rank_change' => 0,
            ]);
        }
        
        // limit=3으로 API 호출
        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
        ])->getJson('/api/invitation/rankings/weekly?limit=3');
        
        // 응답 검증
        $response->assertStatus(200);
        
        // 요청한 개수(3개)만 반환되는지 확인
        $response->assertJsonCount(3, 'data.rankings');
    }
} 