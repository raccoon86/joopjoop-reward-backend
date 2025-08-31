<?php

namespace App\Console\Commands;

use App\Models\Raffle;
use App\Services\Raffle\RaffleService;
use Carbon\Carbon;
use Exception;
use Illuminate\Console\Command;

class ProcessRaffleDraw extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'raffle:process-draw';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Process raffle draw and create new raffle event';

    protected RaffleService $raffleService;

    /**
     * Create a new command instance.
     */
    public function __construct(RaffleService $raffleService)
    {
        parent::__construct();
        $this->raffleService = $raffleService;
    }

    /**
     * Execute the console command.
     */
    public function handle(): void
    {
        try {
            $this->info('응모권 추첨 프로세스를 시작합니다...');

            // 1. 최근 기준으로 상태값 active인 raffle 찾기
            $activeRaffle = Raffle::whereIn('status', ['active', 'awarded'])
                ->where('is_active', 1)
                ->latest('created_at')
                ->first();

            if (!$activeRaffle) {
                $this->error('활성화된 응모 이벤트를 찾을 수 없습니다.');
                return;
            }

            $this->info("현재 활성화된 응모 이벤트: {$activeRaffle->title} (에피소드: {$activeRaffle->episode})");

            // 2. episode 저장
            $currentEpisode = $activeRaffle->episode;
            $this->info("현재 에피소드: {$currentEpisode}");

            // 3. episode에서 1 증가시켜서 nextEpisode 생성
            $nextEpisode = $currentEpisode + 1;
            $this->info("다음 에피소드: {$nextEpisode}");

            // 4. selectWinners로 당첨자 추첨
            if ($activeRaffle->status == 'active') {
                $this->raffleService->selectWinners($activeRaffle->id, 5);
                // 해당 raffle 상태값을 awarded로 변경
                $activeRaffle->status = 'awarded';
                $activeRaffle->save();
            }

            $this->info("응모 이벤트 상태를 'awarded'로 변경했습니다.");

            // 6. 새로운 raffle 생성
            $this->info('새로운 응모 이벤트를 생성합니다...');
            $newRaffle = $this->raffleService->createRaffle([
                'episode' => $nextEpisode,
                'voucher_id' => 0,
                'voucher_value' => 2000,
                'total_winners' => 5,
                'entry_limit_per_user' => 999999,
                'start_at' => Carbon::now(),
                'end_at' => Carbon::now()->addDays(7),
                'is_active' => 1,
                'status' => 'active',
            ]);

            $this->info("새로운 응모 이벤트가 생성되었습니다: {$newRaffle->title}");
            $this->info('응모권 추첨 프로세스가 완료되었습니다.');

        } catch (Exception $e) {
            $this->error('오류가 발생했습니다: ' . $e->getMessage());
            return;
        }
    }
}
