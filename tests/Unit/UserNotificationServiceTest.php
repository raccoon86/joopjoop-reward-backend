<?php

namespace Tests\Unit;

use App\Models\User;
use App\Services\Fcm\NotificationService;
use App\Services\Notification\UserNotificationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use Tests\TestCase;

class UserNotificationServiceTest extends TestCase
{
    use RefreshDatabase;

    protected $notificationService;
    protected $userNotificationService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->notificationService = Mockery::mock(NotificationService::class);
        $this->userNotificationService = new UserNotificationService($this->notificationService);
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    /** @test */
    public function 랭킹_상승_알림이_올바르게_전송된다()
    {
        // 테스트용 사용자 생성
        $user = User::factory()->create();

        // 상승 변화량, 랭킹 타입, 현재 랭킹
        $rankChange = 5;
        $rankingType = 'weekly';
        $currentRank = 3;

        // 알림 서비스가 예상대로 호출되는지 확인
        $this->notificationService->shouldReceive('sendToUser')
            ->once()
            ->with(
                $user,
                Mockery::any(), // 제목
                Mockery::on(function($body) use ($rankChange, $currentRank) {
                    return strpos($body, (string)$rankChange) !== false && // 변화량 포함
                           strpos($body, (string)$currentRank) !== false;  // 현재 랭킹 포함
                }),
                Mockery::on(function($data) use ($rankingType, $rankChange, $currentRank) {
                    return $data['type'] === 'ranking_increase' &&  // 알림 타입
                           $data['ranking_type'] === $rankingType && // 랭킹 타입
                           $data['rank_change'] === $rankChange &&   // 변화량
                           $data['current_rank'] === $currentRank;   // 현재 랭킹
                }),
                Mockery::any() // 옵션
            )
            ->andReturn(['success' => true]);

        // 테스트 실행
        $result = $this->userNotificationService->sendRankingIncreaseNotification(
            $user,
            $rankChange,
            $rankingType,
            $currentRank
        );

        // 결과 확인
        $this->assertTrue($result['success']);
    }

    /** @test */
    public function 랭킹_하락_알림이_올바르게_전송된다()
    {
        // 테스트용 사용자 생성
        $user = User::factory()->create();

        // 하락 변화량, 랭킹 타입, 현재 랭킹
        $rankChange = 4;
        $rankingType = 'monthly';
        $currentRank = 7;

        // 알림 서비스가 예상대로 호출되는지 확인
        $this->notificationService->shouldReceive('sendToUser')
            ->once()
            ->with(
                $user,
                Mockery::any(), // 제목
                Mockery::on(function($body) use ($rankChange, $currentRank) {
                    return strpos($body, (string)$rankChange) !== false && // 변화량 포함
                           strpos($body, (string)$currentRank) !== false;  // 현재 랭킹 포함
                }),
                Mockery::on(function($data) use ($rankingType, $rankChange, $currentRank) {
                    return $data['type'] === 'ranking_decrease' &&  // 알림 타입
                           $data['ranking_type'] === $rankingType && // 랭킹 타입
                           $data['rank_change'] === $rankChange &&   // 변화량
                           $data['current_rank'] === $currentRank;   // 현재 랭킹
                }),
                Mockery::any() // 옵션
            )
            ->andReturn(['success' => true]);

        // 테스트 실행
        $result = $this->userNotificationService->sendRankingDecreaseNotification(
            $user,
            $rankChange,
            $rankingType,
            $currentRank
        );

        // 결과 확인
        $this->assertTrue($result['success']);
    }

    /** @test */
    public function 주간_월간_텍스트가_올바르게_포함된다()
    {
        // 테스트용 사용자 생성
        $user = User::factory()->create();

        // 주간 랭킹
        $this->notificationService->shouldReceive('sendToUser')
            ->once()
            ->with(
                $user,
                Mockery::any(),
                Mockery::on(function($body) {
                    return strpos($body, '주간') !== false; // 주간 텍스트 포함
                }),
                Mockery::any(),
                Mockery::any()
            )
            ->andReturn(['success' => true]);

        $this->userNotificationService->sendRankingIncreaseNotification(
            $user, 3, 'weekly', 1
        );

        // 월간 랭킹
        $this->notificationService->shouldReceive('sendToUser')
            ->once()
            ->with(
                $user,
                Mockery::any(),
                Mockery::on(function($body) {
                    return strpos($body, '월간') !== false; // 월간 텍스트 포함
                }),
                Mockery::any(),
                Mockery::any()
            )
            ->andReturn(['success' => true]);

        $this->userNotificationService->sendRankingDecreaseNotification(
            $user, 3, 'monthly', 5
        );
    }
}
