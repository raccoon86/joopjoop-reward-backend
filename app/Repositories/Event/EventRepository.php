<?php

declare(strict_types=1);

namespace App\Repositories\Event;

use App\Models\Notification;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

class EventRepository
{
    public function __construct(
        private readonly Notification $notification
    ) {
    }

    public function getEventList(): Builder
    {
        return $this->notification
            ->where('notification_type_id', 5)
            ->latest();
    }

    public function paginateEvents(Builder $query, int $perPage, int $page): LengthAwarePaginator
    {
        return $query->paginate($perPage, ['*'], 'page', $page);
    }

    public function findEventById(int $id): ?Notification
    {
        return $this->notification
            ->where('notification_type_id', 5)
            ->find($id);
    }
}
