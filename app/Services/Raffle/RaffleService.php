<?php

declare(strict_types=1);

namespace App\Services\Raffle;

use App\Models\Currency;
use App\Models\Raffle;
use App\Models\RaffleEntry;
use App\Models\RaffleWinner;
use App\Models\User;
use App\Models\VoucherValue;
use App\Repositories\Raffle\RaffleRepository;
use App\Repositories\Voucher\VoucherRepository;
use App\Services\Currency\CurrencyService;
use App\Services\Fcm\NotificationService;
use App\Services\Voucher\VoucherService;
use Carbon\Carbon;
use Exception;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use function App\Services\collect;
use function App\Services\now;

class RaffleService
{
    protected RaffleRepository $raffleRepository;
    protected VoucherRepository $voucherRepository;
    protected NotificationService $notificationService;
    protected CurrencyService $currencyService;
    protected VoucherService $voucherService;
    /**
     * 생성자
     *
     * @param RaffleRepository $raffleRepository
     */
    public function __construct(
        RaffleRepository $raffleRepository,
        VoucherRepository $voucherRepository,
        NotificationService $notificationService,
        VoucherService $voucherService,
        CurrencyService $currencyService
    )
    {
        $this->raffleRepository = $raffleRepository;
        $this->voucherRepository = $voucherRepository;
        $this->notificationService = $notificationService;
        $this->voucherService = $voucherService;
        $this->currencyService = $currencyService;
    }

    /**
     * 모든 응모 이벤트 목록 조회
     *
     * @param array $filters
     * @param int $perPage
     * @param int $page
     * @return LengthAwarePaginator
     */
    public function getAllRaffles(array $filters = [], int $perPage = 10, int $page = 1): LengthAwarePaginator
    {
        $raffles = $this->raffleRepository->getAllRaffles($filters, $perPage, $page);

        // 각 응모 이벤트에 대한 통계 정보 추가
        $raffles->getCollection()->transform(function ($raffle) {
            $raffle->entry_count = $raffle->entries()->count();
            $raffle->unique_entrants_count = $raffle->entries()->distinct('user_id')->count('user_id');
            $raffle->winner_count = $raffle->winners()->count();
            $raffle->remaining_time = $raffle->remaining_time;
            return $raffle;
        });

        return $raffles;
    }

    /**
     * 특정 응모 이벤트 상세 정보 조회
     *
     * @param int $raffleId
     * @return Raffle
     * @throws Exception
     */
    public function getRaffleDetails(int $raffleId): Raffle
    {
        $raffle = $this->raffleRepository->getRaffle($raffleId);

        if (!$raffle) {
            throw new Exception('응모 이벤트를 찾을 수 없습니다.');
        }

        // 통계 정보 추가
        $raffle->entry_count = $raffle->entries()->count();
        $raffle->unique_entrants_count = $raffle->entries()->distinct('user_id')->count('user_id');
        $raffle->winner_count = $raffle->winners()->count();
        $raffle->remaining_time = $raffle->remaining_time;

        return $raffle;
    }

    /**
     * 새 응모 이벤트 생성
     *
     * @param array $data
     * @return array
     * @throws Exception
     */
    public function createRaffle(array $data): Raffle
    {
        // 상태가 pending 또는 active인 경우만 생성 가능
        $status = $data['status'] ?? 'pending';
        if (!in_array($status, ['pending', 'active'])) {
            throw new Exception('새 이벤트는 pending 또는 active 상태로만 생성 가능합니다.');
        }

        $raffle = $this->raffleRepository->createRaffle($data);

        return $raffle;
    }

    /**
     * 응모 이벤트 수정
     *
     * @param int $raffleId
     * @param array $data
     * @return array
     * @throws Exception
     */
    public function updateRaffle(int $raffleId, array $data): Raffle
    {
        $raffle = $this->raffleRepository->getRaffle($raffleId);

        if (!$raffle) {
            throw new Exception('응모 이벤트를 찾을 수 없습니다.');
        }

        // completed 상태인 이벤트는 수정 불가
        if ($raffle->status === 'completed') {
            throw new Exception('완료된 이벤트는 수정할 수 없습니다.');
        }

        $updatedRaffle = $this->raffleRepository->updateRaffle($raffleId, $data);

        return $updatedRaffle;
    }

    /**
     * 응모 이벤트 삭제
     *
     * @param int $raffleId
     * @return array
     * @throws Exception
     */
    public function deleteRaffle(int $raffleId): array
    {
        $raffle = $this->raffleRepository->getRaffle($raffleId);

        if (!$raffle) {
            throw new Exception('응모 이벤트를 찾을 수 없습니다.');
        }

        // 이미 시작된 이벤트나 완료된 이벤트는 삭제 불가
        if ($raffle->status === 'active' || $raffle->status === 'completed') {
            throw new Exception('이미 시작된 이벤트나 완료된 이벤트는 삭제할 수 없습니다.');
        }

        // 응모 항목이 있는 경우 삭제 불가
        if ($raffle->entries()->count() > 0) {
            throw new Exception('이미 응모한 사용자가 있는 이벤트는 삭제할 수 없습니다.');
        }

        $this->raffleRepository->deleteRaffle($raffleId);

        return [
            'message' => '응모 이벤트가 성공적으로 삭제되었습니다.'
        ];
    }

    /**
     * 응모 이벤트 상태 변경
     *
     * @param int $raffleId
     * @param array $data
     * @return array
     * @throws Exception
     */
    public function updateRaffleStatus(int $raffleId, array $data): array
    {
        $raffle = $this->raffleRepository->getRaffle($raffleId);

        if (!$raffle) {
            throw new Exception('응모 이벤트를 찾을 수 없습니다.');
        }

        // 완료된 이벤트는 상태 변경 불가
        if ($raffle->status === 'completed' && $data['status'] !== 'completed') {
            throw new Exception('완료된 이벤트의 상태는 변경할 수 없습니다.');
        }

        $updateData = [
            'status' => $data['status']
        ];

        if (isset($data['is_active'])) {
            $updateData['is_active'] = $data['is_active'];
        }

        $updatedRaffle = $this->raffleRepository->updateRaffle($raffleId, $updateData);

        return [
            'raffle' => $updatedRaffle,
            'message' => '응모 이벤트 상태가 성공적으로 변경되었습니다.'
        ];
    }

    /**
     * 당첨자 상태 업데이트
     *
     * @param int $raffleId
     * @param int $winnerId
     * @param array $data
     * @return array
     * @throws Exception
     */
    public function updateWinnerStatus(int $raffleId, int $winnerId, array $data): array
    {
        $raffle = $this->raffleRepository->getRaffle($raffleId);

        if (!$raffle) {
            throw new Exception('응모 이벤트를 찾을 수 없습니다.');
        }

        $winner = RaffleWinner::where('raffle_id', $raffleId)->where('id', $winnerId)->first();

        if (!$winner) {
            throw new Exception('당첨자를 찾을 수 없습니다.');
        }

        $updatedWinner = $this->raffleRepository->updateWinnerStatus($winnerId, $data);

        return [
            'winner' => $updatedWinner,
            'message' => '당첨자 상태가 성공적으로 업데이트되었습니다.'
        ];
    }

    public function getRaffleActiveByToDay(): ?Raffle
    {
        return $this->raffleRepository->getRaffleActiveByToDay();
    }

    /**
     * 응모 이벤트 참여자 목록 조회
     *
     * @param int $raffleId
     * @param int $perPage
     * @return LengthAwarePaginator
     * @throws Exception
     */
    public function getRaffleEntrants(int $raffleId, int $perPage = 10): LengthAwarePaginator
    {
        $raffle = $this->raffleRepository->getRaffle($raffleId);

        if (!$raffle) {
            throw new Exception('응모 이벤트를 찾을 수 없습니다.');
        }

        return $this->raffleRepository->getRaffleEntrants($raffleId, $perPage);
    }

    /**
     * 응모 이벤트 당첨자 목록 조회
     *
     * @param int $raffleId
     * @param int $perPage
     * @return LengthAwarePaginator
     * @throws Exception
     */
    public function getRaffleWinners(int $raffleId, int $perPage = 10): LengthAwarePaginator
    {
        $raffle = $this->raffleRepository->getRaffle($raffleId);

        if (!$raffle) {
            throw new Exception('응모 이벤트를 찾을 수 없습니다.');
        }

        return $this->raffleRepository->getRaffleWinners($raffleId, $perPage);
    }

    /**
     * 활성화된 모든 응모 이벤트 조회
     *
     * @return Collection
     */
    public function getActiveRaffles(): Collection
    {
        return Raffle::active()->with('voucher')->latest('start_at')->get();
    }

    /**
     * 특정 응모 이벤트 조회
     *
     * @param int $raffleId
     * @return Raffle|null
     */
    public function getRaffle(int $raffleId): ?Raffle
    {
        return Raffle::with('voucher')->find($raffleId);
    }

    /**
     * 사용자의 특정 응모 이벤트 참여 정보 조회
     *
     * @param int $userId
     * @param int $raffleId
     * @return RaffleEntry|null
     */
    public function getUserRaffleEntry(int $userId, int $raffleId): ?RaffleEntry
    {
        return RaffleEntry::where('user_id', $userId)
                           ->where('raffle_id', $raffleId)
                           ->first();
    }

    public function getTotalEntries(int $raffleId): int
    {
        $totalEntries = RaffleEntry::where('raffle_id', $raffleId)->sum('entries_count') ?? 0;
        return (int) $totalEntries;
    }

    /**
     * 사용자의 모든 응모 목록 조회
     *
     * @param int $userId
     * @param int $perPage
     * @return LengthAwarePaginator
     */
    public function getUserRaffleEntries(int $userId, int $perPage = 10): LengthAwarePaginator
    {
        return RaffleEntry::where('user_id', $userId)
                           ->with(['raffle', 'raffle.voucher'])
                           ->latest()
                           ->paginate($perPage);
    }

    /**
     * 사용자의 응모 참여
     *
     * @param int $userId
     * @param int $raffleId
     * @param int $entries
     * @return array
     * @throws Exception
     */
    public function enterRaffle(int $userId, int $raffleId, int $tickets): array
    {
        $user = User::find($userId);
        if (!$user) {
            throw new Exception('사용자를 찾을 수 없습니다.');
        }

        if($user->currency->tickets < $tickets) {
            throw new Exception('응모권이 부족합니다.');
        }

        $raffle = Raffle::find($raffleId);
        if (!$raffle) {
            throw new Exception('응모 이벤트를 찾을 수 없습니다.');
        }

        // 활성화된 이벤트인지 확인
        if (!$raffle->is_active || $raffle->status !== 'active') {
            throw new Exception('활성화되지 않은 응모 이벤트입니다.');
        }

        // 응모 기간 확인
        $now = Carbon::now();
        if ($now < $raffle->start_at || $now > $raffle->end_at) {
            throw new Exception('응모 기간이 아닙니다.');
        }

        // 사용자의 현재 응모 횟수 확인
        $currentEntries = RaffleEntry::getUserEntryCount($userId, $raffleId);

        // 사용자 당 응모 제한 확인
        if ($currentEntries > $raffle->entry_limit_per_user && $raffle->entry_limit_per_user > 0) {
            throw new Exception("최대 {$raffle->entry_limit_per_user}회까지 응모 가능합니다.");
        }

        $currency = Currency::where('user_id', $userId)->first();
        if (!$currency) {
            throw new Exception('사용자의 포인트 정보를 찾을 수 없습니다.');
        }

        return DB::transaction(function () use ($user, $raffle, $currentEntries, $tickets) {
            // 응모 비용 차감
            $currency = $user->currency;
            // 응모 기록 생성 또는 업데이트
            RaffleEntry::updateOrCreate(
                ['user_id' => $user->id, 'raffle_id' => $raffle->id],
                [
                    'entries_count' => $currentEntries + $tickets,
                    'status' => 'active',
                    'entry_data' => [
                        'last_entry_at' => Carbon::now()->toDateTimeString(),
                        'total_cost' => $tickets,
                    ]
                ]
            );

            $currency->tickets -= $tickets;

            // 티켓 사용 로그
            $user->currencyLogs()->create([
                'user_id' => $user->id,
                'status' => 'use',
                'type' => 1,
                'tickets' => $tickets,
                'total_tickets' => $tickets,
                'description' => '응모 참여',
            ]);

            $currency->save();

            return [
                'message' => "응모가 완료되었습니다. 총 {$tickets}회 응모하셨습니다."
            ];
        });
    }

    /**
     * 사용자의 당첨 목록 조회
     *
     * @param int $userId
     * @param int $perPage
     * @return LengthAwarePaginator
     */
    public function getUserRaffleWinnings(int $userId, int $perPage = 10): LengthAwarePaginator
    {
        return RaffleWinner::where('user_id', $userId)
                           ->with(['raffle', 'raffle.voucher'])
                           ->latest('awarded_at')
                           ->paginate($perPage);
    }

    /**
     * 당첨자 선정 (관리자 기능)
     *
     * @param int $raffleId
     * @param int $count
     * @return array
     * @throws Exception
     */
    public function selectWinners(int $raffleId, int $count = 5): array
    {
        $raffle = Raffle::findOrFail($raffleId);
        $this->validateWinnerSelection($raffle, $count);

        $entries = $this->getEligibleEntries($raffle);
        if ($entries->isEmpty()) {
            return [];
        }

        $selectedEntries = $this->selectRandomEntries($entries, $count);

        return DB::transaction(function () use ($raffle, $selectedEntries) {
            $createdWinners = [];

            foreach ($selectedEntries as $entry) {
                if ($this->isAlreadyWinner($raffle->id, $entry->user_id)) {
                    continue;
                }

                $winner = $this->createWinner($raffle, $entry);
                // $this->processVoucherForWinner($raffle, $entry->user_id);
                $this->sendWinnerNotification($raffle, $entry->user_id);
                $user = User::find($entry->user_id);
                $this->currencyService->earnPoints(
                    $user,
                    $raffle->voucher_value,
                    '응모 당첨'
                );
                $createdWinners[] = $winner;
            }

            $this->updateRaffleStatusIfComplete($raffle);
            return $createdWinners;
        });
    }

    /**
     * 당첨자 선정 가능 여부 검증
     */
    private function validateWinnerSelection(Raffle $raffle, int $count): void
    {
        $currentWinnersCount = $raffle->winners()->count();
        $remainingWinners = $raffle->total_winners - $currentWinnersCount;

        if ($count > $remainingWinners) {
            throw new Exception("최대 {$remainingWinners}명만 추가로 선정할 수 있습니다.");
        }
    }

    /**
     * 당첨 가능한 응모 목록 조회
     */
    private function getEligibleEntries(Raffle $raffle): Collection
    {
        $existingWinnerIds = $raffle->winners()->pluck('user_id')->toArray();

        return $raffle->entries()
                     ->active()
                     ->whereNotIn('user_id', $existingWinnerIds)
                     ->whereHas('user', function ($query) {
                         $query->whereNotNull('phone_number');
                     })
                     ->get();
    }

    /**
     * 랜덤 당첨자 선정
     */
    private function selectRandomEntries(Collection $entries, int $count): Collection
    {
        $weightedEntries = [];
        foreach ($entries as $entry) {
            for ($i = 0; $i < $entry->entries_count; $i++) {
                $weightedEntries[] = $entry;
            }
        }

        $actualCount = min($count, count($weightedEntries));
        $selected = collect($weightedEntries)->random($actualCount)->unique('user_id');

        // 일반 Collection을 Eloquent Collection으로 변환
        $userIds = $selected->pluck('user_id')->toArray();
        return $entries->whereIn('user_id', $userIds);
    }

    /**
     * 이미 당첨된 사용자인지 확인
     */
    private function isAlreadyWinner(int $raffleId, int $userId): bool
    {
        return RaffleWinner::where('raffle_id', $raffleId)
                          ->where('user_id', $userId)
                          ->exists();
    }

    /**
     * 당첨자 생성
     */
    private function createWinner(Raffle $raffle, $entry): RaffleWinner
    {
        return RaffleWinner::create([
            'raffle_id' => $raffle->id,
            'user_id' => $entry->user_id,
            'raffle_entry_id' => $entry->id,
            'prize_status' => 'pending',
            'awarded_at' => now(),
            'prize_data' => [
                'voucher_id' => $raffle->voucher_id,
                'voucher_name' => $raffle->voucher->name ?? '미확인',
                'raffle_title' => $raffle->title
            ]
        ]);
    }

    /**
     * 당첨자 상품권 처리
     */
    private function processVoucherForWinner(Raffle $raffle, int $userId): void
    {
        $user = User::find($userId);
        $voucher = VoucherValue::find($raffle->voucher_id);
        $orderNumber = $this->voucherService->createOrderNumber();
        $result = $this->voucherService->purchaseVoucherWithApi(
            $voucher->voucher_code,
            $orderNumber,
            $user->phone_number
        );

        if ($result['status'] !== 'success') {
            throw new Exception("상품권 구매가 실패했습니다. 관리자에게 문의하세요.");
        }

        $this->voucherRepository->createUserVoucher(
            $user->id,
            $voucher->id,
            $voucher->value,
            'purchased',
            $voucher->voucher_code,
            $orderNumber,
            $result['result']['couponImages'] ?? ""
        );
    }

    /**
     * 당첨자 알림 전송
     */
    private function sendWinnerNotification(Raffle $raffle, int $userId): void
    {
        $user = User::find($userId);
        $title = '🎉 축하합니다! 응모 당첨!';
        $body = "{$raffle->episode}회차 응모 당첨되셨습니다! 지금 바로 확인하세요!";
        $data = [
            'type' => 'raffle_winner',
            'time' => now()->toIso8601String(),
            'action' => 'open_raffle'
        ];

        $this->notificationService->sendToUser($user, $title, $body, $data);
    }

    /**
     * 응모 이벤트 완료 상태 업데이트
     */
    private function updateRaffleStatusIfComplete(Raffle $raffle): void
    {
        if ($raffle->winners()->count() >= $raffle->total_winners) {
            $raffle->status = 'completed';
            $raffle->save();
        }
    }
}
