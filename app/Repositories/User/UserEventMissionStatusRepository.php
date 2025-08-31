<?php

namespace App\Repositories\User;

use App\Models\UserEventMissionStatus;

class UserEventMissionStatusRepository
{
    public function createOrUpdate(array $data): UserEventMissionStatus
    {
        return UserEventMissionStatus::updateOrCreate(
            [
                'user_id' => $data['user_id'],
                'event_mission_type' => $data['event_mission_type']
            ],
            $data
        );
    }

    public function updateStatus(int $userId, string $eventType, string $status, array $additionalData = []): ?UserEventMissionStatus
    {
        $data = array_merge(['status' => $status], $additionalData);

        UserEventMissionStatus::where('user_id', $userId)
            ->where('event_mission_type', $eventType)
            ->update($data);

        return $this->getEventStatus($userId, $eventType);
    }

    public function getEventStatus(int $userId, string $eventType): ?UserEventMissionStatus
    {
        return UserEventMissionStatus::where('user_id', $userId)
            ->where('event_mission_type', $eventType)
            ->first();
    }
}
