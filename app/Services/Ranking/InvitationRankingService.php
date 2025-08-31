<?php

namespace App\Services\Ranking;

use App\Models\InvitationRanking;
use App\Models\User;
use App\Repositories\Invitation\InvitationPointRepository;
use App\Repositories\Invitation\InvitationRankingRepository;
use App\Repositories\UserRepository;
use App\Services\Notification\UserNotificationService;
use Carbon\Carbon;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use function App\Services\now;

class InvitationRankingService
{
    /**
     * 알림 발송 기준 랭킹 변화 단계 (3단계 이상 변화 시)
     */
    const RANK_CHANGE_THRESHOLD = 3;

    protected InvitationPointRepository $invitationPointRepository;
    protected InvitationRankingRepository $invitationRankingRepository;
    protected UserRepository $userRepository;
    protected UserNotificationService $userNotificationService;

    public function __construct(
        InvitationPointRepository $invitationPointRepository,
        InvitationRankingRepository $invitationRankingRepository,
        UserRepository $userRepository,
        UserNotificationService $userNotificationService
    ) {
        $this->invitationPointRepository = $invitationPointRepository;
        $this->invitationRankingRepository = $invitationRankingRepository;
        $this->userRepository = $userRepository;
        $this->userNotificationService = $userNotificationService;
    }

    /**
     * 시간 단위로 주간/월간 랭킹 업데이트
     *
     * @return void
     */
    public function updateRankings(): void
    {
        Log::info('초대 랭킹 업데이트 시작 (시간 단위)');

        // 주간/월간 키 가져오기
        $weekKey = $this->invitationRankingRepository->getCurrentWeekKey();
        $monthKey = $this->invitationRankingRepository->getCurrentMonthKey();

        Log::info('랭킹 업데이트 키 정보', [
            'week_key' => $weekKey,
            'month_key' => $monthKey,
            'current_date' => Carbon::now()->format('Y-m-d H:i:s')
        ]);

        // 초대 포인트가 있는 모든 사용자 조회
        $users = User::whereHas('invitationPoints')->get();
        Log::info('초대 포인트가 있는 사용자 수', ['count' => $users->count()]);

        $weeklyUserPoints = [];
        $monthlyUserPoints = [];

        // 각 사용자의 주간/월간 포인트 계산
        foreach ($users as $user) {
            $weeklyPoints = $this->invitationPointRepository->calculateWeeklyTotalPoints($user->id, $weekKey);
            $monthlyPoints = $this->invitationPointRepository->calculateMonthlyTotalPoints($user->id, $monthKey);

            if ($weeklyPoints > 0) {
                Log::debug('사용자 주간 포인트', [
                    'user_id' => $user->id,
                    'week_key' => $weekKey,
                    'points' => $weeklyPoints
                ]);
            }

            $weeklyUserPoints[$user->id] = $weeklyPoints;
            $monthlyUserPoints[$user->id] = $monthlyPoints;
        }

        // 포인트로 정렬
        arsort($weeklyUserPoints);
        arsort($monthlyUserPoints);

        Log::info('주간 랭킹 업데이트 시작', [
            'week_key' => $weekKey,
            'user_count' => count($weeklyUserPoints)
        ]);

        // 주간 랭킹 업데이트
        $this->processRankingUpdate($weeklyUserPoints, $weekKey, 'weekly');

        Log::info('월간 랭킹 업데이트 시작', [
            'month_key' => $monthKey,
            'user_count' => count($monthlyUserPoints)
        ]);

        // 월간 랭킹 업데이트
        $this->processRankingUpdate($monthlyUserPoints, $monthKey, 'monthly');

        Log::info('시간 단위 초대 랭킹 업데이트 완료');
    }

    /**
     * 랭킹 업데이트 처리
     *
     * @param array $userPoints 사용자별 포인트 배열
     * @param string $periodKey 기간 키 (주간 또는 월간)
     * @param string $rankingType 랭킹 유형 ('weekly' 또는 'monthly')
     * @return void
     */
    protected function processRankingUpdate(array $userPoints, string $periodKey, string $rankingType): void
    {
        $rank = 1;
        $rankingChanges = []; // 사용자별 랭킹 변화 저장

        Log::info("{$rankingType} 랭킹 업데이트 처리 시작", [
            'period_key' => $periodKey,
            'user_count' => count($userPoints)
        ]);

        // 랭킹 업데이트 트랜잭션 처리
        DB::transaction(function () use ($userPoints, $periodKey, $rankingType, $rank, &$rankingChanges) {
            foreach ($userPoints as $userId => $points) {
                Log::debug("{$rankingType} 랭킹 처리", [
                    'user_id' => $userId,
                    'points' => $points,
                    'period_key' => $periodKey
                ]);

                if ($points > 0) {
                    // 이전 랭킹 조회
                    $previousRanking = $rankingType === 'weekly'
                        ? $this->invitationRankingRepository->getUserWeeklyRanking($userId, $periodKey)
                        : $this->invitationRankingRepository->getUserMonthlyRanking($userId, $periodKey);

                    $previousRank = $previousRanking ? $previousRanking->current_rank : 0;

                    Log::debug("{$rankingType} 랭킹 저장", [
                        'user_id' => $userId,
                        'points' => $points,
                        'current_rank' => $rank,
                        'previous_rank' => $previousRank,
                        'period_key' => $periodKey
                    ]);

                    // 랭킹 저장
                    $ranking = $rankingType === 'weekly'
                        ? $this->invitationRankingRepository->saveWeeklyRanking($userId, $periodKey, $points, $rank, $previousRank)
                        : $this->invitationRankingRepository->saveMonthlyRanking($userId, $periodKey, $points, $rank, $previousRank);

                    // 랭킹 변화 정보 저장
                    if ($previousRank > 0 && $rank != $previousRank) {
                        $rankChange = $previousRank - $rank;
                        if (abs($rankChange) >= self::RANK_CHANGE_THRESHOLD) {
                            $rankingChanges[] = [
                                'user_id' => $userId,
                                'rank_change' => $rankChange,
                                'current_rank' => $rank,
                                'ranking_id' => $ranking->id
                            ];
                        }
                    }

                    $rank++;
                }
            }
        });

        // 랭킹 변화에 대한 알림 처리
        $this->sendRankingChangeNotifications($rankingChanges, $rankingType);

        Log::info("{$rankingType} 랭킹 업데이트 완료", [
            'period_key' => $periodKey,
            'user_count' => count($userPoints),
            'ranking_changes' => count($rankingChanges)
        ]);
    }

    /**
     * 랭킹 변화에 대한 알림 전송
     *
     * @param array $rankingChanges 랭킹 변화 정보 배열
     * @param string $rankingType 랭킹 유형 (weekly, monthly)
     * @return void
     */
    protected function sendRankingChangeNotifications(array $rankingChanges, string $rankingType): void
    {
        if (empty($rankingChanges)) {
            Log::info('알림 대상 랭킹 변화 없음', ['type' => $rankingType]);
            return;
        }

        Log::info('랭킹 변화 알림 처리 시작', [
            'type' => $rankingType,
            'count' => count($rankingChanges)
        ]);

        foreach ($rankingChanges as $change) {
            try {
                $user = $this->userRepository->find($change['user_id']);
                if (!$user) {
                    Log::warning('랭킹 알림: 사용자를 찾을 수 없음', ['user_id' => $change['user_id']]);
                    continue;
                }

                // 디바이스 토큰 확인 로그 추가
                $deviceTokens = $user->activeDeviceTokens()->get();
                $tokenCount = $deviceTokens->count();
                Log::debug('사용자 디바이스 토큰', [
                    'user_id' => $user->id,
                    'token_count' => $tokenCount,
                    'tokens' => $deviceTokens->pluck('token')->toArray()
                ]);

                // 디바이스 토큰이 없으면 알림 생략
                if ($tokenCount === 0) {
                    Log::warning('랭킹 알림: 사용자 디바이스 토큰 없음', ['user_id' => $user->id]);
                    continue;
                }

                $rankChange = $change['rank_change'];
                $currentRank = $change['current_rank'];
                $rankingId = $change['ranking_id'];
                $result = null;

                // 양수: 랭킹 상승, 음수: 랭킹 하락
                if ($rankChange > 0) {
                    Log::debug('랭킹 상승 알림 전송 시도', [
                        'user_id' => $user->id,
                        'rank_change' => $rankChange,
                        'current_rank' => $currentRank,
                        'ranking_type' => $rankingType
                    ]);

                    $result = $this->userNotificationService->sendRankingIncreaseNotification(
                        $user,
                        abs($rankChange),
                        $rankingType,
                        $currentRank
                    );

                    Log::info('랭킹 상승 알림 전송 완료', [
                        'user_id' => $user->id,
                        'rank_change' => $rankChange,
                        'success' => $result['success'] ?? false,
                        'message' => $result['message'] ?? '메시지 없음',
                        'result' => $result
                    ]);
                } else {
                    Log::debug('랭킹 하락 알림 전송 시도', [
                        'user_id' => $user->id,
                        'rank_change' => $rankChange,
                        'current_rank' => $currentRank,
                        'ranking_type' => $rankingType
                    ]);

                    $result = $this->userNotificationService->sendRankingDecreaseNotification(
                        $user,
                        abs($rankChange),
                        $rankingType,
                        $currentRank
                    );

                    Log::info('랭킹 하락 알림 전송 완료', [
                        'user_id' => $user->id,
                        'rank_change' => $rankChange,
                        'success' => $result['success'] ?? false,
                        'message' => $result['message'] ?? '메시지 없음',
                        'result' => $result
                    ]);
                }

                // 알림 성공 시 notified_at 업데이트
                if ($result && ($result['success'] ?? false)) {
                    $ranking = InvitationRanking::find($rankingId);
                    if ($ranking) {
                        $ranking->notified_at = now();
                        $ranking->save();

                        Log::debug('랭킹 알림 전송 시간 업데이트', [
                            'user_id' => $user->id,
                            'ranking_id' => $rankingId,
                            'notified_at' => $ranking->notified_at
                        ]);
                    }
                }
            } catch (\Exception $e) {
                Log::error('랭킹 알림 전송 중 오류 발생', [
                    'user_id' => $change['user_id'],
                    'error' => $e->getMessage(),
                    'trace' => $e->getTraceAsString()
                ]);
            }
        }

        Log::info('랭킹 변화 알림 처리 완료', ['type' => $rankingType]);
    }

    /**
     * 주간 랭킹 조회
     *
     * @param string|null $weekKey 주 키 (YYYY-WW), null이면 현재 주
     * @param int $limit 조회 개수
     * @return Collection 주간 랭킹 목록
     */
    public function getWeeklyRankings(?string $weekKey = null, int $perPage = 10, int $page = 1): LengthAwarePaginator
    {
        if (!$weekKey) {
            $weekKey = $this->invitationRankingRepository->getCurrentWeekKey();
        }

        return $this->invitationRankingRepository->getWeeklyRankings($weekKey, $perPage, $page);
    }

    /**
     * 월간 랭킹 조회
     *
     * @param string|null $monthKey 월 키 (YYYY-MM), null이면 현재 월
     * @param int $limit 조회 개수
     * @return Collection 월간 랭킹 목록
     */
    public function getMonthlyRankings(?string $monthKey = null, int $perPage = 10, int $page = 1): LengthAwarePaginator
    {
        if (!$monthKey) {
            $monthKey = $this->invitationRankingRepository->getCurrentMonthKey();
        }

        return $this->invitationRankingRepository->getMonthlyRankings($monthKey, $perPage, $page);
    }

    /**
     * 사용자의 주간 랭킹 조회
     *
     * @param int $userId 사용자 ID
     * @param string|null $weekKey 주 키 (YYYY-WW), null이면 현재 주
     * @return InvitationRanking|null 주간 랭킹 정보
     */
    public function getUserWeeklyRanking(int $userId, ?string $weekKey = null): ?InvitationRanking
    {
        if (!$weekKey) {
            $weekKey = $this->invitationRankingRepository->getCurrentWeekKey();
        }

        return $this->invitationRankingRepository->getUserWeeklyRanking($userId, $weekKey);
    }

    /**
     * 사용자의 월간 랭킹 조회
     *
     * @param int $userId 사용자 ID
     * @param string|null $monthKey 월 키 (YYYY-MM), null이면 현재 월
     * @return InvitationRanking|null 월간 랭킹 정보
     */
    public function getUserMonthlyRanking(int $userId, ?string $monthKey = null): ?InvitationRanking
    {
        if (!$monthKey) {
            $monthKey = $this->invitationRankingRepository->getCurrentMonthKey();
        }

        return $this->invitationRankingRepository->getUserMonthlyRanking($userId, $monthKey);
    }
}
