<?php

namespace Tests\Feature;

use App\Models\InvitationRanking;
use App\Models\User;
use App\Repositories\Invitation\InvitationRankingRepository;
use App\Services\Ranking\InvitationRankingService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Log;
use Mockery;
use Tests\TestCase;

class InvitationRankingResetTest extends TestCase
{
    use RefreshDatabase;

    /** @test */
    public function 주간_랭킹_초기화_명령어가_실행된다()
    {
        // 모의 서비스 생성
        $serviceMock = Mockery::mock(InvitationRankingService::class);
        $this->app->instance(InvitationRankingService::class, $serviceMock);

        // 서비스의 resetWeeklyRankings 메소드가 호출될 것으로 예상
        $serviceMock->shouldReceive('resetWeeklyRankings')
            ->once()
            ->andReturn(null);

        // 테스트 실행
        $exitCode = Artisan::call('invitation:update-rankings', [
            '--type' => 'weekly',
            '--reset' => true
        ]);

        // 명령이 성공적으로 실행되었는지 확인
        $this->assertEquals(0, $exitCode);
    }

    /** @test */
    public function 월간_랭킹_초기화_명령어가_실행된다()
    {
        // 모의 서비스 생성
        $serviceMock = Mockery::mock(InvitationRankingService::class);
        $this->app->instance(InvitationRankingService::class, $serviceMock);

        // 서비스의 resetMonthlyRankings 메소드가 호출될 것으로 예상
        $serviceMock->shouldReceive('resetMonthlyRankings')
            ->once()
            ->andReturn(null);

        // 테스트 실행
        $exitCode = Artisan::call('invitation:update-rankings', [
            '--type' => 'monthly',
            '--reset' => true
        ]);

        // 명령이 성공적으로 실행되었는지 확인
        $this->assertEquals(0, $exitCode);
    }

    /** @test */
    public function 주간_랭킹이_실제로_초기화된다()
    {
        // 테스트용 사용자 생성
        $user = User::factory()->create();

        // 현재 주 키
        $weekKey = Carbon::now()->format('Y-W');

        // 테스트 랭킹 데이터 생성
        InvitationRanking::create([
            'user_id' => $user->id,
            'period_type' => 'weekly',
            'period_key' => $weekKey,
            'total_points' => 100,
            'current_rank' => 1,
            'previous_rank' => 2,
            'rank_change' => 1,
        ]);

        // 초기화 전 랭킹 데이터가 있는지 확인
        $this->assertEquals(1, InvitationRanking::weekly()->where('period_key', $weekKey)->count());

        // 실제 서비스 인스턴스화
        $rankingRepository = app(InvitationRankingRepository::class);
        $service = new InvitationRankingService(
            app('App\Repositories\Invitation\InvitationPointRepository'),
            $rankingRepository,
            app('App\Repositories\UserRepository'),
            app('App\Services\Notification\UserNotificationService')
        );

        // 랭킹 초기화 실행
        $service->resetWeeklyRankings();

        // 초기화 후 랭킹 데이터가 없어졌는지 확인
        $this->assertEquals(0, InvitationRanking::weekly()->where('period_key', $weekKey)->count());
    }

    /** @test */
    public function 월간_랭킹이_실제로_초기화된다()
    {
        // 테스트용 사용자 생성
        $user = User::factory()->create();

        // 현재 월 키
        $monthKey = Carbon::now()->format('Y-m');

        // 테스트 랭킹 데이터 생성
        InvitationRanking::create([
            'user_id' => $user->id,
            'period_type' => 'monthly',
            'period_key' => $monthKey,
            'total_points' => 100,
            'current_rank' => 1,
            'previous_rank' => 2,
            'rank_change' => 1,
        ]);

        // 초기화 전 랭킹 데이터가 있는지 확인
        $this->assertEquals(1, InvitationRanking::monthly()->where('period_key', $monthKey)->count());

        // 실제 서비스 인스턴스화
        $rankingRepository = app(InvitationRankingRepository::class);
        $service = new InvitationRankingService(
            app('App\Repositories\Invitation\InvitationPointRepository'),
            $rankingRepository,
            app('App\Repositories\UserRepository'),
            app('App\Services\Notification\UserNotificationService')
        );

        // 랭킹 초기화 실행
        $service->resetMonthlyRankings();

        // 초기화 후 랭킹 데이터가 없어졌는지 확인
        $this->assertEquals(0, InvitationRanking::monthly()->where('period_key', $monthKey)->count());
    }

    /** @test */
    public function both_옵션으로_주간과_월간_랭킹이_모두_초기화된다()
    {
        // 테스트용 사용자 생성
        $user = User::factory()->create();

        // 현재 주/월 키
        $weekKey = Carbon::now()->format('Y-W');
        $monthKey = Carbon::now()->format('Y-m');

        // 테스트 랭킹 데이터 생성 (주간)
        InvitationRanking::create([
            'user_id' => $user->id,
            'period_type' => 'weekly',
            'period_key' => $weekKey,
            'total_points' => 100,
            'current_rank' => 1,
            'previous_rank' => 2,
            'rank_change' => 1,
        ]);

        // 테스트 랭킹 데이터 생성 (월간)
        InvitationRanking::create([
            'user_id' => $user->id,
            'period_type' => 'monthly',
            'period_key' => $monthKey,
            'total_points' => 200,
            'current_rank' => 1,
            'previous_rank' => 3,
            'rank_change' => 2,
        ]);

        // 초기화 전 랭킹 데이터가 있는지 확인
        $this->assertEquals(1, InvitationRanking::weekly()->where('period_key', $weekKey)->count());
        $this->assertEquals(1, InvitationRanking::monthly()->where('period_key', $monthKey)->count());

        // 명령어 실행 (both 옵션)
        $exitCode = Artisan::call('invitation:update-rankings', [
            '--type' => 'both',
            '--reset' => true
        ]);

        // 명령이 성공적으로 실행되었는지 확인
        $this->assertEquals(0, $exitCode);

        // 초기화 후 랭킹 데이터가 없어졌는지 확인
        $this->assertEquals(0, InvitationRanking::weekly()->where('period_key', $weekKey)->count());
        $this->assertEquals(0, InvitationRanking::monthly()->where('period_key', $monthKey)->count());
    }
}
