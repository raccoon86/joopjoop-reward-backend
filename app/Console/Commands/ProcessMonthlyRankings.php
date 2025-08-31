<?php

namespace App\Console\Commands;

use App\Services\Award\RankingAwardService;
use App\Services\Ranking\InvitationRankingAwardService;
use App\Services\Ranking\RankingService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class ProcessMonthlyRankings extends Command
{
    protected $signature = 'rankings:process-monthly';
    protected $description = '월간 포인트 랭킹과 초대 랭킹을 처리하고 어워드를 지급합니다.';

    protected RankingService $rankingService;
    protected RankingAwardService $rankingAwardService;
    protected InvitationRankingAwardService $invitationRankingAwardService;

    public function __construct(
        RankingService $rankingService,
        RankingAwardService $rankingAwardService,
        InvitationRankingAwardService $invitationRankingAwardService
    ) {
        parent::__construct();
        $this->rankingService = $rankingService;
        $this->rankingAwardService = $rankingAwardService;
        $this->invitationRankingAwardService = $invitationRankingAwardService;
    }

    public function handle()
    {
        Log::info('월간 랭킹 처리 시작');

        try {
            // 1. 월간 포인트 랭킹 어워드 처리
            $this->info('월간 포인트 랭킹 어워드 처리 중...');
            $pointResult = $this->rankingAwardService->processMonthlyAwards();

            if ($pointResult['success']) {
                $this->info('월간 포인트 랭킹 어워드 처리 완료');
                $this->info('수상자: ' . count($pointResult['data']['awarded_users']) . '명');

                $awardedUsers = $pointResult['data']['awarded_users'];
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
            } else {
                $this->error('월간 포인트 랭킹 어워드 처리 실패: ' . $pointResult['message']);
            }

            // 2. 월간 초대 랭킹 어워드 처리
            $this->info('월간 초대 랭킹 어워드 처리 중...');
            $invitationResult = $this->invitationRankingAwardService->processMonthlyAwards();

            if ($invitationResult['success']) {
                $this->info('월간 초대 랭킹 어워드 처리 완료');
                $this->info('수상자: ' . count($invitationResult['data']['awarded_users']) . '명');

                $awardedUsers = $invitationResult['data']['awarded_users'];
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
            } else {
                $this->error('월간 초대 랭킹 어워드 처리 실패: ' . $invitationResult['message']);
            }

            Log::info('월간 랭킹 처리 완료');
            return Command::SUCCESS;
        } catch (\Exception $e) {
            Log::error('월간 랭킹 처리 중 오류 발생', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            $this->error('월간 랭킹 처리 중 오류 발생: ' . $e->getMessage());
            return Command::FAILURE;
        }
    }
}
