<?php

namespace App\Services\Currency;

use App\Models\CurrencyLog;
use App\Repositories\Currency\CurrencyLogRepository;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use function App\Services\now;

class CurrencyLogService
{
    protected CurrencyLogRepository $currencyLogRepository;

    public function __construct(CurrencyLogRepository $currencyLogRepository)
    {
        $this->currencyLogRepository = $currencyLogRepository;
    }

    public function logCurrencyChange(int $userId, int $points, string $description): CurrencyLog
    {
        $data = [
            'user_id' => $userId,
            'points' => $points,
            'description' => $description,
            'total_points' => $this->getTotalPoints($userId), // 예시로 총 포인트를 가져오는 메서드
        ];

        return $this->currencyLogRepository->create($data);
    }

    public function getUserLogs(int $userId, int $perPage = 10, int $page = 1): Collection|LengthAwarePaginator
    {
        return $this->currencyLogRepository->getUserCurrencyLogs($userId, $perPage, $page);
    }

    /**
     * 사용자의 포인트 로그를 날짜별로 그룹화하여 페이지네이션된 결과를 반환합니다.
     *
     * @param int $userId 사용자 ID
     * @param int $perPage 페이지당 날짜 수
     * @param int $page 현재 페이지
     * @return array 페이지네이션 정보와 날짜별 그룹화된 로그
     */
    public function getUserLogsByDate(int $userId, int $perPage = 10, int $page = 1): array
    {
        return $this->currencyLogRepository->getUserCurrencyLogsByDate($userId, $perPage, $page);
    }

    private function getTotalPoints(int $userId): int
    {
        // 총 포인트를 계산하는 로직을 구현
        // 예시로 0을 반환
        return 0;
    }

    public function createCurrencyLog(
        int $userId,
        string $status,
        int $points,
        int $totalPoints,
        string $description,
        int $type = 0,
    ): CurrencyLog
    {
        return $this->currencyLogRepository->create([
            'user_id' => $userId,
            'status' => $status,
            'points' => $points,
            'total_points' => $totalPoints,
            'description' => $description,
            'type' => $type,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
