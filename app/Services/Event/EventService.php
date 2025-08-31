<?php

declare(strict_types=1);

namespace App\Services\Event;

use App\Models\Notification;
use App\Repositories\Event\EventRepository;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\ModelNotFoundException;

class EventService
{
    public function __construct(
        private readonly EventRepository $eventRepository
    ) {
    }

    public function getEventList(int $perPage, int $page): LengthAwarePaginator
    {
        $query = $this->eventRepository->getEventList();
        return $this->eventRepository->paginateEvents($query, $perPage, $page);
    }

    public function getEventDetail(int $id): Notification
    {
        $event = $this->eventRepository->findEventById($id);

        if (!$event) {
            throw new ModelNotFoundException('이벤트를 찾을 수 없습니다.');
        }

        return $event;
    }
}
