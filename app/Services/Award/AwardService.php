<?php

declare(strict_types=1);

namespace App\Services\Award;

use App\Repositories\Award\AwardRepository;
use Illuminate\Pagination\LengthAwarePaginator;

class AwardService
{
    public function __construct(
        private readonly AwardRepository $awardRepository
    ) {}

    /**
     * 현재 주간 초대 랭킹 조회
     */
    public function getWeeklyInviteRanking(int $perPage = 10, int $page = 1): LengthAwarePaginator
    {
        return $this->awardRepository->getWeeklyInviteRanking($perPage, $page);
    }

    /**
     * 현재 월간 초대 랭킹 조회
     */
    public function getMonthlyInviteRanking(int $perPage = 10, int $page = 1): LengthAwarePaginator
    {
        return $this->awardRepository->getMonthlyInviteRanking($perPage, $page);
    }

    /**
     * 현재 월간 포인트 랭킹 조회
     */
    public function getMonthlyPointRanking(int $perPage = 10, int $page = 1): LengthAwarePaginator
    {
        return $this->awardRepository->getMonthlyPointRanking($perPage, $page);
    }

    /**
     * 현재 주간 초대 랭킹 상세 조회
     */
    public function getDetailInviteRanking(string $periodKey, int $perPage = 10, int $page = 1): LengthAwarePaginator
    {
        return $this->awardRepository->getDetailInviteRanking($periodKey, $perPage, $page);
    }

    /**
     * 현재 월간 포인트 랭킹 상세 조회
     */
    public function getDetailPointRanking(string $periodKey, int $perPage = 10, int $page = 1): LengthAwarePaginator
    {
        return $this->awardRepository->getDetailPointRanking($periodKey, $perPage, $page);
    }
}
