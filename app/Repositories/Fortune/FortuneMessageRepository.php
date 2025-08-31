<?php

namespace App\Repositories\Fortune;

use App\Models\FortuneMessage;
use App\Models\UserFortuneMessage;
use Illuminate\Support\Facades\Auth;

class FortuneMessageRepository
{
    public function getRandomMessage(): ?FortuneMessage
    {
        $userId = Auth::id();
        $userMessages = UserFortuneMessage::where('user_id', $userId)->pluck('fortune_message_id');
        $message = FortuneMessage::whereNotIn('id', $userMessages)->inRandomOrder()->first();

        if (empty($message)) {
            return null; // 사용할 수 있는 메시지가 없을 경우
        }

        return $message; // 랜덤 메시지 반환
    }
}
