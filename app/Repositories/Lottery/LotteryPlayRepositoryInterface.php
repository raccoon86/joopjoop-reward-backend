<?php

namespace App\Repositories\Lottery;

use App\Models\LotteryPlay;

interface LotteryPlayRepositoryInterface
{
    public function create(array $attributes): LotteryPlay;
}
