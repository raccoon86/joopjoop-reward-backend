<?php

declare(strict_types=1);

namespace App\Repositories\Raffle;

use App\Models\Raffle;
use App\Models\RaffleEntry;
use App\Models\RaffleWinner;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

class RaffleRepository
{
    /**
     * 모든 응모 이벤트 목록 조회
     *
     * @param array $filters
     * @param int $perPage
     * @return LengthAwarePaginator
     */
    public function getAllRaffles(array $filters = [], int $perPage = 10, int $page = 1): LengthAwarePaginator
    {
        $query = Raffle::with('voucher');

        // 상태 필터링
        if (isset($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        // 검색
        if (isset($filters['search'])) {
            $search = $filters['search'];
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                  ->orWhereHas('voucher', function ($vq) use ($search) {
                      $vq->where('name', 'like', "%{$search}%");
                  });
            });
        }

        // 정렬
        $query->orderBy('created_at', 'desc');

        return $query->paginate($perPage, ['*'], 'page', $page);
    }

    /**
     * 응모 이벤트 생성
     *
     * @param array $data
     * @return Raffle
     */
    public function createRaffle(array $data): Raffle
    {
        return Raffle::create($data);
    }

    /**
     * 응모 이벤트 정보 조회
     *
     * @param int $raffleId
     * @return Raffle|null
     */
    public function getRaffle(int $raffleId): ?Raffle
    {
        return Raffle::with(['voucher', 'entries.user', 'winners.user'])->find($raffleId);
    }

    public function getRaffleActiveByToDay(): Raffle
    {
        return Raffle::active()->first();
    }

    public function getRaffleEntryCountByMonth(int $month): int
    {
        return RaffleEntry::whereMonth('created_at', $month)->sum('entries_count');
    }

    /**
     * 응모 이벤트 정보 업데이트
     *
     * @param int $raffleId
     * @param array $data
     * @return Raffle|null
     */
    public function updateRaffle(int $raffleId, array $data): ?Raffle
    {
        $raffle = Raffle::find($raffleId);
        if ($raffle) {
            $raffle->update($data);
            return $raffle->fresh();
        }
        return null;
    }

    /**
     * 응모 이벤트 삭제
     *
     * @param int $raffleId
     * @return bool
     */
    public function deleteRaffle(int $raffleId): bool
    {
        $raffle = Raffle::find($raffleId);
        if ($raffle) {
            return $raffle->delete();
        }
        return false;
    }

    /**
     * 응모 이벤트 참여자 목록 조회
     *
     * @param int $raffleId
     * @param int $perPage
     * @return LengthAwarePaginator
     */
    public function getRaffleEntrants(int $raffleId, int $perPage = 10): LengthAwarePaginator
    {
        return RaffleEntry::where('raffle_id', $raffleId)
                         ->with('user:id,name,nickname,email,phone_number,profile_photo_url')
                         ->orderBy('entries_count', 'desc')
                         ->paginate($perPage);
    }

    /**
     * 응모 이벤트 당첨자 목록 조회
     *
     * @param int $raffleId
     * @param int $perPage
     * @return LengthAwarePaginator
     */
    public function getRaffleWinners(int $raffleId, int $perPage = 10): LengthAwarePaginator
    {
        return RaffleWinner::where('raffle_id', $raffleId)
                          ->with('user:id,name,nickname,email,phone_number,profile_photo_url')
                          ->orderBy('awarded_at')
                          ->paginate($perPage);
    }

    /**
     * 당첨자 상태 업데이트
     *
     * @param int $winnerId
     * @param array $data
     * @return RaffleWinner|null
     */
    public function updateWinnerStatus(int $winnerId, array $data): ?RaffleWinner
    {
        $winner = RaffleWinner::find($winnerId);
        if ($winner) {
            // 기본 필드 업데이트
            $winner->prize_status = $data['prize_status'];

            // 배송 추적 번호 업데이트
            if (isset($data['tracking_number'])) {
                $winner->tracking_number = $data['tracking_number'];
            }

            // 상품 데이터 업데이트
            if (isset($data['prize_data'])) {
                $winner->prize_data = array_merge((array)$winner->prize_data, $data['prize_data']);
            }

            // delivered 상태로 변경할 경우 수령 시간 업데이트
            if ($data['prize_status'] === 'delivered' && !$winner->claimed_at) {
                $winner->claimed_at = Carbon::now();
            }

            $winner->save();
            return $winner;
        }
        return null;
    }

    /**
     * 랜덤 당첨자 후보 추출
     *
     * @param int $raffleId
     * @param int $count
     * @return Collection
     */
    public function getRandomWinnerCandidates(int $raffleId, int $count): Collection
    {
        // 기존 당첨자 ID 목록 조회
        $existingWinnerIds = RaffleWinner::where('raffle_id', $raffleId)
                                        ->pluck('user_id')
                                        ->toArray();

        // 랜덤 응모자 추출 (기존 당첨자 제외)
        return RaffleEntry::where('raffle_id', $raffleId)
                         ->whereNotIn('user_id', $existingWinnerIds)
                         ->with('user:id,name,nickname,email,phone_number,profile_photo_url')
                         ->inRandomOrder()
                         ->limit($count)
                         ->get();
    }
}
