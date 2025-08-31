<?php

namespace App\Repositories\Lottery;

use App\Models\LotteryPlay;

class LotteryPlayRepository implements LotteryPlayRepositoryInterface
{
    public function create(array $attributes): LotteryPlay
    {
        return LotteryPlay::create($attributes);
    }
}
