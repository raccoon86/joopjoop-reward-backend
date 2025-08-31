<?php

namespace App\Services\Notification;

use App\Models\NotificationType;
use App\Repositories\Notification\NotificationTypeRepository;
use Illuminate\Pagination\LengthAwarePaginator;

class NotificationTypeService
{
    protected NotificationTypeRepository $notificationTypeRepository;

    public function __construct(NotificationTypeRepository $notificationTypeRepository)
    {
        $this->notificationTypeRepository = $notificationTypeRepository;
    }

    public function getAllNotificationTypes(int $perPage, int $page): LengthAwarePaginator
    {
        return $this->notificationTypeRepository->paginate($perPage, $page);
    }

    public function createNotificationType(array $data): NotificationType
    {
        return $this->notificationTypeRepository->create($data);
    }

    public function getNotificationTypeById(int $id): NotificationType
    {
        return $this->notificationTypeRepository->findOrFail($id);
    }

    public function updateNotificationType(int $id, array $data): NotificationType
    {
        $type = $this->getNotificationTypeById($id);
        $type->update($data);
        return $type;
    }

    public function deleteNotificationType(int $id): void
    {
        $type = $this->getNotificationTypeById($id);
        $type->delete();
    }
}
