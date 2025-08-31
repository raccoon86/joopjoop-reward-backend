<?php

declare(strict_types=1);

namespace App\Services\Mission;

use App\Repositories\Mission\MissionRepository;
use App\Repositories\User\UserActivityStatusRepository;
use App\Repositories\UserRepository;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;

class MissionTimerService
{
    /**
     * @var MissionNotificationService
     */
    protected MissionNotificationService $notificationService;

    /**
     * @var UserActivityStatusRepository
     */
    protected UserActivityStatusRepository $userActivityStatusRepository;

    /**
     * @var UserRepository
     */
    protected UserRepository $userRepository;

    /**
     * @var MissionRepository
     */
    protected MissionRepository $missionRepository;

    /**
     * 미션 타이머 간격 (분)
     */
    protected const MISSION_TIMER_INTERVAL = 60; // 1시간(60분)

    /**
     * MissionTimerService 생성자
     *
     * @param MissionNotificationService $notificationService
     */
    public function __construct(
        MissionNotificationService $notificationService,
        UserActivityStatusRepository $userActivityStatusRepository,
        UserRepository $userRepository,
        MissionRepository $missionRepository
    ) {
        $this->notificationService = $notificationService;
        $this->userActivityStatusRepository = $userActivityStatusRepository;
        $this->userRepository = $userRepository;
        $this->missionRepository = $missionRepository;
    }

    /**
     * 미션 타이머를 체크하고 미션 수행 가능 알림을 보냅니다.
     *
     * @return array 알림 전송 결과
     */
    public function checkAndNotify(): array
    {
        try {
            Log::info('미션 타이머 체크 시작');

            // 마지막 미션 수행 시간으로부터 1시간이 지난 사용자들 찾기
            $missionAvailableUsers = $this->getUsersWithAvailableMissions();

            if ($missionAvailableUsers->isEmpty()) {
                Log::info('미션 수행 가능한 사용자가 없습니다.');
                return [
                    'success' => true,
                    'message' => '미션 수행 가능한 사용자가 없습니다.',
                    'users_count' => 0
                ];
            }

            Log::info('미션 수행 가능 사용자 발견', [
                'users_count' => $missionAvailableUsers->count()
            ]);

            // 개별 사용자에게 알림 전송
            $results = [];
            foreach ($missionAvailableUsers as $missionAvailableUser) {
                $user = $this->userRepository->find($missionAvailableUser->user_id);
                $getMissionShop = $this->missionRepository->getCompletedMissionShopIds($missionAvailableUser->user_id);
                if(!$user) {
                    Log::error('사용자 조회 실패', [
                        'user_id' => $missionAvailableUser->user_id
                    ]);
                    continue;
                }
                if(empty($getMissionShop)) continue;
                $result = $this->notificationService->sendMissionAvailableNotificationToUser($user);
                $results[] = [
                    'user_id' => $user->id,
                    'success' => $result['success'] ?? false
                ];
                $this->userActivityStatusRepository->updateMissionAvailability($missionAvailableUser->user_id, true);
            }

            return [
                'success' => true,
                'users_count' => $missionAvailableUsers->count(),
                'results' => $results
            ];
        } catch (\Throwable $e) {
            Log::error('미션 타이머 체크 실패', [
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
     * 미션 수행 가능한 사용자들을 조회합니다.
     *
     * @return Collection 사용자 컬렉션
     */
    protected function getUsersWithAvailableMissions(): Collection
    {
        // 캐시에서 마지막 미션 시간 조회
        return $this->userActivityStatusRepository->getUsersWithAvailableMissions();
    }
}
