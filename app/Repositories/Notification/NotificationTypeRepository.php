<?php

namespace App\Repositories\Notification;

use App\Models\NotificationType;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

class NotificationTypeRepository
{
    /**
     * 모든 공지사항 유형을 페이지네이션하여 가져옵니다.
     *
     * @param int $perPage
     * @param int $page
     * @return LengthAwarePaginator
     */
    public function paginate(int $perPage, int $page): LengthAwarePaginator
    {
        return NotificationType::paginate($perPage, ['*'], 'page', $page);
    }

    /**
     * 새로운 공지사항 유형을 생성합니다.
     *
     * @param array $data
     * @return NotificationType
     */
    public function create(array $data): NotificationType
    {
        return NotificationType::create($data);
    }

    /**
     * ID로 공지사항 유형을 찾습니다.
     *
     * @param int $id
     * @return NotificationType
     */
    public function findOrFail(int $id): NotificationType
    {
        return NotificationType::findOrFail($id);
    }

    /**
     * 공지사항 유형을 업데이트합니다.
     *
     * @param NotificationType $notificationType
     * @param array $data
     * @return NotificationType
     */
    public function update(NotificationType $notificationType, array $data): NotificationType
    {
        $notificationType->update($data);
        return $notificationType;
    }

    /**
     * 공지사항 유형을 삭제합니다.
     *
     * @param NotificationType $notificationType
     * @return void
     */
    public function delete(NotificationType $notificationType): void
    {
        $notificationType->delete();
    }
}

