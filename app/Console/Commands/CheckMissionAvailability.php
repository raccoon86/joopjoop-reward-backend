<?php

namespace App\Console\Commands;

use App\Services\Mission\MissionTimerService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class CheckMissionAvailability extends Command
{
    /**
     * 명령어 이름
     *
     * @var string
     */
    protected $signature = 'mission:check-availability {--force : 모든 사용자에게 강제로 알림 전송}';

    /**
     * 명령어 설명
     *
     * @var string
     */
    protected $description = '미션 수행 가능 시간을 체크하고 알림을 보냅니다.';

    /**
     * @var MissionTimerService
     */
    protected MissionTimerService $missionTimerService;

    /**
     * 커맨드 생성자
     *
     * @param MissionTimerService $missionTimerService
     */
    public function __construct(MissionTimerService $missionTimerService)
    {
        parent::__construct();
        $this->missionTimerService = $missionTimerService;
    }

    /**
     * 명령어 실행
     *
     * @return int
     */
    public function handle()
    {
        $this->info('미션 수행 가능 체크 시작...');

        try {

            $result = $this->missionTimerService->checkAndNotify();

            if ($result['success'] ?? false) {
                $usersCount = $result['users_count'] ?? 0;
                $this->info("미션 수행 가능 체크 완료: {$usersCount}명의 사용자에게 알림을 전송했습니다.");
            } else {
                $error = $result['error'] ?? '알 수 없는 오류';
                $this->error("미션 수행 가능 체크 실패: {$error}");
            }

            Log::info('미션 수행 가능 체크 명령어 완료', [
                'success' => $result['success'] ?? false,
                'users_count' => $result['users_count'] ?? 0
            ]);

            return Command::SUCCESS;
        } catch (\Throwable $e) {
            $this->error("명령어 실행 중 오류 발생: {$e->getMessage()}");

            Log::error('미션 수행 가능 체크 명령어 실패', [
                'error' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine()
            ]);

            return Command::FAILURE;
        }
    }
}
