<?php

namespace App\Repositories\Lottery;

use App\Models\LotterySession;

class LotterySessionRepository implements LotterySessionRepositoryInterface
{
    public function findUncommittedByUser(int $userId): ?LotterySession
    {
        return LotterySession::query()
            ->where('user_id', $userId)
            ->whereNull('committed_at')
            ->latest('id')
            ->first();
    }

    public function create(array $attributes): LotterySession
    {
        return LotterySession::create($attributes);
    }

    public function findForUpdate(int $id): ?LotterySession
    {
        return LotterySession::lockForUpdate()->find($id);
    }

    public function markCommitted(LotterySession $session): void
    {
        $session->committed_at = now();
        $session->save();
    }
}
