<?php

namespace App\Console\Commands;

use App\Services\Ranking\RankingService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class UpdateRankings extends Command
{
    /**
     * 명령어 이름
     *
     * @var string
     */
    protected $signature = 'rankings:update';

    /**
     * 명령어 설명
     *
     * @var string
     */
    protected $description = '시간별로 월간 및 전체 랭킹을 업데이트합니다.';

    /**
     * @var RankingService
     */
    protected RankingService $rankingService;

    /**
     * 생성자
     *
     * @param RankingService $rankingService
     */
    public function __construct(RankingService $rankingService)
    {
        parent::__construct();
        $this->rankingService = $rankingService;
    }

    /**
     * 명령어 실행
     *
     * @return int
     */
    public function handle(): int
    {
        $this->info('랭킹 업데이트 시작...');

        try {
            $this->info('시간별 랭킹 업데이트 중...');
            $this->rankingService->updateHourlyRankings();
            $this->info('시간별 랭킹 업데이트 완료');

            return 0;
        } catch (\Exception $e) {
            $this->error('랭킹 업데이트 중 오류 발생: ' . $e->getMessage());
            Log::error('랭킹 업데이트 명령어 실행 중 오류', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            return 1;
        }
    }
}
