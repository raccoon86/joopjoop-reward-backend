<?php

namespace App\Services\Notification;

use App\Models\Notification;
use App\Repositories\Notification\NotificationRepository;

class NotificationService
{
    protected NotificationRepository $notificationRepository;

    public function __construct(NotificationRepository $notificationRepository)
    {
        $this->notificationRepository = $notificationRepository;
    }

    public function getAllNotifications(int $perPage, int $page)
    {
        return $this->notificationRepository->allNotifications($perPage, $page);
    }

    public function all(int $perPage, int $page)
    {
        return $this->notificationRepository->all($perPage, $page);
    }

    public function getNotificationById(int $id): ?Notification
    {
        return $this->notificationRepository->find($id);
    }

    public function createNotification(array $data): Notification
    {
        return $this->notificationRepository->create($data);
    }

    public function updateNotification(Notification $notification, array $data): Notification
    {
        return $this->notificationRepository->update($notification, $data);
    }

    public function deleteNotification(Notification $notification): void
    {
        $this->notificationRepository->delete($notification);
    }
}
