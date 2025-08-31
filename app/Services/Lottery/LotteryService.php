<?php

namespace App\Services\Lottery;

use App\Models\LotteryReward;
use App\Models\User;
use App\Repositories\Lottery\LotteryPlayRepositoryInterface;
use App\Repositories\Lottery\LotterySessionRepositoryInterface;
use App\Repositories\Lottery\LotteryWinnerRepositoryInterface;
use Exception;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class LotteryService
{
    // 12지신 목록
    private const ZODIAC = [
        1,2,3,4,5,6,7,8,9,10,11,12
    ];

    // 참가비
    private const ENTRY_FEE = 5;

    // 꽝 보상
    private const MISS_REWARD = 1;

    public function __construct(
        private LotterySessionRepositoryInterface $sessionRepo,
        private LotteryPlayRepositoryInterface $playRepo,
        private LotteryWinnerRepositoryInterface $winnerRepo,
    ) {}

    /**
     * 1단계: 결과 생성(미리보기)
     */
    public function play(User $user): array
    {
        $existing = $this->sessionRepo->findUncommittedByUser($user->id);
        if ($existing) {
            return [
                'session_id' => $existing->id,
                'is_win' => (bool)$existing->is_win,
                'zones' => [
                    'first' => (int)$existing->animal_first,
                    'second' => (int)$existing->animal_second,
                    'third' => (int)$existing->reward_amount,
                ],
            ];
        }

        $first = self::ZODIAC[array_rand(self::ZODIAC)];
        if (random_int(1, 10) <= 6) {
            $second = $first; $isWin = true;
        } else {
            $pool = array_values(array_diff(self::ZODIAC, [$first]));
            $second = $pool[array_rand($pool)]; $isWin = false;
        }

        $rewardAmount = $isWin ? ($this->drawWeightedReward()?->amount ?? 0) : self::MISS_REWARD;

        $session = $this->sessionRepo->create([
            'user_id' => $user->id,
            'animal_first' => $first,
            'animal_second' => $second,
            'reward_amount' => $rewardAmount,
            'is_win' => $isWin,
        ]);

        return [
            'session_id' => $session->id,
            'is_win' => $isWin,
            'zones' => [
                'first' => $first,
                'second' => $second,
                'third' => $rewardAmount,
            ],
        ];
    }

    /**
     * 2단계: 결과 확정(커밋)
     */
    public function result(User $user, int $sessionId): array
    {
        return DB::transaction(function () use ($user, $sessionId) {
            $session = $this->sessionRepo->findForUpdate($sessionId);
            if (!$session || $session->user_id !== $user->id) {
                throw new Exception('세션을 찾을 수 없습니다.');
            }
            if ($session->isCommitted()) {
                throw new Exception('이미 확정된 세션입니다.');
            }

            $currency = $user->currency()->lockForUpdate()->firstOrCreate(['user_id' => $user->id]);
            if (($currency->points ?? 0) < self::ENTRY_FEE) {
                throw new Exception('포인트가 부족합니다.');
            }
            $currency->points = max(0, (int)$currency->points - self::ENTRY_FEE);
            $currency->save();

            $isWin = (bool)$session->is_win;
            $rewardAmount = (int)$session->reward_amount;
            $pointsChange = -self::ENTRY_FEE;

            if ($isWin) { $currency->points += $rewardAmount; $currency->save(); $pointsChange += $rewardAmount; }
            else { $currency->points += self::MISS_REWARD; $currency->save(); $pointsChange += self::MISS_REWARD; }

            $play = $this->playRepo->create([
                'user_id' => $user->id,
                'animal_first' => $session->animal_first,
                'animal_second' => $session->animal_second,
                'reward_amount' => $rewardAmount,
                'is_win' => $isWin,
                'points_change' => $pointsChange,
            ]);

            if ($isWin && $rewardAmount > 0) {
                $rank = $this->computeRankForAmount($rewardAmount);
                if ($rank !== null && $rank <= 5) {
                    $this->winnerRepo->create([
                        'user_id' => $user->id,
                        'play_id' => $play->id,
                        'amount' => $rewardAmount,
                        'rank' => $rank,
                    ]);
                }
            }

            $this->sessionRepo->markCommitted($session);

            return [
                'is_win' => $isWin,
                'zones' => [
                    'first' => (int)$session->animal_first,
                    'second' => (int)$session->animal_second,
                    'third' => $rewardAmount,
                ],
                'user' => [ 'user_id' => $user->id, 'currency' => $currency->points ],
            ];
        });
    }

    /** 위너 목록 조회 */
    public function listWinners(?int $rank, int $page, int $limit = 50): LengthAwarePaginator
    {
        return $this->winnerRepo->listWinners($rank, $page, $limit);
    }

    private function drawWeightedReward(): ?LotteryReward
    {
        $rewards = LotteryReward::all(['id','amount','weight']);
        if ($rewards->isEmpty()) { return null; }
        $total = $rewards->sum('weight');
        $rand = random_int(1, (int)$total);
        $acc = 0;
        foreach ($rewards as $r) { $acc += (int)$r->weight; if ($rand <= $acc) { return $r; } }
        return $rewards->first();
    }

    private function computeRankForAmount(int $amount): ?int
    {
        $amounts = LotteryReward::query()->orderByDesc('amount')->pluck('amount')->unique()->values();
        $index = $amounts->search($amount);
        if ($index === false) { return null; }
        return $index + 1;
    }
}
