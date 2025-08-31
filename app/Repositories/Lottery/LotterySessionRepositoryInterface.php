<?php

namespace App\Repositories\Lottery;

use App\Models\LotterySession;

interface LotterySessionRepositoryInterface
{
    public function findUncommittedByUser(int $userId): ?LotterySession;
    public function create(array $attributes): LotterySession;
    public function findForUpdate(int $id): ?LotterySession;
    public function markCommitted(LotterySession $session): void;
}
