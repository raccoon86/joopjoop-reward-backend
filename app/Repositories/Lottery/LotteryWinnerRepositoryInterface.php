<?php

namespace App\Repositories\Lottery;

use Illuminate\Pagination\LengthAwarePaginator;

interface LotteryWinnerRepositoryInterface
{
    public function listWinners(?int $rank, int $page, int $limit): LengthAwarePaginator;
    public function create(array $attributes): void;
}
