<?php

namespace App\Console\Commands;

use App\Services\Discord\DiscordService;
use Carbon\Carbon;
use Illuminate\Console\Command;

class SendDailyMissionReportCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'mission:send-daily-report';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = '디스코드로 일일 미션 리포트를 전송합니다.';

    /**
     * Execute the console command.
     *
     * @param DiscordService $discordService
     * @return int
     */
    public function handle(DiscordService $discordService)
    {
        $this->info('일일 미션 리포트 전송 시작...');

        try {
            $targetDate = Carbon::now()->subDays(1);
            $discordService->sendDailyMissionReport($targetDate);
            $this->info('일일 미션 리포트가 성공적으로 전송되었습니다.');
            return 0;
        } catch (\Exception $e) {
            $this->error('일일 미션 리포트 전송 중 오류가 발생했습니다: ' . $e->getMessage());
            return 1;
        }
    }
}
