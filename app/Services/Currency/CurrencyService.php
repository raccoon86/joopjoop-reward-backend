<?php

namespace App\Services\Currency;

use App\Models\Currency;
use App\Models\CurrencyLog;
use App\Models\User;
use App\Repositories\Currency\CurrencyRepository;
use Illuminate\Support\Facades\DB;

class CurrencyService
{
    protected CurrencyRepository $currencyRepository;

    public function __construct(CurrencyRepository $currencyRepository)
    {
        $this->currencyRepository = $currencyRepository;
    }
    /**
     * 포인트를 사용합니다.
     *
     * @param User $user 사용자
     * @param int $points 사용할 포인트
     * @param string $description 설명
     * @return void
     * @throws \Exception 포인트가 부족한 경우
     */
    public function usePoints(User $user, int $points, string $description = '포인트 사용'): void
    {
        $currency = Currency::where('user_id', $user->id)->firstOrFail();

        if ($currency->points < $points) {
            throw new \Exception('포인트가 부족합니다.');
        }

        $currency->decrement('points', $points);

        CurrencyLog::create([
            'user_id' => $user->id,
            'points' => $points,
            'total_points' => $currency->points,
            'status' => 'use',
            'description' => $description,
        ]);
    }

    /**
     * 티켓 수량을 조회합니다.
     *
     * @param User $user 사용자
     * @return int 보유 티켓 수
     */
    public function getTickets(User $user): int
    {
        $currency = Currency::where('user_id', $user->id)->first();
        return $currency->tickets;
    }

    /**
     * 티켓을 사용합니다.
     *
     * @param User $user 사용자
     * @param int $tickets 사용할 티켓 수
     * @param string $description 설명
     * @return void
     * @throws \Exception 티켓이 부족한 경우
     */
    public function useTickets(User $user, int $tickets, string $description = '티켓 사용'): void
    {
        $currency = Currency::where('user_id', $user->id)->firstOrFail();

        if ($currency->tickets < $tickets) {
            throw new \Exception('티켓이 부족합니다.');
        }

        $currency->decrement('tickets', $tickets);
    }

    /**
     * 포인트를 획득합니다.
     *
     * @param User $user 사용자
     * @param int $points 획득할 포인트
     * @param string $description 설명
     * @return void
     */
    public function earnPoints(User $user, int $points, string $description = '포인트 획득'): void
    {
        $currency = Currency::where('user_id', $user->id)->firstOrFail();
        $currency->increment('points', $points);

        CurrencyLog::create([
            'user_id' => $user->id,
            'points' => $points,
            'total_points' => $currency->points,
            'status' => 'earn',
            'description' => $description,
        ]);
    }

    public function getHighPointUsersTotal(): int
    {
        return $this->currencyRepository->getHighPointUsersTotal();
    }
}
