<?php

namespace App\Repositories\Invitation;

use App\Models\InvitationRanking;
use Carbon\Carbon;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class InvitationRankingRepository
{
    /**
     * 사용자의 주간 랭킹 저장
     *
     * @param int $userId 사용자 ID
     * @param string $weekKey 주 키 (YYYY-WW)
     * @param int $totalPoints 총 포인트
     * @param int $currentRank 현재 랭킹
     * @param int $previousRank 이전 랭킹
     * @return InvitationRanking 생성된 랭킹
     */
    public function saveWeeklyRanking(
        int $userId,
        string $weekKey,
        int $totalPoints,
        int $currentRank,
        int $previousRank = 0
    ): InvitationRanking {
        $rankChange = $previousRank === 0 ? 0 : $previousRank - $currentRank;

        return InvitationRanking::updateOrCreate(
            [
                'user_id' => $userId,
                'period_type' => 'weekly',
                'period_key' => $weekKey,
            ],
            [
                'total_points' => $totalPoints,
                'current_rank' => $currentRank,
                'previous_rank' => $previousRank,
                'rank_change' => $rankChange,
            ]
        );
    }

    /**
     * 사용자의 월간 랭킹 저장
     *
     * @param int $userId 사용자 ID
     * @param string $monthKey 월 키 (YYYY-MM)
     * @param int $totalPoints 총 포인트
     * @param int $currentRank 현재 랭킹
     * @param int $previousRank 이전 랭킹
     * @return InvitationRanking 생성된 랭킹
     */
    public function saveMonthlyRanking(
        int $userId,
        string $monthKey,
        int $totalPoints,
        int $currentRank,
        int $previousRank = 0
    ): InvitationRanking {
        $rankChange = $previousRank === 0 ? 0 : $previousRank - $currentRank;

        return InvitationRanking::updateOrCreate(
            [
                'user_id' => $userId,
                'period_type' => 'monthly',
                'period_key' => $monthKey,
            ],
            [
                'total_points' => $totalPoints,
                'current_rank' => $currentRank,
                'previous_rank' => $previousRank,
                'rank_change' => $rankChange,
            ]
        );
    }

    /**
     * 주간 랭킹 목록 조회
     *
     * @param string $weekKey 주 키 (YYYY-WW)
     * @param int $limit 조회 개수
     * @return Collection 랭킹 목록
     */
    public function getWeeklyRankings(string $weekKey, int $perPage = 10, int $page = 1): LengthAwarePaginator
    {
        return InvitationRanking::weekly()
            ->forPeriod($weekKey)
            ->orderByRank()
            ->with('user')
            ->paginate($perPage, ['*'], 'page', $page);
    }

    /**
     * 월간 랭킹 목록 조회
     *
     * @param string $monthKey 월 키 (YYYY-MM)
     * @param int $limit 조회 개수
     * @return Collection 랭킹 목록
     */
    public function getMonthlyRankings(string $monthKey, int $perPage = 10, int $page = 1): LengthAwarePaginator
    {
        return InvitationRanking::monthly()
            ->forPeriod($monthKey)
            ->orderByRank()
            ->with('user')
            ->paginate($perPage, ['*'], 'page', $page);
    }

    /**
     * 사용자의 주간 랭킹 조회
     *
     * @param int $userId 사용자 ID
     * @param string $weekKey 주 키 (YYYY-WW)
     * @return InvitationRanking|null 랭킹
     */
    public function getUserWeeklyRanking(int $userId, string $weekKey): ?InvitationRanking
    {
        return InvitationRanking::weekly()
            ->forPeriod($weekKey)
            ->where('user_id', $userId)
            ->first();
    }

    /**
     * 사용자의 월간 랭킹 조회
     *
     * @param int $userId 사용자 ID
     * @param string $monthKey 월 키 (YYYY-MM)
     * @return InvitationRanking|null 랭킹
     */
    public function getUserMonthlyRanking(int $userId, string $monthKey): ?InvitationRanking
    {
        return InvitationRanking::monthly()
            ->forPeriod($monthKey)
            ->where('user_id', $userId)
            ->first();
    }

    /**
     * 현재 주 키 가져오기 (YYYY-WW)
     * 월요일부터 일요일까지를 한 주로 계산합니다.
     *
     * @return string 주 키
     */
    public function getCurrentWeekKey(): string
    {
        // 월요일부터 시작하는 주로 설정
        $now = Carbon::now();

        // 현재 날짜가 월요일이 아니면 이전 월요일로 이동
        if ($now->dayOfWeek !== Carbon::MONDAY) {
            $now = $now->previous(Carbon::MONDAY);
        }

        $year = $now->year;
        $week = $now->weekOfYear;

        return sprintf('%04d-%02d', $year, $week);
    }

    /**
     * 현재 월 키 가져오기 (YYYY-MM)
     *
     * @return string 월 키
     */
    public function getCurrentMonthKey(): string
    {
        $now = Carbon::now();
        return $now->format('Y-m');
    }

    /**
     * 이전 월 키 가져오기 (YYYY-MM)
     *
     * @param string $currentMonthKey 현재 월 키
     * @return string 이전 월 키
     */
    public function getPreviousMonthKey(string $currentMonthKey): string
    {
        // 현재 월 키 파싱 (YYYY-MM)
        list($year, $month) = explode('-', $currentMonthKey);

        // 이전 월 계산
        $date = Carbon::createFromDate((int)$year, (int)$month, 1)->subMonth();

        return $date->format('Y-m');
    }

    public function getPreviousWeekNumber(string $currentWeekKey): int
    {
        // 현재 주 키 파싱 (YYYY-WW)
        list($year, $week) = explode('-', $currentWeekKey);

        // 이전 주차 계산
        $previousWeek = (int)$week - 1;

        // 연도가 바뀌는 경우 처리
        if ($previousWeek < 1) {
            $year--;
            $previousWeek = Carbon::create($year, 12, 31)->weekOfYear;
        }

        return $previousWeek;
    }

    /**
     * 이전 주 키 가져오기 (YYYY-WW)
     *
     * @param string $currentWeekKey 현재 주 키
     * @return string 이전 주 키
     */
    public function getPreviousWeekKey(string $currentWeekKey): string
    {
        // 현재 주 키 파싱 (YYYY-WW)
        list($year, $week) = explode('-', $currentWeekKey);

        // 이전 주차 계산
        $previousWeek = (int)$week - 1;
        $previousYear = (int)$year;

        // 연도가 바뀌는 경우 처리
        if ($previousWeek < 1) {
            $previousYear--;
            $previousWeek = Carbon::create($previousYear, 12, 31)->weekOfYear;
        }

        return sprintf('%04d-%02d', $previousYear, $previousWeek);
    }
}
