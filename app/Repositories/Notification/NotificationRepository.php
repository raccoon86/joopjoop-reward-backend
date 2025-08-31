<?php

namespace App\Repositories\Notification;

use App\Models\Notification;
use Illuminate\Pagination\LengthAwarePaginator;
use function App\Repositories\now;

class NotificationRepository
{
    public function all(int $perPage, int $page): LengthAwarePaginator
    {
        return Notification::orderBy('created_at', 'desc')->paginate($perPage, ['*'], 'page', $page);
    }

    public function allNotifications(int $perPage, int $page): LengthAwarePaginator
    {
        return Notification::whereNotIn('notification_type_id', [5])
            ->where('start_date', '<=', now())
            ->where('end_date', '>=', now())
            ->orderBy('start_date', 'desc')
            ->paginate($perPage, ['*'], 'page', $page);
    }

    public function find(int $id): ?Notification
    {
        return Notification::find($id);
    }

    public function create(array $data): Notification
    {
        return Notification::create($data);
    }

    public function update(Notification $notification, array $data): Notification
    {
        $notification->update($data);
        return $notification;
    }

    public function delete(Notification $notification): void
    {
        $notification->delete();
    }
}
