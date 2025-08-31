<?php

namespace App\Console\Commands;

use App\Services\Mission\StampMissionService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class CheckStampMission extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'stamp-mission:check';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = '스탬프 미션 완료 여부 체크 및 미완료 시 리셋';

    /**
     * @var StampMissionService
     */
    protected StampMissionService $stampMissionService;

    /**
     * Create a new command instance.
     *
     * @param StampMissionService $stampMissionService
     */
    public function __construct(StampMissionService $stampMissionService)
    {
        parent::__construct();
        $this->stampMissionService = $stampMissionService;
    }

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('스탬프 미션 일일 체크 실행 중...');

        try {
            // 미션 상태 확인 및 업데이트 (전날 미완료 미션 실패 처리 및 레벨 1로 리셋)
            $this->stampMissionService->dailyMissionCheck();

            $this->info('스탬프 미션 일일 체크 완료');
            return 0;
        } catch (\Exception $e) {
            $this->error('스탬프 미션 일일 체크 중 오류 발생: ' . $e->getMessage());
            Log::error('스탬프 미션 일일 체크 오류', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            return 1;
        }
    }
}
