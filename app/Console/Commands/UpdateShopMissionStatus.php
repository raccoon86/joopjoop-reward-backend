<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\Shop\ShopContractService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class UpdateShopMissionStatus extends Command
{
    /**
     * 커맨드 이름
     *
     * @var string
     */
    protected $signature = 'shop:update-mission-status';

    /**
     * 커맨드 설명
     *
     * @var string
     */
    protected $description = '가맹점 미션 상태를 업데이트합니다.';

    /**
     * 생성자
     */
    public function __construct(private readonly ShopContractService $shopContractService)
    {
        parent::__construct();
    }

    /**
     * 커맨드 실행
     */
    public function handle(): int
    {
        $this->info('가맹점 미션 상태 업데이트 시작...');

        try {
            // 서비스를 통해 종료된 계약의 상태를 업데이트합니다.
            $expiredCount = $this->shopContractService->updateExpiredContracts();
            $this->info("총 {$expiredCount}개의 만료된 계약 상태를 업데이트했습니다.");
            Log::info("총 {$expiredCount}개의 만료된 계약 상태를 업데이트했습니다.");

            // 유효한 계약이 있지만 미션 상태가 active가 아닌 가맹점들을 활성화합니다.
            $activatedCount = $this->shopContractService->activateMissionsWithValidContracts();
            $this->info("총 {$activatedCount}개의 가맹점 미션 상태를 active로 업데이트했습니다.");
            Log::info("총 {$activatedCount}개의 가맹점 미션 상태를 active로 업데이트했습니다.");

            return Command::SUCCESS;
        } catch (\Exception $e) {
            $this->error("계약 상태 업데이트 중 오류가 발생했습니다: {$e->getMessage()}");
            Log::error("계약 상태 업데이트 중 오류가 발생했습니다: {$e->getMessage()}");

            return Command::FAILURE;
        }
    }
}
