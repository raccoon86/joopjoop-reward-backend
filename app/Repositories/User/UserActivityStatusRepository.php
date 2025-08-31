<?php

declare(strict_types=1);

namespace App\Repositories\User;

use App\Models\UserActivityStatus;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use function App\Repositories\now;

class UserActivityStatusRepository
{
    /**
     * 사용자 활동 상태를 생성하거나 업데이트합니다.
     *
     * @param int $userId 사용자 ID
     * @param array $data 업데이트할 데이터
     * @return UserActivityStatus
     */
    public function updateOrCreate(int $userId, array $data): UserActivityStatus
    {
        return UserActivityStatus::updateOrCreate(
            ['user_id' => $userId],
            $data
        );
    }

    /**
     * 사용자 ID로 활동 상태를 조회합니다.
     *
     * @param int $userId 사용자 ID
     * @return UserActivityStatus|null
     */
    public function findByUserId(int $userId): ?UserActivityStatus
    {
        return UserActivityStatus::where('user_id', $userId)->first();
    }

    /**
     * 미션 수행 가능 상태를 업데이트합니다.
     *
     * @param int $userId 사용자 ID
     * @param bool $isAvailable 미션 수행 가능 여부
     * @return UserActivityStatus
     */
    public function updateMissionAvailability(int $userId, bool $isAvailable): UserActivityStatus
    {
        return $this->updateOrCreate($userId, [
            'is_mission_available' => $isAvailable,
            'last_mission_available_at' => now(),
        ]);
    }

    /**
     * 퀴즈 수행 가능 상태를 업데이트합니다.
     *
     * @param int $userId 사용자 ID
     * @param bool $isAvailable 퀴즈 수행 가능 여부
     * @return UserActivityStatus
     */
    public function updateQuizAvailability(int $userId, bool $isAvailable): UserActivityStatus
    {
        return $this->updateOrCreate($userId, [
            'is_quiz_available' => $isAvailable,
            'last_quiz_available_at' => now(),
        ]);
    }

    /**
     * 미션 수행 가능한 사용자들을 조회합니다.
     *
     * @param int $hours 경과 시간(시간)
     * @return Collection
     */
    public function getUsersWithAvailableMissions(int $hours = 1): Collection
    {
        return UserActivityStatus::where('is_mission_available', false)
            ->where('last_mission_available_at', '<', now()->subHours($hours))
            ->get();
    }

    /**
     * 퀴즈 수행 가능한 사용자들을 조회합니다.
     *
     * @param int $minutes 경과 분
     * @return Collection
     */
    public function getUsersWithNotAvailableQuizzes(int $minutes = 5): Collection
    {
        return UserActivityStatus::where('is_quiz_available', false)
            ->where('last_quiz_available_at', '<', now()->subMinutes($minutes))
            ->get();
    }

    /**
     * 사용자의 미션 수행 가능 여부를 확인합니다.
     *
     * @param int $userId 사용자 ID
     * @param int $hours 경과 시간(시간)
     * @return bool
     */
    public function isMissionAvailable(int $userId, int $hours = 1): bool
    {
        $status = $this->findByUserId($userId);

        if (!$status) {
            return true;
        }

        if (!$status->is_mission_available) {
            return false;
        }

        if (!$status->last_mission_available_at) {
            return true;
        }

        return Carbon::parse($status->last_mission_available_at)->addHours($hours)->isPast();
    }

    /**
     * 사용자의 퀴즈 수행 가능 여부를 확인합니다.
     *
     * @param int $userId 사용자 ID
     * @param int $hours 경과 시간(시간)
     * @return bool
     */
    public function isQuizAvailable(int $userId, int $hours = 24): bool
    {
        $status = $this->findByUserId($userId);

        if (!$status) {
            return true;
        }

        if (!$status->is_quiz_available) {
            return false;
        }

        if (!$status->last_quiz_available_at) {
            return true;
        }

        return Carbon::parse($status->last_quiz_available_at)->addHours($hours)->isPast();
    }
}
