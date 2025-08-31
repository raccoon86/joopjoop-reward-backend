<?php

declare(strict_types=1);

namespace App\Services\Mission;

use App\Models\User;
use App\Models\DeviceToken;
use App\Facades\Fcm;
use App\Services\Fcm\NotificationService;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Collection;

class MissionNotificationService
{
    /**
     * @var NotificationService
     */
    protected NotificationService $notificationService;

    /**
     * MissionNotificationService 생성자
     *
     * @param NotificationService $notificationService
     */
    public function __construct(NotificationService $notificationService)
    {
        $this->notificationService = $notificationService;
    }

    /**
     * 미션 수행 가능 알림을 보냅니다.
     *
     * @return array 알림 전송 결과
     */
    public function sendMissionAvailableNotifications(): array
    {
        try {
            // 활성 상태의 사용자만 조회
            $users = User::where('is_active', true)
                        ->where('is_dormant', false)
                        ->get();

            Log::info('미션 수행 가능 알림 전송 시작', [
                'users_count' => $users->count()
            ]);

            $results = $this->notificationService->sendToUsers(
                $users,
                '새로운 미션이 도착했어요! 🎯',
                '미션을 완료하고 포인트를 획득하세요!',
                [
                    'type' => 'mission_available',
                    'time' => now()->toIso8601String(),
                    'action' => 'open_mission'
                ]
            );

            Log::info('미션 수행 가능 알림 전송 완료', [
                'success_count' => $results['success_count'] ?? 0,
                'failed_count' => $results['failed_count'] ?? 0
            ]);

            return $results;
        } catch (\Throwable $e) {
            Log::error('미션 수행 가능 알림 전송 실패', [
                'error' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine()
            ]);

            return [
                'success' => false,
                'error' => $e->getMessage()
            ];
        }
    }

    /**
     * 특정 사용자에게 미션 수행 가능 알림을 보냅니다.
     *
     * @param User $user 알림을 받을 사용자
     * @return array 알림 전송 결과
     */
    public function sendMissionAvailableNotificationToUser(User $user): array
    {
        try {
            Log::info('사용자 미션 수행 가능 알림 전송', context: [
                'user_id' => $user->id
            ]);

            $result = $this->notificationService->sendToUser(
                $user,
                '사이클 미션이 도착했어요! 🎯',
                '미션을 완료하고 포인트를 획득하세요!',
                [
                    'type' => 'mission_available',
                    'time' => now()->toIso8601String(),
                    'action' => 'open_mission',
                    'channel_id' => 'mission'
                ],
                [
                    'channel_id' => 'mission'
                ]
            );

            Log::info('사용자 미션 수행 가능 알림 전송 완료', [
                'user_id' => $user->id,
                'success' => $result['success'] ?? false
            ]);

            return $result;
        } catch (\Throwable $e) {
            Log::error('사용자 미션 수행 가능 알림 전송 실패', [
                'user_id' => $user->id,
                'error' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine()
            ]);

            return [
                'success' => false,
                'error' => $e->getMessage()
            ];
        }
    }

    /**
     * 특정 토픽으로 미션 수행 가능 알림을 보냅니다.
     *
     * @param string $topic 토픽 이름 (예: 'all_users')
     * @return array 알림 전송 결과
     */
    public function sendMissionAvailableNotificationToTopic(string $topic = 'all_users'): array
    {
        try {
            Log::info('토픽 미션 수행 가능 알림 전송', [
                'topic' => $topic
            ]);

            $result = $this->notificationService->sendToTopic(
                $topic,
                '새로운 미션이 도착했어요! 🎯',
                '미션을 완료하고 포인트를 획득하세요!',
                [
                    'type' => 'mission_available',
                    'time' => now()->toIso8601String(),
                    'action' => 'open_mission'
                ]
            );

            Log::info('토픽 미션 수행 가능 알림 전송 완료', [
                'topic' => $topic,
                'success' => $result['success'] ?? false
            ]);

            return $result;
        } catch (\Throwable $e) {
            Log::error('토픽 미션 수행 가능 알림 전송 실패', [
                'topic' => $topic,
                'error' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine()
            ]);

            return [
                'success' => false,
                'error' => $e->getMessage()
            ];
        }
    }
}
