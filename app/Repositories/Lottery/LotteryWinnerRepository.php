<?php

namespace App\Repositories\Lottery;

use App\Models\LotteryWinner;
use Illuminate\Pagination\LengthAwarePaginator;

class LotteryWinnerRepository implements LotteryWinnerRepositoryInterface
{
    public function listWinners(?int $rank, int $page, int $limit): LengthAwarePaginator
    {
        $query = LotteryWinner::query()->with('user')
            ->when($rank !== null, fn($q) => $q->where('rank', $rank))
            ->orderByDesc('id');
        return $query->paginate($limit, ['*'], 'page', $page);
    }

    public function create(array $attributes): void
    {
        LotteryWinner::create($attributes);
    }
}
