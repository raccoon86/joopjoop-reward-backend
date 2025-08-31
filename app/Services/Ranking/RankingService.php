<?php

namespace App\Services\Ranking;

use App\Models\Ranking;
use App\Models\User;
use App\Repositories\Ranking\RankingRepository;
use App\Services\Fcm\NotificationService;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use function App\Services\info;
use function App\Services\now;

class RankingService
{
    protected RankingRepository $rankingRepository;
    protected NotificationService $notificationService;

    public function __construct(
        RankingRepository $rankingRepository,
        NotificationService $notificationService
    ) {
        $this->rankingRepository = $rankingRepository;
        $this->notificationService = $notificationService;
    }

    public function getTopRankings(int $perPage = 10, int $page = 1): Collection|LengthAwarePaginator
    {
        return $this->rankingRepository->getTopRankings($perPage, $page);
    }

    /**
     * 월간 랭킹 업데이트
     *
     * @return void
     */
    public function updateMonthlyRankings(): void
    {
        Log::info('월간 랭킹 업데이트 시작');
        $periodKey = $this->rankingRepository->getCurrentPeriodKey();
        $previousPeriodKey = $this->rankingRepository->getPreviousPeriodKey($periodKey);

        // 포인트가 있는 모든 사용자 조회
        $users = User::whereHas('currencyLogs', function ($query) {
            $query->where('status', 'earn');
        })->get();

        $userPoints = [];

        // 각 사용자의 포인트 계산
        foreach ($users as $user) {
            $missionPoints = $this->rankingRepository->getMissionPoints($user->id, $periodKey);
            $quizPoints = $this->rankingRepository->getQuizPoints($user->id, $periodKey);
            $invitationPoints = $this->rankingRepository->getInvitationPoints($user->id, $periodKey);
            $totalPoints = $missionPoints + $quizPoints + $invitationPoints;

            if ($totalPoints > 0) {
                $userPoints[$user->id] = [
                    'mission_points' => $missionPoints,
                    'quiz_points' => $quizPoints,
                    'invitation_points' => $invitationPoints,
                    'total_points' => $totalPoints
                ];
            }
        }

        // 포인트로 정렬
        uasort($userPoints, function ($a, $b) {
            return $b['total_points'] <=> $a['total_points'];
        });

        $rank = 1;
        foreach ($userPoints as $userId => $points) {
            // 100위까지만 처리
            if ($rank > 100) {
                break;
            }

            // 이전 월 랭킹 조회
            $previousRanking = $this->rankingRepository->getUserMonthlyRanking($userId, $previousPeriodKey);
            $previousRank = $previousRanking ? $previousRanking->current_rank : 0;

            // 랭킹 저장
            $this->rankingRepository->saveMonthlyRanking(
                $userId,
                $periodKey,
                $points['mission_points'],
                $points['quiz_points'],
                $points['invitation_points'],
                $points['total_points'],
                $rank,
                $previousRank
            );

            $rank++;
        }

        // 랭킹 변동에 따른 알림 전송
        $this->sendRankChangeNotifications($periodKey, 'monthly');

        Log::info('월간 랭킹 업데이트 완료', ['month' => $periodKey, 'users_count' => count($userPoints)]);
    }

    /**
     * 누적 랭킹 업데이트
     *
     * @return void
     */
    public function updateTotalRankings(): void
    {
        Log::info('누적 랭킹 업데이트 시작');
        $periodKey = $this->rankingRepository->getCurrentPeriodKey();
        $previousPeriodKey = $this->rankingRepository->getPreviousPeriodKey($periodKey);

        // 포인트가 있는 모든 사용자 조회
        $users = User::whereHas('currencyLogs', function ($query) {
            $query->where('status', 'earn');
        })->get();

        $userPoints = [];

        // 각 사용자의 포인트 계산
        foreach ($users as $user) {
            $missionPoints = $this->rankingRepository->getTotalMissionPoints($user->id);
            $quizPoints = $this->rankingRepository->getTotalQuizPoints($user->id);
            $invitationPoints = $this->rankingRepository->getTotalInvitationPoints($user->id);
            $totalPoints = $missionPoints + $quizPoints + $invitationPoints;

            if ($totalPoints > 0) {
                $userPoints[$user->id] = [
                    'mission_points' => $missionPoints,
                    'quiz_points' => $quizPoints,
                    'invitation_points' => $invitationPoints,
                    'total_points' => $totalPoints
                ];
            }
        }

        // 포인트로 정렬
        uasort($userPoints, function ($a, $b) {
            return $b['total_points'] <=> $a['total_points'];
        });

        $rank = 1;
        foreach ($userPoints as $userId => $points) {
            // 100위까지만 처리
            if ($rank > 100) {
                break;
            }

            // 이전 월 누적 랭킹 조회
            $previousRanking = $this->rankingRepository->getUserTotalRanking($userId, $previousPeriodKey);
            $previousRank = $previousRanking ? $previousRanking->current_rank : 0;

            // 랭킹 저장
            $this->rankingRepository->saveTotalRanking(
                $userId,
                $periodKey,
                $points['mission_points'],
                $points['quiz_points'],
                $points['invitation_points'],
                $points['total_points'],
                $rank,
                $previousRank
            );

            $rank++;
        }

        // 랭킹 변동에 따른 알림 전송
        $this->sendRankChangeNotifications($periodKey, 'total');

        Log::info('누적 랭킹 업데이트 완료', ['month' => $periodKey, 'users_count' => count($userPoints)]);
    }

    /**
     * 월간 랭킹 목록 조회
     *
     * @param string|null $periodKey 기간 키 (YYYY-MM), null이면 현재 월
     * @param int $perPage 페이지당 항목 수
     * @param int $page 페이지 번호
     * @return LengthAwarePaginator 페이지네이션된 랭킹 목록
     */
    public function getMonthlyRankings(?string $periodKey = null, int $perPage = 10, int $page = 1): LengthAwarePaginator
    {
        if (!$periodKey) {
            $periodKey = $this->rankingRepository->getCurrentPeriodKey();
        }

        return $this->rankingRepository->getMonthlyRankings($periodKey, $perPage, $page);
    }

    /**
     * 누적 랭킹 목록 조회
     *
     * @param string|null $periodKey 기간 키 (YYYY-MM), null이면 현재 월
     * @param int $perPage 페이지당 항목 수
     * @param int $page 페이지 번호
     * @return LengthAwarePaginator 페이지네이션된 랭킹 목록
     */
    public function getTotalRankings(?string $periodKey = null, int $perPage = 10, int $page = 1): LengthAwarePaginator
    {
        if (!$periodKey) {
            $periodKey = $this->rankingRepository->getCurrentPeriodKey();
        }

        return $this->rankingRepository->getTotalRankings($periodKey, $perPage, $page);
    }

    /**
     * 사용자의 월간 랭킹 조회
     *
     * @param int $userId 사용자 ID
     * @param string|null $periodKey 기간 키 (YYYY-MM), null이면 현재 월
     * @return Ranking|null 랭킹
     */
    public function getUserMonthlyRanking(int $userId, ?string $periodKey = null): ?Ranking
    {
        if (!$periodKey) {
            $periodKey = $this->rankingRepository->getCurrentPeriodKey();
        }

        return $this->rankingRepository->getUserMonthlyRanking($userId, $periodKey);
    }

    /**
     * 사용자의 누적 랭킹 조회
     *
     * @param int $userId 사용자 ID
     * @param string|null $periodKey 기간 키 (YYYY-MM), null이면 현재 월
     * @return Ranking|null 랭킹
     */
    public function getUserTotalRanking(int $userId, ?string $periodKey = null): ?Ranking
    {
        if (!$periodKey) {
            $periodKey = $this->rankingRepository->getCurrentPeriodKey();
        }

        return $this->rankingRepository->getUserTotalRanking($userId, $periodKey);
    }

    /**
     * 랭킹 변동에 따른 알림 전송
     *
     * @param string $periodKey 기간 키 (YYYY-MM)
     * @param string $periodType 기간 타입 (monthly, total)
     * @return void
     */
    public function sendRankChangeNotifications(string $periodKey, string $periodType): void
    {
        // 3단계 이상 하락한 사용자 조회
        $usersDroppedBy3 = $this->rankingRepository->getUsersWithRankDroppedBy($periodKey, $periodType, 3);
        $this->sendRankingDropNotifications($usersDroppedBy3, 3, $periodType);

        // 4단계 이상 하락한 사용자 조회
        $usersDroppedBy4 = $this->rankingRepository->getUsersWithRankDroppedBy($periodKey, $periodType, 4);
        $this->sendRankingDropNotifications($usersDroppedBy4, 4, $periodType);
    }

    /**
     * 랭킹 하락 알림 전송
     *
     * @param Collection $rankings 랭킹 목록
     * @param int $threshold 하락 임계값
     * @param string $periodType 기간 타입 (monthly, total)
     * @return void
     */
    protected function sendRankingDropNotifications(Collection $rankings, int $threshold, string $periodType): void
    {
        $rankingType = $periodType === 'monthly' ? '월간' : '누적';

        foreach ($rankings as $ranking) {
            $user = $ranking->user;
            $currentRank = $ranking->current_rank;
            $previousRank = $ranking->previous_rank;
            $dropAmount = abs($ranking->rank_change);

            // 알림 메시지 설정
            $title = "{$rankingType} 랭킹이 하락했습니다! 📉";
            $body = "이전 랭킹 {$previousRank}위에서 현재 {$currentRank}위로 {$dropAmount}단계 하락했습니다.";

            // 알림 전송
            $this->notificationService->sendToUser(
                $user,
                $title,
                $body,
                [
                    'type' => 'ranking_drop',
                    'period_type' => $periodType,
                    'current_rank' => $currentRank,
                    'previous_rank' => $previousRank,
                    'drop_amount' => $dropAmount,
                    'time' => now()->toIso8601String(),
                    'action' => 'open_ranking',
                ]
            );

            // 알림 전송 시간 업데이트
            $this->rankingRepository->markAsNotified($ranking);

            Log::info("{$rankingType} 랭킹 하락 알림 전송", [
                'user_id' => $user->id,
                'current_rank' => $currentRank,
                'previous_rank' => $previousRank,
                'drop_amount' => $dropAmount
            ]);
        }
    }

    /**
     * 매시간 랭킹 업데이트
     *
     * @return void
     */
    public function updateHourlyRankings(): void
    {
        Log::info('시간별 랭킹 업데이트 시작');

        $periodKey = $this->rankingRepository->getCurrentPeriodKey();
        $previousHourRankings = [
            'monthly' => [],
            'total' => []
        ];

        info($periodKey);

        // 현재 랭킹 상태 저장 (이전 시간 랭킹)
        $monthlyRankings = $this->rankingRepository->getMonthlyRankingsWithoutPagination($periodKey);
        $totalRankings = $this->rankingRepository->getTotalRankingsWithoutPagination($periodKey);

        // 현재 랭킹 상태 캐싱
        foreach ($monthlyRankings as $ranking) {
            $previousHourRankings['monthly'][$ranking->user_id] = $ranking->current_rank;
        }

        foreach ($totalRankings as $ranking) {
            $previousHourRankings['total'][$ranking->user_id] = $ranking->current_rank;
        }

        // 포인트가 있는 모든 사용자 조회
        $users = User::whereHas('currencyLogs', function ($query) {
            $query->where('status', 'earn');
        })->get();

        // 월간 랭킹 계산 및 업데이트
        Log::info('월간 랭킹 계산 중...');
        $userMonthlyPoints = [];

        foreach ($users as $user) {
            $missionPoints = $this->rankingRepository->getMissionPoints($user->id, $periodKey);
            $quizPoints = $this->rankingRepository->getQuizPoints($user->id, $periodKey);
            $invitationPoints = $this->rankingRepository->getInvitationPoints($user->id, $periodKey);
            $totalPoints = $missionPoints + $quizPoints + $invitationPoints;

            if ($totalPoints > 0) {
                $userMonthlyPoints[$user->id] = [
                    'user_id' => $user->id,
                    'mission_points' => $missionPoints,
                    'quiz_points' => $quizPoints,
                    'invitation_points' => $invitationPoints,
                    'total_points' => $totalPoints
                ];
            }
        }

        // 포인트로 정렬 (total_points 내림차순)
        usort($userMonthlyPoints, function ($a, $b) {
            if ($a['total_points'] === $b['total_points']) {
                // 총점이 같은 경우 사용자 ID로 정렬하여 일관성 유지
                return $a['user_id'] <=> $b['user_id'];
            }
            return $b['total_points'] <=> $a['total_points'];
        });

        // 월간 랭킹 저장
        $rank = 1;
        foreach ($userMonthlyPoints as $userData) {
            // 100위까지만 처리
            if ($rank > 100) {
                break;
            }

            $userId = $userData['user_id'];
            $previousRank = $previousHourRankings['monthly'][$userId] ?? 0;

            $this->rankingRepository->saveMonthlyRanking(
                $userId,
                $periodKey,
                $userData['mission_points'],
                $userData['quiz_points'],
                $userData['invitation_points'],
                $userData['total_points'],
                $rank,
                $previousRank
            );

            $rank++;
        }
        Log::info('월간 랭킹 업데이트 완료', ['users_count' => count($userMonthlyPoints)]);

        // 누적 랭킹 계산 및 업데이트
        Log::info('누적 랭킹 계산 중...');
        $userTotalPoints = [];

        foreach ($users as $user) {
            $missionPoints = $this->rankingRepository->getTotalMissionPoints($user->id);
            $quizPoints = $this->rankingRepository->getTotalQuizPoints($user->id);
            $invitationPoints = $this->rankingRepository->getTotalInvitationPoints($user->id);
            $totalPoints = $missionPoints + $quizPoints + $invitationPoints;

            if ($totalPoints > 0) {
                $userTotalPoints[] = [
                    'user_id' => $user->id,
                    'mission_points' => $missionPoints,
                    'quiz_points' => $quizPoints,
                    'invitation_points' => $invitationPoints,
                    'total_points' => $totalPoints
                ];
            }
        }

        // 포인트로 정렬 (total_points 내림차순)
        usort($userTotalPoints, function ($a, $b) {
            if ($a['total_points'] === $b['total_points']) {
                // 총점이 같은 경우 사용자 ID로 정렬하여 일관성 유지
                return $a['user_id'] <=> $b['user_id'];
            }
            return $b['total_points'] <=> $a['total_points'];
        });

        // 누적 랭킹 저장
        $rank = 1;
        foreach ($userTotalPoints as $userData) {
            // 100위까지만 처리
            if ($rank > 100) {
                break;
            }

            $userId = $userData['user_id'];
            $previousRank = $previousHourRankings['total'][$userId] ?? 0;

            Log::debug('누적 랭킹 저장', [
                'user_id' => $userId,
                'total_points' => $userData['total_points'],
                'rank' => $rank,
                'previous_rank' => $previousRank
            ]);

            $this->rankingRepository->saveTotalRanking(
                $userId,
                $periodKey,
                $userData['mission_points'],
                $userData['quiz_points'],
                $userData['invitation_points'],
                $userData['total_points'],
                $rank,
                $previousRank
            );

            $rank++;
        }
        Log::info('누적 랭킹 업데이트 완료', ['users_count' => count($userTotalPoints)]);

        // 랭킹 변화에 따른 알림 전송
        $this->sendRankChangeNotifications($periodKey, 'monthly');
        $this->sendRankChangeNotifications($periodKey, 'total');

        Log::info('시간별 랭킹 업데이트 완료');
    }
}
