<?php

declare(strict_types=1);

namespace App\Repositories\Mission;

use App\Models\DailyMissionRecord;
use App\Models\Mission;
use App\Models\ShopContract;
use App\Models\UserMissionLog;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use function App\Repositories\now;

class MissionStatisticRepository
{
    public function existsDailyRecord(int $shopId, string $date): bool
    {
        return DailyMissionRecord::where('shop_id', $shopId)
            ->where('date', $date)
            ->exists();
    }

    /**
     * 특정 가맹점의 특정 날짜 미션 통계를 조회합니다.
     *
     * @param int $shopId 가맹점 ID
     * @param string|null $date 날짜 (Y-m-d 형식, null인 경우 오늘 날짜)
     * @return array 일별 미션 통계 데이터
     */
    public function getDailyStatistic(int $shopId, ?string $date = null): array
    {
        $date = $date ?? now()->format('Y-m-d');

        // 일별 미션 기록 조회
        $dailyRecord = DailyMissionRecord::where('shop_id', $shopId)
            ->where('date', $date)
            ->first();

        // 계약 정보 조회
        $contract = ShopContract::where('shop_id', $shopId)
            ->where('status', '!=', 'end')
            ->first();

        // 해당 날짜의 미션 데이터 조회
        $missions = Mission::where('shop_id', $shopId)
            ->whereDate('created_at', $date)
            ->get();


        // 미션 로그 조회
        $missionLogs = UserMissionLog::whereIn('mission_id', $missions->pluck('id'))
            ->get();

        // 참여 유저 수
        $participantVisitCount = $missions->pluck(value: 'user_id')->whereIn('mission_type_id', [1, 2, 3])->unique()->count();
        $participantPlaceCount = $missions->pluck(value: 'user_id')->where('mission_type_id', 4)->unique()->count();

        // 오답 수
        $wrongAnswerVisitCount = $missionLogs->where('status', 'fail')->whereIn('mission_type_id', [1, 2, 3])->count();
        $wrongAnswerPlaceCount = $missionLogs->where('status', 'fail')->where('mission_type_id', 4)->count();

        // 총 미션 시도 수
        $totalAttempts = $missionLogs->count();

        // 방문 미션 수
        $visitMissionCount = $missions->whereIn('mission_type_id', [1, 2, 3])->count();
        $completedVisitMissionCount = $dailyRecord->visit_mission_count ?? 0;

        // 장소 미션 수
        $placeMissionCount = $missions->where('mission_type_id', 4)->count();
        $completedPlaceMissionCount = $dailyRecord->place_mission_count ?? 0;

        // 계약된 미션 수
        $contractedVisitMissionCount = $contract ? $contract->visit_mission : 0;
        $contractedPlaceMissionCount = $contract ? $contract->place_mission : 0;

        // 정답률 계산 (시도가 있는 경우에만)
        $correctVisitRate = $totalAttempts > 0
            ? round( $completedVisitMissionCount / $totalAttempts * 100, 2)
            : 0;

        $correctPlaceRate = $totalAttempts > 0
            ? round( $completedPlaceMissionCount / $totalAttempts * 100, 2)
            : 0;

        // 수행률 계산 (미션이 있는 경우에만)
        $visitCompletionRate = $visitMissionCount > 0
            ? round($completedVisitMissionCount / $visitMissionCount * 100, 2)
            : 0;

        $placeCompletionRate = $placeMissionCount > 0
            ? round($completedPlaceMissionCount / $placeMissionCount * 100, 2)
            : 0;

        $dailyVisitStartDate = $dailyRecord->visit_start_date ?? date('Y-m-d H:i:s');
        $dailyVisitEndDate = $dailyRecord->visit_end_date ?? date('Y-m-d H:i:s');
        $dailyPlaceStartDate = $dailyRecord->place_start_date ?? date('Y-m-d H:i:s');
        $dailyPlaceEndDate = $dailyRecord->place_end_date ?? date('Y-m-d H:i:s');

        return [
            'date' => $date,
            'contracted_visit_mission_count' => $contractedVisitMissionCount,
            'contracted_place_mission_count' => $contractedPlaceMissionCount,
            'visit_mission_count' => $visitMissionCount,
            'completed_visit_mission_count' => $completedVisitMissionCount,
            'place_mission_count' => $placeMissionCount,
            'completed_place_mission_count' => $completedPlaceMissionCount,
            'participant_visit_count' => $participantVisitCount,
            'participant_place_count' => $participantPlaceCount,
            'wrong_answer_visit_count' => $wrongAnswerVisitCount,
            'wrong_answer_place_count' => $wrongAnswerPlaceCount,
            'correct_visit_rate' => $correctVisitRate,
            'correct_place_rate' => $correctPlaceRate,
            'visit_completion_rate' => $visitCompletionRate,
            'place_completion_rate' => $placeCompletionRate,
            'daily_visit_start_date' => $dailyVisitStartDate,
            'daily_visit_end_date' => $dailyVisitEndDate,
            'daily_place_start_date' => $dailyPlaceStartDate,
            'daily_place_end_date' => $dailyPlaceEndDate,
        ];
    }

    /**
     * 특정 가맹점의 일별 미션 통계 목록을 조회합니다.
     *
     * @param int $shopId 가맹점 ID
     * @param string|null $startDate 시작 날짜 (Y-m-d 형식, null인 경우 30일 전)
     * @param string|null $endDate 종료 날짜 (Y-m-d 형식, null인 경우 오늘 날짜)
     * @return array 일별 미션 통계 데이터 목록
     */
    public function getDailyStatisticList(int $shopId, ?string $startDate = null, ?string $endDate = null): array
    {
        $endDate = $endDate ?? now()->format('Y-m-d');
        $startDate = $startDate ?? now()->subDays(30)->format('Y-m-d');

        $dateRange = [];
        $currentDate = Carbon::parse($startDate);
        $lastDate = Carbon::parse($endDate);

        while ($currentDate->lte($lastDate)) {
            $dateRange[] = $currentDate->format('Y-m-d');
            $currentDate->addDay();
        }

        $result = [];
        foreach ($dateRange as $date) {
            if ($this->existsDailyRecord($shopId, $date)) {
                $result[] = $this->getDailyStatistic($shopId, $date);
            }
        }

        return $result;
    }

    /**
     * 특정 가맹점의 전체 미션 통계를 조회합니다.
     *
     * @param int $shopId 가맹점 ID
     * @return array 전체 미션 통계 데이터
     */
    public function getTotalStatistic(int $shopId): array
    {
        // 계약 정보 조회
        $contracts = ShopContract::where('shop_id', $shopId)->get();

        // 모든 미션 데이터 조회
        $missions = Mission::where('shop_id', $shopId)->get();

        // 완료된 미션
        $completedMissions = $missions->where('is_completed', true);

        // 미션 로그 조회
        $missionLogs = UserMissionLog::whereIn('mission_id', $missions->pluck('id'))
            ->get();

        // 참여 유저 수
        $participantVisitCount = $missions->pluck('user_id')->whereIn('mission_type_id', [1, 2, 3])->unique()->count();
        $participantPlaceCount = $missions->pluck('user_id')->where('mission_type_id', 4)->unique()->count();

        // 오답 수
        $wrongAnswerVisitCount = $missionLogs->where('status', 'fail')->whereIn('mission_type_id', [1, 2, 3])->count();
        $wrongAnswerPlaceCount = $missionLogs->where('status', 'fail')->where('mission_type_id', 4)->count();

        // 총 미션 시도 수
        $totalAttempts = $missionLogs->count();

        // 방문 미션 수
        $visitMissionCount = $missions->whereIn('mission_type_id', [1, 2, 3])->count();
        $completedVisitMissionCount = $completedMissions->whereIn('mission_type_id', [1, 2, 3])->count();

        // 장소 미션 수
        $placeMissionCount = $missions->where('mission_type_id', 4)->count();
        $completedPlaceMissionCount = $completedMissions->where('mission_type_id', 4)->count();

        // 계약된 미션 수
        $contractedVisitMissionCount = $contracts->sum('visit_mission');
        $contractedPlaceMissionCount = $contracts->sum('place_mission');

        // 정답률 계산 (시도가 있는 경우에만)
        $correctVisitRate = $totalAttempts > 0
            ? round(($totalAttempts - $wrongAnswerVisitCount) / $totalAttempts * 100, 2)
            : 0;

        $correctPlaceRate = $totalAttempts > 0
            ? round(($totalAttempts - $wrongAnswerPlaceCount) / $totalAttempts * 100, 2)
            : 0;

        // 수행률 계산 (미션이 있는 경우에만)
        $visitCompletionRate = $visitMissionCount > 0
            ? round($completedVisitMissionCount / $visitMissionCount * 100, 2)
            : 0;

        $placeCompletionRate = $placeMissionCount > 0
            ? round($completedPlaceMissionCount / $placeMissionCount * 100, 2)
            : 0;

        return [
            'contracted_visit_mission_count' => $contractedVisitMissionCount,
            'contracted_place_mission_count' => $contractedPlaceMissionCount,
            'visit_mission_count' => $visitMissionCount,
            'completed_visit_mission_count' => $completedVisitMissionCount,
            'place_mission_count' => $placeMissionCount,
            'completed_place_mission_count' => $completedPlaceMissionCount,
            'participant_visit_count' => $participantVisitCount,
            'participant_place_count' => $participantPlaceCount,
            'wrong_answer_visit_count' => $wrongAnswerVisitCount,
            'wrong_answer_place_count' => $wrongAnswerPlaceCount,
            'correct_visit_rate' => $correctVisitRate,
            'correct_place_rate' => $correctPlaceRate,
            'visit_completion_rate' => $visitCompletionRate,
            'place_completion_rate' => $placeCompletionRate,
        ];
    }

    /**
     * 특정 가맹점의 월별 미션 통계를 조회합니다.
     *
     * @param int $shopId 가맹점 ID
     * @param int|null $year 연도 (null인 경우 현재 연도)
     * @param int|null $month 월 (null인 경우 현재 월)
     * @return array 월별 미션 통계 데이터
     */
    public function getMonthlyStatistic(int $shopId, ?int $year = null, ?int $month = null): array
    {
        $year = $year ?? now()->year;
        $month = $month ?? now()->month;

        $startDate = Carbon::createFromDate($year, $month, 1)->format('Y-m-d');
        $endDate = Carbon::createFromDate($year, $month, 1)->endOfMonth()->format('Y-m-d');

        // 해당 월의 일별 통계 조회
        $dailyStats = $this->getDailyStatisticList($shopId, $startDate, $endDate);

        // 월별 통계 집계
        $totalContractedVisitMissionCount = 0;
        $totalContractedPlaceMissionCount = 0;
        $totalVisitMissionCount = 0;
        $totalCompletedVisitMissionCount = 0;
        $totalPlaceMissionCount = 0;
        $totalCompletedPlaceMissionCount = 0;
        $totalParticipantCount = 0; // 중복 제거 필요
        $totalWrongAnswerCount = 0;
        $participantIds = [];

        foreach ($dailyStats as $stat) {
            $totalContractedVisitMissionCount += $stat['contracted_visit_mission_count'];
            $totalContractedPlaceMissionCount += $stat['contracted_place_mission_count'];
            $totalVisitMissionCount += $stat['visit_mission_count'];
            $totalCompletedVisitMissionCount += $stat['completed_visit_mission_count'];
            $totalPlaceMissionCount += $stat['place_mission_count'];
            $totalCompletedPlaceMissionCount += $stat['completed_place_mission_count'];
            $totalWrongAnswerCount += $stat['wrong_answer_count'];

            // 참여 유저 ID 수집 (중복 제거를 위해)
            $missions = Mission::where('shop_id', $shopId)
                ->whereDate('created_at', $stat['date'])
                ->get();
            $participantIds = array_merge($participantIds, $missions->pluck('user_id')->toArray());
        }

        // 중복 제거한 참여 유저 수
        $totalParticipantCount = count(array_unique($participantIds));

        // 총 미션 수
        $totalMissionCount = $totalVisitMissionCount + $totalPlaceMissionCount;
        $totalCompletedMissionCount = $totalCompletedVisitMissionCount + $totalCompletedPlaceMissionCount;

        // 정답률 계산
        $totalAttempts = $totalCompletedMissionCount + $totalWrongAnswerCount;
        $correctRate = $totalAttempts > 0
            ? round(($totalAttempts - $totalWrongAnswerCount) / $totalAttempts * 100, 2)
            : 0;

        // 수행률 계산
        $visitCompletionRate = $totalVisitMissionCount > 0
            ? round($totalCompletedVisitMissionCount / $totalVisitMissionCount * 100, 2)
            : 0;

        $placeCompletionRate = $totalPlaceMissionCount > 0
            ? round($totalCompletedPlaceMissionCount / $totalPlaceMissionCount * 100, 2)
            : 0;

        $totalCompletionRate = $totalMissionCount > 0
            ? round($totalCompletedMissionCount / $totalMissionCount * 100, 2)
            : 0;

        return [
            'year' => $year,
            'month' => $month,
            'contracted_visit_mission_count' => $totalContractedVisitMissionCount,
            'contracted_place_mission_count' => $totalContractedPlaceMissionCount,
            'total_contracted_mission_count' => $totalContractedVisitMissionCount + $totalContractedPlaceMissionCount,
            'visit_mission_count' => $totalVisitMissionCount,
            'completed_visit_mission_count' => $totalCompletedVisitMissionCount,
            'place_mission_count' => $totalPlaceMissionCount,
            'completed_place_mission_count' => $totalCompletedPlaceMissionCount,
            'total_mission_count' => $totalMissionCount,
            'total_completed_mission_count' => $totalCompletedMissionCount,
            'participant_count' => $totalParticipantCount,
            'wrong_answer_count' => $totalWrongAnswerCount,
            'correct_rate' => $correctRate,
            'visit_completion_rate' => $visitCompletionRate,
            'place_completion_rate' => $placeCompletionRate,
            'total_completion_rate' => $totalCompletionRate,
            'daily_stats' => $dailyStats,
        ];
    }
}
