<?php

namespace Tests\Unit;

use App\Models\InvitationRanking;
use App\Models\User;
use App\Repositories\Invitation\InvitationRankingRepository;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InvitationRankingTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @var InvitationRankingRepository
     */
    protected $repository;

    protected function setUp(): void
    {
        parent::setUp();
        $this->repository = app(InvitationRankingRepository::class);
    }

    /** @test */
    public function 주간_랭킹_범위_메소드가_작동한다()
    {
        // 테스트용 사용자 생성
        $user = User::factory()->create();

        // 주간 랭킹 생성
        $weeklyRanking = InvitationRanking::create([
            'user_id' => $user->id,
            'period_type' => 'weekly',
            'period_key' => '2025-15',
            'total_points' => 100,
            'current_rank' => 1,
            'previous_rank' => 2,
            'rank_change' => 1,
        ]);

        // 월간 랭킹 생성
        $monthlyRanking = InvitationRanking::create([
            'user_id' => $user->id,
            'period_type' => 'monthly',
            'period_key' => '2025-04',
            'total_points' => 200,
            'current_rank' => 1,
            'previous_rank' => 3,
            'rank_change' => 2,
        ]);

        // 주간 랭킹 범위 메소드 테스트
        $weeklyRankings = InvitationRanking::weekly()->get();

        $this->assertEquals(1, $weeklyRankings->count());
        $this->assertTrue($weeklyRankings->contains($weeklyRanking));
        $this->assertFalse($weeklyRankings->contains($monthlyRanking));
    }

    /** @test */
    public function 월간_랭킹_범위_메소드가_작동한다()
    {
        // 테스트용 사용자 생성
        $user = User::factory()->create();

        // 주간 랭킹 생성
        $weeklyRanking = InvitationRanking::create([
            'user_id' => $user->id,
            'period_type' => 'weekly',
            'period_key' => '2025-15',
            'total_points' => 100,
            'current_rank' => 1,
            'previous_rank' => 2,
            'rank_change' => 1,
        ]);

        // 월간 랭킹 생성
        $monthlyRanking = InvitationRanking::create([
            'user_id' => $user->id,
            'period_type' => 'monthly',
            'period_key' => '2025-04',
            'total_points' => 200,
            'current_rank' => 1,
            'previous_rank' => 3,
            'rank_change' => 2,
        ]);

        // 월간 랭킹 범위 메소드 테스트
        $monthlyRankings = InvitationRanking::monthly()->get();

        $this->assertEquals(1, $monthlyRankings->count());
        $this->assertTrue($monthlyRankings->contains($monthlyRanking));
        $this->assertFalse($monthlyRankings->contains($weeklyRanking));
    }

    /** @test */
    public function 특정_기간_랭킹_범위_메소드가_작동한다()
    {
        // 테스트용 사용자 생성
        $user = User::factory()->create();

        // 2025-15 주 랭킹 생성
        $weeklyRanking1 = InvitationRanking::create([
            'user_id' => $user->id,
            'period_type' => 'weekly',
            'period_key' => '2025-15',
            'total_points' => 100,
            'current_rank' => 1,
            'previous_rank' => 2,
            'rank_change' => 1,
        ]);

        // 2025-16 주 랭킹 생성
        $weeklyRanking2 = InvitationRanking::create([
            'user_id' => $user->id,
            'period_type' => 'weekly',
            'period_key' => '2025-16',
            'total_points' => 150,
            'current_rank' => 1,
            'previous_rank' => 1,
            'rank_change' => 0,
        ]);

        // 특정 주 랭킹 범위 메소드 테스트
        $periodRankings = InvitationRanking::forPeriod('2025-15')->get();

        $this->assertEquals(1, $periodRankings->count());
        $this->assertTrue($periodRankings->contains($weeklyRanking1));
        $this->assertFalse($periodRankings->contains($weeklyRanking2));
    }

    /** @test */
    public function 사용자_관계_메소드가_정상적으로_동작한다()
    {
        // 테스트용 사용자 생성
        $user = User::factory()->create();

        // 랭킹 생성
        $ranking = InvitationRanking::create([
            'user_id' => $user->id,
            'period_type' => 'weekly',
            'period_key' => '2025-15',
            'total_points' => 100,
            'current_rank' => 1,
            'previous_rank' => 2,
            'rank_change' => 1,
        ]);

        // 관계 메소드 테스트
        $this->assertEquals($user->id, $ranking->user->id);
    }

    /** @test */
    public function 리포지토리_주간_랭킹_조회_메소드가_작동한다()
    {
        // 테스트용 사용자 생성
        $user = User::factory()->create();

        // 주간 랭킹 생성
        $weeklyRanking = InvitationRanking::create([
            'user_id' => $user->id,
            'period_type' => 'weekly',
            'period_key' => '2025-15',
            'total_points' => 100,
            'current_rank' => 1,
            'previous_rank' => 2,
            'rank_change' => 1,
        ]);

        // 리포지토리 메소드 테스트
        $rankings = $this->repository->getWeeklyRankings('2025-15');

        $this->assertEquals(1, $rankings->count());
        $this->assertEquals($weeklyRanking->id, $rankings->first()->id);
    }

    /** @test */
    public function 리포지토리_월간_랭킹_조회_메소드가_작동한다()
    {
        // 테스트용 사용자 생성
        $user = User::factory()->create();

        // 월간 랭킹 생성
        $monthlyRanking = InvitationRanking::create([
            'user_id' => $user->id,
            'period_type' => 'monthly',
            'period_key' => '2025-04',
            'total_points' => 200,
            'current_rank' => 1,
            'previous_rank' => 3,
            'rank_change' => 2,
        ]);

        // 리포지토리 메소드 테스트
        $rankings = $this->repository->getMonthlyRankings('2025-04');

        $this->assertEquals(1, $rankings->count());
        $this->assertEquals($monthlyRanking->id, $rankings->first()->id);
    }

    /** @test */
    public function 리포지토리_사용자별_주간_랭킹_조회_메소드가_작동한다()
    {
        // 테스트용 사용자 생성
        $user1 = User::factory()->create();
        $user2 = User::factory()->create();

        // 주간 랭킹 생성
        $ranking1 = InvitationRanking::create([
            'user_id' => $user1->id,
            'period_type' => 'weekly',
            'period_key' => '2025-15',
            'total_points' => 100,
            'current_rank' => 1,
            'previous_rank' => 2,
            'rank_change' => 1,
        ]);

        $ranking2 = InvitationRanking::create([
            'user_id' => $user2->id,
            'period_type' => 'weekly',
            'period_key' => '2025-15',
            'total_points' => 80,
            'current_rank' => 2,
            'previous_rank' => 1,
            'rank_change' => -1,
        ]);

        // 리포지토리 메소드 테스트
        $userRanking = $this->repository->getUserWeeklyRanking($user1->id, '2025-15');

        $this->assertNotNull($userRanking);
        $this->assertEquals($ranking1->id, $userRanking->id);
    }

    /** @test */
    public function 리포지토리_사용자별_월간_랭킹_조회_메소드가_작동한다()
    {
        // 테스트용 사용자 생성
        $user1 = User::factory()->create();
        $user2 = User::factory()->create();

        // 월간 랭킹 생성
        $ranking1 = InvitationRanking::create([
            'user_id' => $user1->id,
            'period_type' => 'monthly',
            'period_key' => '2025-04',
            'total_points' => 200,
            'current_rank' => 1,
            'previous_rank' => 3,
            'rank_change' => 2,
        ]);

        $ranking2 = InvitationRanking::create([
            'user_id' => $user2->id,
            'period_type' => 'monthly',
            'period_key' => '2025-04',
            'total_points' => 150,
            'current_rank' => 2,
            'previous_rank' => 2,
            'rank_change' => 0,
        ]);

        // 리포지토리 메소드 테스트
        $userRanking = $this->repository->getUserMonthlyRanking($user1->id, '2025-04');

        $this->assertNotNull($userRanking);
        $this->assertEquals($ranking1->id, $userRanking->id);
    }

    /** @test */
    public function 리포지토리_현재_주_키_가져오기_메소드가_작동한다()
    {
        // 현재 주 객체
        $now = Carbon::now();
        $expectedWeekKey = sprintf('%04d-%02d', $now->year, $now->weekOfYear);

        // 리포지토리 메소드 테스트
        $weekKey = $this->repository->getCurrentWeekKey();

        $this->assertEquals($expectedWeekKey, $weekKey);
    }

    /** @test */
    public function 리포지토리_현재_월_키_가져오기_메소드가_작동한다()
    {
        // 현재 월 객체
        $now = Carbon::now();
        $expectedMonthKey = $now->format('Y-m');

        // 리포지토리 메소드 테스트
        $monthKey = $this->repository->getCurrentMonthKey();

        $this->assertEquals($expectedMonthKey, $monthKey);
    }
}
