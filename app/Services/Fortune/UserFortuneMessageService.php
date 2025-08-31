<?php

namespace App\Services\Fortune;

use App\Http\Resources\Api\Fortune\DetailUserFortuneMessageResource;
use App\Repositories\Fortune\UserFortuneMessageRepository;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Pagination\LengthAwarePaginator;

class UserFortuneMessageService
{
    protected UserFortuneMessageRepository $userFortuneMessageRepository;

    public function __construct(UserFortuneMessageRepository $userFortuneMessageRepository)
    {
        $this->userFortuneMessageRepository = $userFortuneMessageRepository;
    }

    public function getUserFortuneMessages(int $userId, int $perPage, int $page): LengthAwarePaginator
    {
        $userFortuneMessages = $this->userFortuneMessageRepository->getUserFortuneMessages($userId, $perPage, $page);

        return $userFortuneMessages;
    }

    public function getUserFortuneMessageById(int $id): JsonResource
    {
        return new DetailUserFortuneMessageResource($this->userFortuneMessageRepository->getUserFortuneMessageById($id));
    }
}
