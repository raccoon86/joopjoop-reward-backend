<?php

namespace App\Services\Ranking;

use App\Models\InvitationRanking;
use App\Models\InvitationRankingAward;
use App\Repositories\Currency\CurrencyRepository;
use App\Repositories\Invitation\InvitationRankingRepository;
use App\Services\Notification\UserNotificationService;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use function App\Services\now;

class InvitationRankingAwardService
{
    /**
     * 포인트 보상 정의 (순위별)
     */
    const AWARD_POINTS = [
        1 => 3000,
        2 => 2000,
        3 => 1500,
        4 => 1000,
        5 => 500,
    ];

    const MONTHLY_AWARD_POINTS = [
        1 => 10000,
        2 => 7000,
        3 => 5000,
        4 => 3000,
        5 => 1000,
    ];

    protected InvitationRankingRepository $invitationRankingRepository;
    protected CurrencyRepository $currencyRepository;
    protected UserNotificationService $userNotificationService;

    public function __construct(
        InvitationRankingRepository $invitationRankingRepository,
        CurrencyRepository $currencyRepository,
        UserNotificationService $userNotificationService
    ) {
        $this->invitationRankingRepository = $invitationRankingRepository;
        $this->currencyRepository = $currencyRepository;
        $this->userNotificationService = $userNotificationService;
    }

    /**
     * 주간 어워드 수상자들에게 알림 발송
     *
     * @param string|null $periodKey 알림을 보낼 특정 기간 키 (미지정 시 최신 어워드 기준)
     * @return array 처리 결과
     */
    public function sendWeeklyAwardNotifications(?string $periodKey = null): array
    {
        Log::info('주간 초대 랭킹 어워드 알림 발송 시작');

        try {
            // 특정 기간 키가 없으면 가장 최근 어워드 기간 키 사용
            if (!$periodKey) {
                $latestAward = InvitationRankingAward::weekly()
                    ->orderBy('created_at', 'desc')
                    ->first();

                if (!$latestAward) {
                    Log::warning('발송할 어워드 데이터가 없습니다');
                    return [
                        'success' => false,
                        'message' => '발송할 어워드 데이터가 없습니다',
                        'data' => null
                    ];
                }

                $periodKey = $latestAward->period_key;
                $weekNumber = $latestAward->week_number;
            } else {
                $latestAward = InvitationRankingAward::weekly()
                    ->forPeriod($periodKey)
                    ->orderBy('created_at', 'desc')
                    ->first();

                if (!$latestAward) {
                    Log::warning('발송할 어워드 데이터가 없습니다');
                    return [
                        'success' => false,
                        'message' => '발송할 어워드 데이터가 없습니다',
                        'data' => null
                    ];
                }

                $weekNumber = $latestAward->week_number;
            }

            // 알림 미발송 어워드 목록 조회
            $unnotifiedAwards = InvitationRankingAward::weekly()
                ->forPeriod($periodKey)
                ->unnotified()
                ->orderBy('ranking')
                ->get();

            if ($unnotifiedAwards->isEmpty()) {
                Log::info('발송할 알림이 없습니다', [
                    'period_key' => $periodKey
                ]);
                return [
                    'success' => true,
                    'message' => '발송할 알림이 없습니다',
                    'data' => ['period_key' => $periodKey]
                ];
            }

            $notifiedCount = 0;
            $failedCount = 0;

            // 모든 유저에게 어워드 발표 알림 발송
            $this->userNotificationService->sendAllUsersWeeklyRankingAwardsAnnouncement($weekNumber);

            // 개별 수상자에게 알림 발송
            foreach ($unnotifiedAwards as $award) {
                $user = $award->user;

                if (!$user) {
                    Log::warning('어워드 사용자를 찾을 수 없습니다', [
                        'user_id' => $award->user_id,
                        'award_id' => $award->id
                    ]);
                    $failedCount++;
                    continue;
                }

                try {
                    // 개별 사용자에게 알림 발송
                    $result = $this->userNotificationService->sendWeeklyRankingAwardNotification(
                        $user,
                        $award->ranking,
                        $award->points_awarded,
                        $weekNumber
                    );

                    if ($result && ($result['success'] ?? false)) {
                        $award->notified_at = now();
                        $award->save();
                        $notifiedCount++;

                        Log::info('초대 랭킹 어워드 알림 발송 성공', [
                            'user_id' => $user->id,
                            'rank' => $award->ranking,
                            'points' => $award->points_awarded,
                            'week_number' => $weekNumber
                        ]);
                    } else {
                        $failedCount++;
                        Log::warning('초대 랭킹 어워드 알림 발송 실패', [
                            'user_id' => $user->id,
                            'result' => $result
                        ]);
                    }
                } catch (\Exception $e) {
                    $failedCount++;
                    Log::error('초대 랭킹 어워드 개별 알림 발송 중 오류', [
                        'user_id' => $user->id,
                        'error' => $e->getMessage()
                    ]);
                }
            }

            return [
                'success' => true,
                'message' => '주간 초대 랭킹 어워드 알림 발송 완료',
                'data' => [
                    'period_key' => $periodKey,
                    'week_number' => $weekNumber,
                    'notified_count' => $notifiedCount,
                    'failed_count' => $failedCount
                ]
            ];
        } catch (\Exception $e) {
            Log::error('주간 초대 랭킹 어워드 알림 발송 중 오류 발생', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return [
                'success' => false,
                'message' => '알림 발송 중 오류 발생: ' . $e->getMessage(),
                'data' => null
            ];
        }
    }

    /**
     * 이전 주 랭킹 기준으로 어워드 생성
     *
     * @return array 처리 결과
     */
    public function processWeeklyAwards(): array
    {
        Log::info('주간 초대 랭킹 어워드 처리 시작');

        $currentWeekKey = $this->invitationRankingRepository->getCurrentWeekKey();
        // 이전 주 정보 계산
        $previousWeekKey = $this->invitationRankingRepository->getPreviousWeekKey($currentWeekKey);
        $previousWeekNumber = $this->invitationRankingRepository->getPreviousWeekNumber($currentWeekKey);
        Log::info('주간 어워드 기간 정보', [
            'current_week_key' => $currentWeekKey,
            'previous_week_key' => $previousWeekKey,
            'previous_week_number' => $previousWeekNumber
        ]);

        try {
            return DB::transaction(function () use ($previousWeekKey, $previousWeekNumber) {
                // 이전에 이미 해당 주차에 대한 어워드가 처리되었는지 확인
                $existingAwards = InvitationRankingAward::weekly()
                    ->forPeriod($previousWeekKey)
                    ->count();

                if ($existingAwards > 0) {
                    Log::warning('해당 주차 어워드가 이미 생성되어 있습니다', [
                        'period_key' => $previousWeekKey,
                        'existing_awards' => $existingAwards
                    ]);
                    return [
                        'success' => false,
                        'message' => '해당 주차 어워드가 이미 생성되어 있습니다',
                        'data' => ['period_key' => $previousWeekKey]
                    ];
                }

                // 상위 5명의 랭킹 데이터 조회
                $topRankings = InvitationRanking::weekly()
                    ->forPeriod($previousWeekKey)
                    ->orderByRank()
                    ->limit(5)
                    ->get();

                if ($topRankings->isEmpty()) {
                    Log::warning('해당 주차의 랭킹 데이터가 없습니다', [
                        'period_key' => $previousWeekKey
                    ]);
                    return [
                        'success' => false,
                        'message' => '해당 주차의 랭킹 데이터가 없습니다',
                        'data' => ['period_key' => $previousWeekKey]
                    ];
                }

                $awardedUsers = [];

                // 각 순위별 어워드 생성 및 포인트 지급
                foreach ($topRankings as $ranking) {
                    $rank = $ranking->current_rank;

                    // 상위 5위까지만 처리
                    if ($rank > 5) {
                        continue;
                    }

                    $points = self::AWARD_POINTS[$rank] ?? 0;
                    $user = $ranking->user;

                    if (!$user) {
                        Log::warning('랭킹 사용자를 찾을 수 없습니다', [
                            'user_id' => $ranking->user_id,
                            'rank' => $rank
                        ]);
                        continue;
                    }

                    // 어워드 생성
                    $award = InvitationRankingAward::create([
                        'user_id' => $user->id,
                        'period_type' => 'weekly',
                        'period_key' => $previousWeekKey,
                        'ranking' => $rank,
                        'points_awarded' => $points,
                        'week_number' => $previousWeekNumber,
                        'total_points' => $ranking->total_points,
                    ]);

                    // 포인트 지급
                    $user->currency()->increment('points', $points);

                    // 통화 로그 생성
                    $this->currencyRepository->createCurrencyLog(
                        $user,
                        $points,
                        "제 {$previousWeekNumber}주차 줍줍력 랭킹 {$rank}위 보상"
                    );

                    $awardedUsers[] = [
                        'user_id' => $user->id,
                        'nickname' => $user->nickname,
                        'rank' => $rank,
                        'points' => $points
                    ];

                    Log::info('초대 랭킹 어워드 생성 및 포인트 지급 완료', [
                        'user_id' => $user->id,
                        'rank' => $rank,
                        'points' => $points,
                        'period_key' => $previousWeekKey
                    ]);
                }

                return [
                    'success' => true,
                    'message' => '주간 초대 랭킹 어워드 처리 완료',
                    'data' => [
                        'period_key' => $previousWeekKey,
                        'week_number' => $previousWeekNumber,
                        'awarded_users' => $awardedUsers
                    ]
                ];
            });
        } catch (\Exception $e) {
            Log::error('주간 초대 랭킹 어워드 처리 중 오류 발생', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return [
                'success' => false,
                'message' => '어워드 처리 중 오류 발생: ' . $e->getMessage(),
                'data' => null
            ];
        }
    }

    /**
     * 이전 월 랭킹 기준으로 어워드 생성
     *
     * @return array 처리 결과
     */
    public function processMonthlyAwards(): array
    {
        Log::info('월간 초대 랭킹 어워드 처리 시작');

        $currentMonthKey = $this->invitationRankingRepository->getCurrentMonthKey();
        // 이전 월 정보 계산
        $previousMonthKey = $this->invitationRankingRepository->getPreviousMonthKey($currentMonthKey);
        Log::info('월간 어워드 기간 정보', [
            'current_month_key' => $currentMonthKey,
            'previous_month_key' => $previousMonthKey
        ]);

        try {
            return DB::transaction(function () use ($previousMonthKey) {
                // 이전에 이미 해당 월에 대한 어워드가 처리되었는지 확인
                $existingAwards = InvitationRankingAward::monthly()
                    ->forPeriod($previousMonthKey)
                    ->count();

                if ($existingAwards > 0) {
                    Log::warning('해당 월 어워드가 이미 생성되어 있습니다', [
                        'period_key' => $previousMonthKey,
                        'existing_awards' => $existingAwards
                    ]);
                    return [
                        'success' => false,
                        'message' => '해당 월 어워드가 이미 생성되어 있습니다',
                        'data' => ['month_key' => $previousMonthKey]
                    ];
                }

                // 상위 5명의 랭킹 데이터 조회
                $topRankings = InvitationRanking::monthly()
                    ->forPeriod($previousMonthKey)
                    ->orderByRank()
                    ->limit(5)
                    ->get();

                if ($topRankings->isEmpty()) {
                    Log::warning('해당 월의 랭킹 데이터가 없습니다', [
                        'period_key' => $previousMonthKey
                    ]);
                    return [
                        'success' => false,
                        'message' => '해당 월의 랭킹 데이터가 없습니다',
                        'data' => ['month_key' => $previousMonthKey]
                    ];
                }

                $awardedUsers = [];

                // 각 순위별 어워드 생성 및 포인트 지급
                foreach ($topRankings as $ranking) {
                    $rank = $ranking->current_rank;

                    // 상위 5위까지만 처리
                    if ($rank > 5) {
                        continue;
                    }

                    $points = self::MONTHLY_AWARD_POINTS[$rank] ?? 0;
                    $user = $ranking->user;

                    if (!$user) {
                        Log::warning('랭킹 사용자를 찾을 수 없습니다', [
                            'user_id' => $ranking->user_id,
                            'rank' => $rank
                        ]);
                        continue;
                    }

                    // 어워드 생성
                    $award = InvitationRankingAward::create([
                        'user_id' => $user->id,
                        'period_type' => 'monthly',
                        'period_key' => $previousMonthKey,
                        'ranking' => $rank,
                        'points_awarded' => $points,
                        'total_points' => $ranking->total_points,
                        'week_number' => 0, // 월간 어워드는 주차 정보가 없음
                    ]);

                    // 포인트 지급
                    $user->currency()->increment('points', $points);

                    // 통화 로그 생성
                    $this->currencyRepository->createCurrencyLog(
                        $user,
                        $points,
                        "{$previousMonthKey}월 줍줍력 랭킹 {$rank}위 보상",
                        0
                    );

                    $result = $this->userNotificationService->sendMonthlyRankingAwardNotification($user, $rank, $points, $previousMonthKey);
                    if ($result['success']) {
                        $awardedUsers[] = [
                            'user_id' => $user->id,
                            'nickname' => $user->nickname,
                            'rank' => $rank,
                            'points' => $points
                        ];
                    }

                    Log::info('초대 랭킹 어워드 생성 및 포인트 지급 완료', [
                        'user_id' => $user->id,
                        'rank' => $rank,
                        'points' => $points,
                        'period_key' => $previousMonthKey
                    ]);
                }

                return [
                    'success' => true,
                    'message' => '월간 초대 랭킹 어워드 처리 완료',
                    'data' => [
                        'month_key' => $previousMonthKey,
                        'awarded_users' => $awardedUsers
                    ]
                ];
            });
        } catch (\Exception $e) {
            Log::error('월간 초대 랭킹 어워드 처리 중 오류 발생', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return [
                'success' => false,
                'message' => '어워드 처리 중 오류 발생: ' . $e->getMessage(),
                'data' => null
            ];
        }
    }
}
