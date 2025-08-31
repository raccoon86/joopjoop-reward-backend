<?php

namespace App\Repositories\Currency;

use App\Models\CurrencyLog;
use App\Models\Mission;
use App\Models\ShopContract;
use App\Models\User;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;

class CurrencyRepository
{
    public function rewardUserPoints(User $user, Mission $mission): void
    {
        // 사용자의 통화를 찾을 수 없는 경우
        if (!$user->currency) {
            throw new ModelNotFoundException('사용자의 통화를 찾을 수 없습니다.');
        }


        if ($mission->shop_id !== 0) {

            // 상점 제품을 찾습니다.
            $shopContract = ShopContract::where([['shop_id', $mission->shop_id], ['status', ShopContract::STATUS_ACTIVE]])->first();

            $missionType = $mission->missionType->name;

            // 상점 제품을 찾을 수 없는 경우
            if (!$shopContract) {
                $reward = 5;
            } else {
                // 미션 유형에 따라 보상을 계산합니다.
                $reward = $missionType === 'place' ? $shopContract->place_mission_reward : $shopContract->visit_mission_reward;
            }
            $description = $missionType === 'place' ? '저장 미션 완료 보상' : "방문 미션 완료 보상";
        } else {
            $reward = 5;
            $description = '비행기 미션 완료 보상';
        }
        if (!is_numeric($reward)) {
            throw new \Exception('유효하지 않은 보상입니다.');
        }

        // 트랜잭션 시작
        DB::beginTransaction();

        try {
            // 사용자의 통화를 증가시킵니다.
            $user->currency->increment('points', $reward);

            $mission->update(['reward' => $reward]);
            // 트랜잭션 완료
            DB::commit();
        } catch (\Exception $e) {
            // 트랜잭션 롤백
            DB::rollBack();
            throw $e;
        }

        $this->createCurrencyLog($user, $reward, $description);
    }

    public function createCurrencyLog(User $user, int $reward, string $description, $type = 0): void
    {
        if ($type == 0) {
            CurrencyLog::create([
                'user_id' => $user->id,
                'status' => 'earn',
                'type' => $type,
                'points' => $reward,
                'total_points' => $totalPoints ?? $user->currency->points,
                'description' => $description,
            ]);
        } else {
            CurrencyLog::create([
                'user_id' => $user->id,
                'status' => 'use',
                'type' => $type,
                'tickets' => $reward ?? 0,
                'total_tickets' => $totalPoints ?? $user->currency->tickets,
                'description' => $description,
            ]);
        }
    }

    public function updateUserPoints(User $user, int $points, string $description): void
    {
        $user->currency->increment('points', $points);
        $this->createCurrencyLog($user, $points, $description,  0);
    }

    public function updateUserTickets(User $user, int $tickets, string $description): void
    {
        $user->currency->increment('tickets', $tickets);
        $this->createCurrencyLog($user, $tickets, $description,  1);
    }

    public function getUserTickets(User $user): int
    {
        return $user->currency->tickets;
    }

    /**
     * 10000 이상의 포인트를 가진 사용자들의 포인트 합계를 반환합니다.
     */
    public function getHighPointUsersTotal(): int
    {
        return DB::table('currencies')
            ->join('users', 'currencies.user_id', '=', 'users.id')
            ->where('currencies.points', '>=', 10000)
            ->sum('currencies.points');
    }
}
