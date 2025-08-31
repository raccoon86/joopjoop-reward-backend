<?php

namespace App\Console\Commands;

use App\Services\Ranking\InvitationRankingAwardService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class ProcessWeeklyRankingAwards extends Command
{
    /**
     * 명령어 이름 및 서명
     *
     * @var string
     */
    protected $signature = 'invitation:process-weekly-awards';

    /**
     * 명령어 설명
     *
     * @var string
     */
    protected $description = '주간 초대 랭킹 어워드를 처리하고 상위 5위까지 포인트를 지급합니다';

    /**
     * 주간 랭킹 어워드 서비스
     *
     * @var InvitationRankingAwardService
     */
    protected $invitationRankingAwardService;

    /**
     * 새로운 명령어 인스턴스 생성
     *
     * @param InvitationRankingAwardService $invitationRankingAwardService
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
            $this->info('주간 초대 랭킹 어워드 처리 시작...');

            // 어워드 처리 및 포인트 지급
            $result = $this->invitationRankingAwardService->processWeeklyAwards();

            if (!$result['success']) {
                $this->error('주간 초대 랭킹 어워드 처리 실패: ' . $result['message']);
                return 1; // 실패
            }

            $this->info('주간 초대 랭킹 어워드 처리 완료!');

            $awardedUsers = $result['data']['awarded_users'] ?? [];
            $weekNumber = $result['data']['week_number'] ?? 0;
            $periodKey = $result['data']['period_key'] ?? '';

            $this->info('제 ' . $weekNumber . '주차 어워드 처리 결과:');

            if (empty($awardedUsers)) {
                $this->warn('어워드 수상자가 없습니다.');
            } else {
                $this->table(
                    ['순위', '사용자 ID', '닉네임', '지급 포인트'],
                    array_map(function ($user) {
                        return [
                            $user['rank'],
                            $user['user_id'],
                            $user['nickname'],
                            $user['points']
                        ];
                    }, $awardedUsers)
                );

                $this->info('총 ' . count($awardedUsers) . '명의 사용자에게 포인트가 지급되었습니다.');
            }

            // 알림 발송 옵션이 있는 경우
            $this->info('사용자에게 알림 발송 시작...');

            $notifyResult = $this->invitationRankingAwardService->sendWeeklyAwardNotifications($periodKey);

            if (!$notifyResult['success']) {
                $this->error('알림 발송 실패: ' . $notifyResult['message']);
                return 1; // 실패
            }

            $notifiedCount = $notifyResult['data']['notified_count'] ?? 0;
            $failedCount = $notifyResult['data']['failed_count'] ?? 0;

            $this->info('알림 발송 완료: ' . $notifiedCount . '명 성공, ' . $failedCount . '명 실패');


            return 0; // 성공

        } catch (\Exception $e) {
            $this->error('주간 랭킹 어워드 처리 중 오류 발생: ' . $e->getMessage());
            Log::error('주간 초대 랭킹 어워드 처리 실패', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return 1; // 실패
        }
    }
}
