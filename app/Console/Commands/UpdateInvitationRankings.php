<?php

namespace App\Console\Commands;

use App\Services\Ranking\InvitationRankingService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class UpdateInvitationRankings extends Command
{
    /**
     * 명령어 이름 및 서명
     *
     * @var string
     */
    protected $signature = 'invitation:update-rankings';

    /**
     * 명령어 설명
     *
     * @var string
     */
    protected $description = '초대 랭킹을 업데이트하거나 초기화합니다 (주간, 월간)';

    /**
     * 초대 랭킹 서비스
     *
     * @var InvitationRankingService
     */
    protected $invitationRankingService;

    /**
     * 새로운 명령어 인스턴스 생성
     *
     * @param  InvitationRankingService  $invitationRankingService
     * @return void
     */
    public function __construct(InvitationRankingService $invitationRankingService)
    {
        parent::__construct();
        $this->invitationRankingService = $invitationRankingService;
    }

    /**
     * 명령어 실행
     *
     * @return int
     */
    public function handle()
    {
        try {
            return $this->updateRankings();
        } catch (\Exception $e) {
            $this->error('랭킹 처리 중 오류 발생: ' . $e->getMessage());
            Log::error('초대 랭킹 처리 실패', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return 1; // 실패
        }
    }

    /**
     * 랭킹 업데이트 실행
     *
     * @param string $type 업데이트 유형 (weekly, monthly, both)
     * @return int 성공 여부
     */
    protected function updateRankings(): int
    {
        $this->info('랭킹 업데이트 시작...');
        $this->invitationRankingService->updateRankings();
        $this->info('랭킹 업데이트 완료!');

        return 0; // 성공
    }
}
