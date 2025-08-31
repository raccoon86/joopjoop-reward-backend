<?php

namespace App\Services\Notification;

use App\Models\User;
use App\Repositories\UserRepository;
use App\Services\Fcm\NotificationService;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;
use function App\Services\now;

class UserNotificationService
{
    /**
     * 알림 서비스
     *
     * @var \App\Services\Notification\NotificationService
     */
    protected NotificationService $notificationService;
    protected UserRepository $userRepository;
    /**
     * 생성자
     *
     * @param \App\Services\Notification\NotificationService $notificationService
     */
    public function __construct(NotificationService $notificationService, UserRepository $userRepository)
    {
        $this->notificationService = $notificationService;
        $this->userRepository = $userRepository;
    }

    /**
     * 랭킹 상승 알림 전송
     *
     * @param User $user 사용자
     * @param int $rankChange 랭킹 변화량 (양수)
     * @param string $rankingType 랭킹 유형 (weekly, monthly)
     * @param int $currentRank 현재 랭킹
     * @return array 알림 전송 결과
     */
    public function sendRankingIncreaseNotification(User $user, int $rankChange, string $rankingType, int $currentRank): array
    {
        $periodText = $rankingType === 'weekly' ? '주간' : '월간';

        return $this->notificationService->sendToUser(
            $user,
            '🏆 줍줍력 랭킹이 상승했어요!',
            "{$periodText} 줍줍력 랭킹이 {$rankChange}단계 상승했습니다! 현재 {$currentRank}위입니다.",
            [
                'type' => 'ranking_increase',
                'time' => now()->toIso8601String(),
                'action' => 'open_ranking',
                'ranking_type' => $rankingType,
                'rank_change' => $rankChange,
                'current_rank' => $currentRank
            ],
            [
                'channel_id' => 'ranking'
            ]
        );
    }

    /**
     * 랭킹 하락 알림 전송
     *
     * @param User $user 사용자
     * @param int $rankChange 랭킹 변화량 (양수로 변환된 절대값)
     * @param string $rankingType 랭킹 유형 (weekly, monthly)
     * @param int $currentRank 현재 랭킹
     * @return array 알림 전송 결과
     */
    public function sendRankingDecreaseNotification(User $user, int $rankChange, string $rankingType, int $currentRank): array
    {
        $periodText = $rankingType === 'weekly' ? '주간' : '월간';

        return $this->notificationService->sendToUser(
            $user,
            '⚠️ 줍줍력 랭킹이 하락했어요!',
            "{$periodText} 줍줍력 랭킹이 {$rankChange}단계 하락했습니다. 현재 {$currentRank}위입니다. 더 많은 친구를 초대해보세요!",
            [
                'type' => 'ranking_decrease',
                'time' => now()->toIso8601String(),
                'action' => 'open_ranking',
                'ranking_type' => $rankingType,
                'rank_change' => $rankChange,
                'current_rank' => $currentRank
            ],
            [
                'channel_id' => 'ranking'
            ]
        );
    }

    /**
     * 모든 사용자에게 주간 랭킹 어워드 발표 알림 발송
     *
     * @param int $weekNumber 주차 번호
     * @return array 발송 결과
     */
    public function sendAllUsersWeeklyRankingAwardsAnnouncement(int $weekNumber): array
    {
        Log::info('모든 사용자에게 주간 랭킹 어워드 발표 알림 발송 시작', [
            'week_number' => $weekNumber
        ]);

        try {
            // 모든 활성 사용자 조회
            $users = $this->userRepository->getAllActiveUsers();

            if ($users->isEmpty()) {
                Log::warning('활성 사용자가 없습니다');
                return [
                    'success' => false,
                    'message' => '활성 사용자가 없습니다',
                    'data' => null
                ];
            }

            $sentCount = 0;
            $failedCount = 0;
            $year = now()->year;

            foreach ($users as $user) {
                // 디바이스 토큰이 없는 사용자는 건너뜀
                if ($user->activeDeviceTokens()->count() === 0) {
                    continue;
                }

                $title = '🎉 주간 줍줍력 랭킹 어워드 발표';
                $body = "제 {$year}년 {$weekNumber}주차 줍줍력 랭킹 어워드가 발표되었습니다! 지금 확인해보세요.";
                $data = [
                    'type' => 'weekly_ranking_award_announcement',
                    'time' => now()->toIso8601String(),
                    'action' => 'ranking_award',
                ];


                $options = [
                    'channel_id' => 'ranking'
                ];

                try {
                    $result = $this->notificationService->sendToUser($user, $title, $body, $data, $options);

                    if ($result && ($result['success'] ?? false)) {
                        $sentCount++;
                    } else {
                        $failedCount++;
                    }
                } catch (\Exception $e) {
                    $failedCount++;
                    Log::error('주간 랭킹 어워드 발표 개별 알림 전송 중 오류', [
                        'user_id' => $user->id,
                        'error' => $e->getMessage()
                    ]);
                }
            }

            Log::info('주간 랭킹 어워드 발표 알림 발송 완료', [
                'total_users' => $users->count(),
                'sent_count' => $sentCount,
                'failed_count' => $failedCount
            ]);

            return [
                'success' => true,
                'message' => '주간 랭킹 어워드 발표 알림 발송 완료',
                'data' => [
                    'week_number' => $weekNumber,
                    'sent_count' => $sentCount,
                    'failed_count' => $failedCount
                ]
            ];
        } catch (\Exception $e) {
            Log::error('주간 랭킹 어워드 발표 알림 발송 중 오류 발생', [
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
     * 특정 사용자에게 주간 랭킹 어워드 수상 알림 발송
     *
     * @param User $user 사용자
     * @param int $rank 순위
     * @param int $points 지급된 포인트
     * @param int $weekNumber 주차 번호
     * @return array 발송 결과
     */
    public function sendWeeklyRankingAwardNotification(User $user, int $rank, int $points, int $weekNumber): array
    {
        Log::debug('주간 랭킹 어워드 수상 알림 발송 시작', [
            'user_id' => $user->id,
            'rank' => $rank,
            'points' => $points,
            'week_number' => $weekNumber
        ]);

        $year = now()->year;

        try {
            $title = '🏆 주간 줍줍력 랭킹 어워드 수상';
            $body = "축하합니다! 제 {$year}년 {$weekNumber}주차 줍줍력 랭킹 {$rank}위를 달성하여 {$points}P를 획득했습니다.";
            $data = [
                'type' => 'weekly_ranking_award_announcement',
                'time' => now()->toIso8601String(),
                'action' => 'ranking_award',
            ];

            $result = $this->notificationService->sendToUser($user, $title, $body, $data);

            if ($result && ($result['success'] ?? false)) {
                Log::info('주간 랭킹 어워드 수상 알림 발송 성공', [
                    'user_id' => $user->id,
                    'rank' => $rank
                ]);
            } else {
                Log::warning('주간 랭킹 어워드 수상 알림 발송 실패', [
                    'user_id' => $user->id,
                    'result' => $result
                ]);
            }

            return $result;
        } catch (\Exception $e) {
            Log::error('주간 랭킹 어워드 수상 알림 발송 중 오류 발생', [
                'user_id' => $user->id,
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
     * 월간 랭킹 어워드 수상 알림 발송
     *
     * @param User $user 사용자
     * @param int $rank 순위
     * @param int $points 지급된 포인트
     * @param string $monthKey 월 키 (YYYY-MM)
     * @return array 발송 결과
     */
    public function sendMonthlyRankingAwardNotification(User $user, int $rank, int $points, string $monthKey): array
    {
        Log::debug('월간 랭킹 어워드 수상 알림 발송 시작', [
            'user_id' => $user->id,
            'rank' => $rank,
            'points' => $points,
            'month_key' => $monthKey
        ]);

        try {
            $monthKey = Carbon::parse($monthKey)->format('Y년 m월');
            $title = '🏆 월간 줍줍력 랭킹 어워드 수상';
            $body = "축하합니다! {$monthKey}줍줍력 랭킹 {$rank}위를 달성하여 {$points}P를 획득했습니다.";
            $data = [
                'type' => 'monthly_ranking_award',
                'time' => now()->toIso8601String(),
                'action' => 'open_ranking',
                'ranking_type' => 'monthly',
                'rank' => $rank,
                'points' => $points,
                'month_key' => $monthKey
            ];

            $result = $this->notificationService->sendToUser($user, $title, $body, $data);

            if ($result && ($result['success'] ?? false)) {
                Log::info('월간 랭킹 어워드 수상 알림 발송 성공', [
                    'user_id' => $user->id,
                    'rank' => $rank
                ]);
            } else {
                Log::warning('월간 랭킹 어워드 수상 알림 발송 실패', [
                    'user_id' => $user->id,
                    'result' => $result
                ]);
            }

            return $result;
        } catch (\Exception $e) {
            Log::error('월간 랭킹 어워드 수상 알림 발송 중 오류 발생', [
                'user_id' => $user->id,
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
     * 모든 사용자에게 월간 랭킹 어워드 발표 알림 발송
     *
     * @param string $monthKey 월 키 (YYYY-MM)
     * @return array 발송 결과
     */
    public function sendAllUsersMonthlyRankingAwardsAnnouncement(string $monthKey): array
    {
        Log::info('모든 사용자에게 월간 랭킹 어워드 발표 알림 발송 시작', [
            'month_key' => $monthKey
        ]);

        try {
            // 모든 활성 사용자 조회
            $users = $this->userRepository->getAllActiveUsers();

            if ($users->isEmpty()) {
                Log::warning('활성 사용자가 없습니다');
                return [
                    'success' => false,
                    'message' => '활성 사용자가 없습니다',
                    'data' => null
                ];
            }

            $sentCount = 0;
            $failedCount = 0;

            foreach ($users as $user) {
                // 디바이스 토큰이 없는 사용자는 건너뜀
                if ($user->activeDeviceTokens()->count() === 0) {
                    continue;
                }

                $monthKey = now()->format('Y년 m월');
                $title = '🎉 월간 줍줍력 랭킹 어워드 발표';
                $body = "{$monthKey}월 줍줍력 랭킹 어워드가 발표되었습니다! 지금 확인해보세요.";
                $data = [
                    'type' => 'monthly_ranking_award_announcement',
                    'time' => now()->toIso8601String(),
                    'action' => 'open_ranking',
                    'ranking_type' => 'monthly',
                    'month_key' => $monthKey
                ];

                $options = [
                    'channel_id' => 'ranking'
                ];

                try {
                    $result = $this->notificationService->sendToUser($user, $title, $body, $data, $options);

                    if ($result && ($result['success'] ?? false)) {
                        $sentCount++;
                    } else {
                        $failedCount++;
                    }
                } catch (\Exception $e) {
                    $failedCount++;
                    Log::error('월간 랭킹 어워드 발표 개별 알림 전송 중 오류', [
                        'user_id' => $user->id,
                        'error' => $e->getMessage()
                    ]);
                }
            }

            Log::info('월간 랭킹 어워드 발표 알림 발송 완료', [
                'total_users' => $users->count(),
                'sent_count' => $sentCount,
                'failed_count' => $failedCount
            ]);

            return [
                'success' => true,
                'message' => '월간 랭킹 어워드 발표 알림 발송 완료',
                'data' => [
                    'month_key' => $monthKey,
                    'sent_count' => $sentCount,
                    'failed_count' => $failedCount
                ]
            ];
        } catch (\Exception $e) {
            Log::error('월간 랭킹 어워드 발표 알림 발송 중 오류 발생', [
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
}
