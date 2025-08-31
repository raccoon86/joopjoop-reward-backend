<?php

namespace App\Repositories\Fortune;

use App\Models\UserFortuneMessage;
use Illuminate\Pagination\LengthAwarePaginator;
use function App\Repositories\now;

class UserFortuneMessageRepository
{
    public function create(array $data): UserFortuneMessage
    {
        return UserFortuneMessage::create($data);
    }

    public function getUserFortuneMessages(int $userId, int $perPage, int $page ): LengthAwarePaginator
    {
        return UserFortuneMessage::where('user_id', $userId)->orderBy('created_at', 'desc')->paginate($perPage, ['*'], 'page', $page);
    }

    public function getUserFortuneMessageById(int $id) : UserFortuneMessage
    {
        return UserFortuneMessage::find($id);
    }

    public function checkTodayFortuneCookieMessage(int $id): bool
    {
        return UserFortuneMessage::where('user_id', $id)
            ->whereDate('created_at', now())
            ->exists();
    }

    public function getTodayFortuneMessage(int $id): UserFortuneMessage
    {
        return UserFortuneMessage::where('user_id', $id)
            ->whereDate('created_at', now())
            ->first();
    }
}
