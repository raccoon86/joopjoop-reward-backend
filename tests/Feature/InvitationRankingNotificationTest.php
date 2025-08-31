<?php

namespace Tests\Feature;

use App\Models\InvitationRanking;
use App\Models\User;
use App\Repositories\Invitation\InvitationPointRepository;
use App\Repositories\Invitation\InvitationRankingRepository;
use App\Repositories\UserRepository;
use App\Services\Notification\UserNotificationService;
use App\Services\Ranking\InvitationRankingService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use Mockery;
use Tests\TestCase;

class InvitationRankingNotificationTest extends TestCase
{
    use RefreshDatabase;

    protected $invitationPointRepository;
    protected $invitationRankingRepository;
    protected $userRepository;
    protected $userNotificationService;
    protected $invitationRankingService;

    protected function setUp(): void
    {
        parent::setUp();

        // 각 리포지토리와 서비스에 대한 모킹 객체 생성
        $this->invitationPointRepository = Mockery::mock(InvitationPointRepository::class);
        $this->invitationRankingRepository = Mockery::mock(InvitationRankingRepository::class);
        $this->userRepository = Mockery::mock(UserRepository::class);
        $this->userNotificationService = Mockery::mock(UserNotificationService::class);

        // 테스트 대상 서비스 객체 생성
        $this->invitationRankingService = new InvitationRankingService(
            $this->invitationPointRepository,
            $this->invitationRankingRepository,
            $this->userRepository,
            $this->userNotificationService
        );
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    /** @test */
    public function 랭킹이_3단계_이상_오르면_상승_알림이_전송된다()
    {
        // 유저 생성
        $user = User::factory()->create();

        // 현재 주/월 키 설정
        $weekKey = '2025-15';
        $previousWeekKey = '2025-14';

        // 모킹 설정
        $this->invitationRankingRepository->shouldReceive('getCurrentWeekKey')
            ->once()
            ->andReturn($weekKey);

        $this->invitationRankingRepository->shouldReceive('getPreviousWeekKey')
            ->once()
            ->with($weekKey)
            ->andReturn($previousWeekKey);

        // 유저 포인트 준비
        $this->invitationPointRepository->shouldReceive('calculateWeeklyTotalPoints')
            ->once()
            ->with($user->id, $weekKey)
            ->andReturn(100);

        // 이전 랭킹 정보 준비 (5위)
        $previousRanking = new InvitationRanking();
        $previousRanking->user_id = $user->id;
        $previousRanking->current_rank = 5;

        $this->invitationRankingRepository->shouldReceive('getUserWeeklyRanking')
            ->once()
            ->with($user->id, $previousWeekKey)
            ->andReturn($previousRanking);

        // 업데이트된 랭킹 정보 (2위로 상승)
        $newRanking = new InvitationRanking();
        $newRanking->id = 1;
        $newRanking->user_id = $user->id;
        $newRanking->current_rank = 2;
        $newRanking->previous_rank = 5;
        $newRanking->rank_change = 3; // 3단계 상승

        $this->invitationRankingRepository->shouldReceive('saveWeeklyRanking')
            ->once()
            ->andReturn($newRanking);

        // 유저 조회 준비
        $this->userRepository->shouldReceive('findById')
            ->once()
            ->with($user->id)
            ->andReturn($user);

        // 알림 전송 예상
        $this->userNotificationService->shouldReceive('sendRankingIncreaseNotification')
            ->once()
            ->with($user, 3, 'weekly', 2)
            ->andReturn(['success' => true]);

        // 테스트 실행
        $this->invitationRankingService->updateWeeklyRankings();
    }

    /** @test */
    public function 랭킹이_3단계_이상_내려가면_하락_알림이_전송된다()
    {
        // 유저 생성
        $user = User::factory()->create();

        // 현재 월 키 설정
        $monthKey = '2025-04';
        $previousMonthKey = '2025-03';

        // 모킹 설정
        $this->invitationRankingRepository->shouldReceive('getCurrentMonthKey')
            ->once()
            ->andReturn($monthKey);

        $this->invitationRankingRepository->shouldReceive('getPreviousMonthKey')
            ->once()
            ->with($monthKey)
            ->andReturn($previousMonthKey);

        // 유저 포인트 준비
        $this->invitationPointRepository->shouldReceive('calculateMonthlyTotalPoints')
            ->once()
            ->with($user->id, $monthKey)
            ->andReturn(50);

        // 이전 랭킹 정보 준비 (2위)
        $previousRanking = new InvitationRanking();
        $previousRanking->user_id = $user->id;
        $previousRanking->current_rank = 2;

        $this->invitationRankingRepository->shouldReceive('getUserMonthlyRanking')
            ->once()
            ->with($user->id, $previousMonthKey)
            ->andReturn($previousRanking);

        // 업데이트된 랭킹 정보 (5위로 하락)
        $newRanking = new InvitationRanking();
        $newRanking->id = 1;
        $newRanking->user_id = $user->id;
        $newRanking->current_rank = 5;
        $newRanking->previous_rank = 2;
        $newRanking->rank_change = -3; // 3단계 하락

        $this->invitationRankingRepository->shouldReceive('saveMonthlyRanking')
            ->once()
            ->andReturn($newRanking);

        // 유저 조회 준비
        $this->userRepository->shouldReceive('findById')
            ->once()
            ->with($user->id)
            ->andReturn($user);

        // 알림 전송 예상
        $this->userNotificationService->shouldReceive('sendRankingDecreaseNotification')
            ->once()
            ->with($user, 3, 'monthly', 5)
            ->andReturn(['success' => true]);

        // 테스트 실행
        $this->invitationRankingService->updateMonthlyRankings();
    }

    /** @test */
    public function 랭킹이_2단계_이하로_변하면_알림이_전송되지_않는다()
    {
        // 유저 생성
        $user = User::factory()->create();

        // 현재 주 키 설정
        $weekKey = '2025-15';
        $previousWeekKey = '2025-14';

        // 모킹 설정
        $this->invitationRankingRepository->shouldReceive('getCurrentWeekKey')
            ->once()
            ->andReturn($weekKey);

        $this->invitationRankingRepository->shouldReceive('getPreviousWeekKey')
            ->once()
            ->with($weekKey)
            ->andReturn($previousWeekKey);

        // 유저 포인트 준비
        $this->invitationPointRepository->shouldReceive('calculateWeeklyTotalPoints')
            ->once()
            ->with($user->id, $weekKey)
            ->andReturn(80);

        // 이전 랭킹 정보 준비 (3위)
        $previousRanking = new InvitationRanking();
        $previousRanking->user_id = $user->id;
        $previousRanking->current_rank = 3;

        $this->invitationRankingRepository->shouldReceive('getUserWeeklyRanking')
            ->once()
            ->with($user->id, $previousWeekKey)
            ->andReturn($previousRanking);

        // 업데이트된 랭킹 정보 (4위로 하락, 2단계 이하 변동)
        $newRanking = new InvitationRanking();
        $newRanking->id = 1;
        $newRanking->user_id = $user->id;
        $newRanking->current_rank = 4;
        $newRanking->previous_rank = 3;
        $newRanking->rank_change = -1; // 1단계 하락, 임계값 미만

        $this->invitationRankingRepository->shouldReceive('saveWeeklyRanking')
            ->once()
            ->andReturn($newRanking);

        // 알림 서비스 호출이 없어야 함
        $this->userNotificationService->shouldNotReceive('sendRankingDecreaseNotification');
        $this->userNotificationService->shouldNotReceive('sendRankingIncreaseNotification');

        // 테스트 실행
        $this->invitationRankingService->updateWeeklyRankings();
    }

    /** @test */
    public function 알림_전송_후_notified_at_필드가_업데이트된다()
    {
        // 유저 및 랭킹 생성
        $user = User::factory()->create();
        $ranking = InvitationRanking::create([
            'user_id' => $user->id,
            'period_type' => 'weekly',
            'period_key' => '2025-15',
            'total_points' => 100,
            'current_rank' => 2,
            'previous_rank' => 5,
            'rank_change' => 3,
        ]);

        // 현재 주 키 설정
        $weekKey = '2025-15';
        $previousWeekKey = '2025-14';

        // 모킹 설정
        $this->invitationRankingRepository->shouldReceive('getCurrentWeekKey')
            ->once()
            ->andReturn($weekKey);

        $this->invitationRankingRepository->shouldReceive('getPreviousWeekKey')
            ->once()
            ->with($weekKey)
            ->andReturn($previousWeekKey);

        // 유저 포인트 준비
        $this->invitationPointRepository->shouldReceive('calculateWeeklyTotalPoints')
            ->once()
            ->with($user->id, $weekKey)
            ->andReturn(100);

        // 이전 랭킹 정보 준비
        $previousRanking = new InvitationRanking();
        $previousRanking->user_id = $user->id;
        $previousRanking->current_rank = 5;

        $this->invitationRankingRepository->shouldReceive('getUserWeeklyRanking')
            ->once()
            ->with($user->id, $previousWeekKey)
            ->andReturn($previousRanking);

        // 업데이트된 랭킹 정보
        $this->invitationRankingRepository->shouldReceive('saveWeeklyRanking')
            ->once()
            ->andReturn($ranking);

        // 유저 조회 준비
        $this->userRepository->shouldReceive('findById')
            ->once()
            ->with($user->id)
            ->andReturn($user);

        // 알림 전송 시 성공 응답
        $this->userNotificationService->shouldReceive('sendRankingIncreaseNotification')
            ->once()
            ->with($user, 3, 'weekly', 2)
            ->andReturn(['success' => true]);

        // 테스트 실행
        $this->invitationRankingService->updateWeeklyRankings();

        // 랭킹 다시 조회
        $refreshedRanking = InvitationRanking::find($ranking->id);

        // notified_at 필드가 업데이트되었는지 확인
        $this->assertNotNull($refreshedRanking->notified_at);
    }
}
