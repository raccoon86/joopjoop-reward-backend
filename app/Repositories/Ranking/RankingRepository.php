<?php

namespace App\Repositories\Ranking;

use App\Models\CurrencyLog;
use App\Models\Ranking;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use function App\Repositories\now;

class RankingRepository
{
    public function getTopRankings(int $perPage = 10, int $page = 1): \Illuminate\Pagination\LengthAwarePaginator
    {
        return CurrencyLog::where('status', 'earn')
            ->select('user_id', \DB::raw('SUM(points) as total_points'))
            ->groupBy('user_id')
            ->orderBy('total_points', 'desc')
            ->paginate($perPage, ['*'], 'page', $page);
    }

    /**
     * 사용자의 미션 포인트 합계 조회
     *
     * @param int $userId 사용자 ID
     * @param string $periodKey 기간 키 (YYYY-MM)
     * @return int 미션 포인트 합계
     */
    public function getMissionPoints(int $userId, string $periodKey): int
    {
        // 기간의 시작과 끝 날짜 계산
        $periodStart = Carbon::createFromFormat('Y-m', $periodKey)->startOfMonth();
        $periodEnd = Carbon::createFromFormat('Y-m', $periodKey)->endOfMonth();

        return CurrencyLog::where('user_id', $userId)
            ->where('status', 'earn')
            ->where('description', 'like', '%미션%')
            ->whereBetween('created_at', [$periodStart, $periodEnd])
            ->sum('points');
    }

    /**
     * 사용자의 퀴즈 포인트 합계 조회
     *
     * @param int $userId 사용자 ID
     * @param string $periodKey 기간 키 (YYYY-MM)
     * @return int 퀴즈 포인트 합계
     */
    public function getQuizPoints(int $userId, string $periodKey): int
    {
        // 기간의 시작과 끝 날짜 계산
        $periodStart = Carbon::createFromFormat('Y-m', $periodKey)->startOfMonth();
        $periodEnd = Carbon::createFromFormat('Y-m', $periodKey)->endOfMonth();

        return CurrencyLog::where('user_id', $userId)
            ->where('status', 'earn')
            ->where('description', 'like', '%퀴즈%')
            ->whereBetween('created_at', [$periodStart, $periodEnd])
            ->sum('points');
    }

    /**
     * 사용자의 초대 포인트 합계 조회
     *
     * @param int $userId 사용자 ID
     * @param string $periodKey 기간 키 (YYYY-MM)
     * @return int 초대 포인트 합계
     */
    public function getInvitationPoints(int $userId, string $periodKey): int
    {
        // 기간의 시작과 끝 날짜 계산
        $periodStart = Carbon::createFromFormat('Y-m', $periodKey)->startOfMonth();
        $periodEnd = Carbon::createFromFormat('Y-m', $periodKey)->endOfMonth();

        return CurrencyLog::where('user_id', $userId)
            ->where('status', 'earn')
            ->where('description', 'like', '%초대%')
            ->whereBetween('created_at', [$periodStart, $periodEnd])
            ->sum('points');
    }

    /**
     * 사용자의 누적 미션 포인트 합계 조회
     *
     * @param int $userId 사용자 ID
     * @return int 누적 미션 포인트 합계
     */
    public function getTotalMissionPoints(int $userId): int
    {
        return CurrencyLog::where('user_id', $userId)
            ->where('status', 'earn')
            ->where('description', 'like', '%미션%')
            ->sum('points');
    }

    /**
     * 사용자의 누적 퀴즈 포인트 합계 조회
     *
     * @param int $userId 사용자 ID
     * @return int 누적 퀴즈 포인트 합계
     */
    public function getTotalQuizPoints(int $userId): int
    {
        return CurrencyLog::where('user_id', $userId)
            ->where('status', 'earn')
            ->where('description', 'like', '%퀴즈%')
            ->sum('points');
    }

    /**
     * 사용자의 누적 초대 포인트 합계 조회
     *
     * @param int $userId 사용자 ID
     * @return int 누적 초대 포인트 합계
     */
    public function getTotalInvitationPoints(int $userId): int
    {
        return CurrencyLog::where('user_id', $userId)
            ->where('status', 'earn')
            ->where('description', 'like', '%초대%')
            ->sum('points');
    }

    /**
     * 사용자의 월간 랭킹 저장
     *
     * @param int $userId 사용자 ID
     * @param string $periodKey 기간 키 (YYYY-MM)
     * @param int $missionPoints 미션 포인트
     * @param int $quizPoints 퀴즈 포인트
     * @param int $invitationPoints 초대 포인트
     * @param int $totalPoints 총 포인트
     * @param int $currentRank 현재 랭킹
     * @param int $previousRank 이전 랭킹
     * @return Ranking 생성된 랭킹
     */
    public function saveMonthlyRanking(
        int $userId,
        string $periodKey,
        int $missionPoints,
        int $quizPoints,
        int $invitationPoints,
        int $totalPoints,
        int $currentRank,
        int $previousRank = 0
    ): Ranking {
        $rankChange = $previousRank === 0 ? 0 : $previousRank - $currentRank;

        return Ranking::updateOrCreate(
            [
                'user_id' => $userId,
                'period_type' => 'monthly',
                'period_key' => $periodKey,
            ],
            [
                'mission_points' => $missionPoints,
                'quiz_points' => $quizPoints,
                'invitation_points' => $invitationPoints,
                'total_points' => $totalPoints,
                'current_rank' => $currentRank,
                'previous_rank' => $previousRank,
                'rank_change' => $rankChange,
            ]
        );
    }

    /**
     * 사용자의 누적 랭킹 저장
     *
     * @param int $userId 사용자 ID
     * @param string $periodKey 기간 키 (YYYY-MM)
     * @param int $missionPoints 미션 포인트
     * @param int $quizPoints 퀴즈 포인트
     * @param int $invitationPoints 초대 포인트
     * @param int $totalPoints 총 포인트
     * @param int $currentRank 현재 랭킹
     * @param int $previousRank 이전 랭킹
     * @return Ranking 생성된 랭킹
     */
    public function saveTotalRanking(
        int $userId,
        string $periodKey,
        int $missionPoints,
        int $quizPoints,
        int $invitationPoints,
        int $totalPoints,
        int $currentRank,
        int $previousRank = 0
    ): Ranking {
        $rankChange = $previousRank === 0 ? 0 : $previousRank - $currentRank;

        return Ranking::updateOrCreate(
            [
                'user_id' => $userId,
                'period_type' => 'total',
                'period_key' => $periodKey,
            ],
            [
                'mission_points' => $missionPoints,
                'quiz_points' => $quizPoints,
                'invitation_points' => $invitationPoints,
                'total_points' => $totalPoints,
                'current_rank' => $currentRank,
                'previous_rank' => $previousRank,
                'rank_change' => $rankChange,
            ]
        );
    }

    /**
     * 월간 랭킹 목록 조회
     *
     * @param string $periodKey 기간 키 (YYYY-MM)
     * @param int $perPage 페이지당 항목 수
     * @param int $page 페이지 번호
     * @return LengthAwarePaginator 페이지네이션된 랭킹 목록
     */
    public function getMonthlyRankings(string $periodKey, int $perPage = 10, int $page = 1): LengthAwarePaginator
    {
        return Ranking::monthly()
            ->forPeriod($periodKey)
            ->orderByRank()
            ->with('user')
            ->paginate($perPage, ['*'], 'page', $page);
    }

    /**
     * 누적 랭킹 목록 조회
     *
     * @param string $periodKey 기간 키 (YYYY-MM)
     * @param int $perPage 페이지당 항목 수
     * @param int $page 페이지 번호
     * @return LengthAwarePaginator 페이지네이션된 랭킹 목록
     */
    public function getTotalRankings(string $periodKey, int $perPage = 10, int $page = 1): LengthAwarePaginator
    {
        return Ranking::total()
            ->forPeriod($periodKey)
            ->orderByRank()
            ->with('user')
            ->paginate($perPage, ['*'], 'page', $page);
    }

    /**
     * 사용자의 월간 랭킹 조회
     *
     * @param int $userId 사용자 ID
     * @param string $periodKey 기간 키 (YYYY-MM)
     * @return Ranking|null 랭킹
     */
    public function getUserMonthlyRanking(int $userId, string $periodKey): ?Ranking
    {
        return Ranking::monthly()
            ->forPeriod($periodKey)
            ->where('user_id', $userId)
            ->first();
    }

    /**
     * 사용자의 누적 랭킹 조회
     *
     * @param int $userId 사용자 ID
     * @param string $periodKey 기간 키 (YYYY-MM)
     * @return Ranking|null 랭킹
     */
    public function getUserTotalRanking(int $userId, string $periodKey): ?Ranking
    {
        return Ranking::total()
            ->forPeriod($periodKey)
            ->where('user_id', $userId)
            ->first();
    }

    /**
     * 이전 월의 키 조회
     *
     * @param string $periodKey 기간 키 (YYYY-MM)
     * @return string 이전 월 키
     */
    public function getPreviousPeriodKey(string $periodKey): string
    {
        return Carbon::createFromFormat('Y-m', $periodKey)->subMonth()->format('Y-m');
    }

    /**
     * 현재 월의 키 조회
     *
     * @return string 현재 월 키 (YYYY-MM)
     */
    public function getCurrentPeriodKey(): string
    {
        return Carbon::now()->format('Y-m');
    }

    /**
     * 랭킹이 특정 단계 이상 하락한 사용자 목록 조회
     *
     * @param string $periodKey 기간 키 (YYYY-MM)
     * @param string $periodType 기간 타입 (monthly, total)
     * @param int $threshold 하락 임계값
     * @return Collection 사용자 컬렉션
     */
    public function getUsersWithRankDroppedBy(string $periodKey, string $periodType, int $threshold): Collection
    {
        return Ranking::where('period_type', $periodType)
            ->where('period_key', $periodKey)
            ->where('rank_change', '<=', -$threshold)
            ->whereNull('notified_at')
            ->with('user')
            ->get();
    }

    /**
     * 랭킹 알림 전송 시간 업데이트
     *
     * @param Ranking $ranking 랭킹 모델
     * @return bool 업데이트 성공 여부
     */
    public function markAsNotified(Ranking $ranking): bool
    {
        $ranking->notified_at = now();
        return $ranking->save();
    }

    /**
     * 사용자의 주간 미션 포인트 합계 조회
     *
     * @param int $userId 사용자 ID
     * @param string $weekKey 주 키 (YYYY-WW)
     * @return int 미션 포인트 합계
     */
    public function getWeeklyMissionPoints(int $userId, string $weekKey): int
    {
        // 주의 시작과 끝 날짜 계산
        $weekStart = Carbon::createFromFormat('Y-W', $weekKey)->startOfWeek();
        $weekEnd = Carbon::createFromFormat('Y-W', $weekKey)->endOfWeek();

        return CurrencyLog::where('user_id', $userId)
            ->where('status', 'earn')
            ->where('description', 'like', '%미션%')
            ->whereBetween('created_at', [$weekStart, $weekEnd])
            ->sum('points');
    }

    /**
     * 사용자의 주간 퀴즈 포인트 합계 조회
     *
     * @param int $userId 사용자 ID
     * @param string $weekKey 주 키 (YYYY-WW)
     * @return int 퀴즈 포인트 합계
     */
    public function getWeeklyQuizPoints(int $userId, string $weekKey): int
    {
        // 주의 시작과 끝 날짜 계산
        $weekStart = Carbon::createFromFormat('Y-W', $weekKey)->startOfWeek();
        $weekEnd = Carbon::createFromFormat('Y-W', $weekKey)->endOfWeek();

        return CurrencyLog::where('user_id', $userId)
            ->where('status', 'earn')
            ->where('description', 'like', '%퀴즈%')
            ->whereBetween('created_at', [$weekStart, $weekEnd])
            ->sum('points');
    }

    /**
     * 사용자의 주간 초대 포인트 합계 조회
     *
     * @param int $userId 사용자 ID
     * @param string $weekKey 주 키 (YYYY-WW)
     * @return int 초대 포인트 합계
     */
    public function getWeeklyInvitationPoints(int $userId, string $weekKey): int
    {
        // 주의 시작과 끝 날짜 계산
        $weekStart = Carbon::createFromFormat('Y-W', $weekKey)->startOfWeek();
        $weekEnd = Carbon::createFromFormat('Y-W', $weekKey)->endOfWeek();

        return CurrencyLog::where('user_id', $userId)
            ->where('status', 'earn')
            ->where('description', 'like', '%초대%')
            ->whereBetween('created_at', [$weekStart, $weekEnd])
            ->sum('points');
    }

    /**
     * 사용자의 주간 랭킹 저장
     *
     * @param int $userId 사용자 ID
     * @param string $weekKey 주 키 (YYYY-WW)
     * @param int $missionPoints 미션 포인트
     * @param int $quizPoints 퀴즈 포인트
     * @param int $invitationPoints 초대 포인트
     * @param int $totalPoints 총 포인트
     * @param int $currentRank 현재 랭킹
     * @param int $previousRank 이전 랭킹
     * @return Ranking 생성된 랭킹
     */
    public function saveWeeklyRanking(
        int $userId,
        string $weekKey,
        int $missionPoints,
        int $quizPoints,
        int $invitationPoints,
        int $totalPoints,
        int $currentRank,
        int $previousRank = 0
    ): Ranking {
        $rankChange = $previousRank === 0 ? 0 : $previousRank - $currentRank;

        return Ranking::updateOrCreate(
            [
                'user_id' => $userId,
                'period_type' => 'weekly',
                'period_key' => $weekKey,
            ],
            [
                'mission_points' => $missionPoints,
                'quiz_points' => $quizPoints,
                'invitation_points' => $invitationPoints,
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
     * @param int $perPage 페이지당 항목 수
     * @param int $page 페이지 번호
     * @return LengthAwarePaginator 페이지네이션된 랭킹 목록
     */
    public function getWeeklyRankings(string $weekKey, int $perPage = 10, int $page = 1): LengthAwarePaginator
    {
        return Ranking::weekly()
            ->forPeriod($weekKey)
            ->orderByRank()
            ->with('user')
            ->paginate($perPage, ['*'], 'page', $page);
    }

    /**
     * 사용자의 주간 랭킹 조회
     *
     * @param int $userId 사용자 ID
     * @param string $weekKey 주 키 (YYYY-WW)
     * @return Ranking|null 랭킹
     */
    public function getUserWeeklyRanking(int $userId, string $weekKey): ?Ranking
    {
        return Ranking::weekly()
            ->forPeriod($weekKey)
            ->where('user_id', $userId)
            ->first();
    }

    /**
     * 페이지네이션 없이 모든 월간 랭킹 조회
     *
     * @param string $periodKey 기간 키 (YYYY-MM)
     * @return Collection 랭킹 컬렉션
     */
    public function getMonthlyRankingsWithoutPagination(string $periodKey): Collection
    {
        return Ranking::monthly()
            ->forPeriod($periodKey)
            ->orderByRank()
            ->get();
    }

    /**
     * 페이지네이션 없이 모든 누적 랭킹 조회
     *
     * @param string $periodKey 기간 키 (YYYY-MM)
     * @return Collection 랭킹 컬렉션
     */
    public function getTotalRankingsWithoutPagination(string $periodKey): Collection
    {
        return Ranking::total()
            ->forPeriod($periodKey)
            ->orderByRank()
            ->get();
    }

    /**
     * 랭킹 변화 업데이트
     *
     * @param int $rankingId 랭킹 ID
     * @param int $rankChange 랭킹 변화량
     * @return bool 업데이트 성공 여부
     */
    public function updateRankChange(int $rankingId, int $rankChange): bool
    {
        return Ranking::where('id', $rankingId)
            ->update(['rank_change' => $rankChange]);
    }

    /**
     * 페이지네이션 없이 랭킹 조회
     *
     * @param string $periodKey 기간 키 (YYYY-MM)
     * @param string $rankingType 랭킹 유형 ('monthly' 또는 'total')
     * @return Collection 랭킹 컬렉션
     */
    public function getRankingsWithoutPagination(string $periodKey, string $rankingType): Collection
    {
        return Ranking::where('period_type', $rankingType)
            ->forPeriod($periodKey)
            ->orderByRank()
            ->with('user')
            ->get();
    }
}
