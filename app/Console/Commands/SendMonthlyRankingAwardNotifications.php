<?php

namespace App\Console\Commands;

use App\Services\Ranking\InvitationRankingAwardService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class SendMonthlyRankingAwardNotifications extends Command
{
    /**
     * 명령어 이름 및 서명
     *
     * @var string
     */
    protected $signature = 'invitation:send-monthly-award-notifications';

    /**
     * 명령어 설명
     *
     * @var string
     */
    protected $description = '월간 초대 랭킹 어워드 수상자들에게 알림을 발송합니다';

    /**
     * 월간 랭킹 어워드 서비스
     *
     * @var InvitationRankingAwardService
     */
    protected $invitationRankingAwardService;

    /**
     * 새로운 명령어 인스턴스 생성
     *
     * @param  InvitationRankingAwardService  $invitationRankingAwardService
     * @return void
     */
    public function __construct(InvitationRankingAwardService $invitationRankingAwardService)
    {
        parent::__construct();
        $this->invitationRankingAwardService = $invitationRankingAwardService;
    }

    /**
     * 명령어 실행
     *
     * @return int
     */
    public function handle()
    {
        try {
            $this->info('월간 초대 랭킹 어워드 알림 발송 시작...');

            // 알림 발송
            $result = $this->invitationRankingAwardService->sendMonthlyAwardNotifications();

            if (!$result['success']) {
                $this->error('알림 발송 실패: ' . $result['message']);
                return 1; // 실패
            }

            $notifiedCount = $result['data']['notified_count'] ?? 0;
            $failedCount = $result['data']['failed_count'] ?? 0;
            $monthKey = $result['data']['month_key'] ?? '';

            $this->info("{$monthKey}월 어워드 알림 발송 완료:");
            $this->info("- 성공: {$notifiedCount}명");
            $this->info("- 실패: {$failedCount}명");

            return 0; // 성공

        } catch (\Exception $e) {
            $this->error('월간 랭킹 어워드 알림 발송 중 오류 발생: ' . $e->getMessage());
            Log::error('월간 초대 랭킹 어워드 알림 발송 실패', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return 1; // 실패
        }
    }
}
