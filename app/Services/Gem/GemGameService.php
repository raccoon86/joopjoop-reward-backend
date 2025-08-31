<?php

namespace App\Services\Gem;

use App\Models\Gem;
use App\Models\GemInventory;
use App\Models\User;
use App\Services\Currency\CurrencyLogService;
use Exception;
use Illuminate\Support\Facades\DB;
use function App\Services\now;

class GemGameService
{
    protected $currencyLogService;

    public function __construct(CurrencyLogService $currencyLogService)
    {
        $this->currencyLogService = $currencyLogService;
    }

    /**
     * 보상 지급
     */
    public function giveReward(User $user): array
    {
        DB::beginTransaction();

        try {
            // 랜덤 보상 결정
            $reward = $this->determineReward();

            // 인벤토리에 아이템 추가
            $inventory = GemInventory::getOrCreateForUser($user->id, $reward['item_type']);
            $inventory->addItem($reward['quantity'], 'reward');

            DB::commit();

            return [
                'item_id' => $reward['item_id'],
                'item_name' => $reward['item_name'],
                'quantity' => $reward['quantity'],
                'total_quantity' => $inventory->quantity,
            ];

        } catch (Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * 랜덤 보상 결정
     */
    private function determineReward(): array
    {
        $rewards = $this->getRewards();
        $totalWeight = array_sum(array_column($rewards, 'weight'));
        $random = mt_rand(1, $totalWeight);

        $currentWeight = 0;
        foreach ($rewards as $reward) {
            $currentWeight += $reward['weight'];
            if ($random <= $currentWeight) {
                return $reward;
            }
        }

        // 기본값 (강화권 1개)
        return $rewards[0];
    }

    /**
     * 보상 목록
     */
    private function getRewards(): array
    {
        return [
            [
                'item_id' => 1,
                'item_name' => '강화석',
                'item_type' => GemInventory::ITEM_TYPE_ENHANCEMENT_STONE,
                'quantity' => 1,
                'weight' => 85
            ],
            [
                'item_id' => 2,
                'item_name' => '파괴방지석',
                'item_type' => GemInventory::ITEM_TYPE_PROTECTION_STONE,
                'quantity' => 1,
                'weight' => 15
            ]
        ];
    }

    /**
     * 보석 판매
     */
    public function sellGem(User $user, int $gemId): array
    {
        DB::beginTransaction();

        try {
            // 보석 조회
            $gem = $user->gems()->find($gemId);

            if (!$gem) {
                throw new Exception('보석을 찾을 수 없습니다.');
            }

            // 판매 가능 여부 확인
            if ($gem->status !== Gem::STATUS_NORMAL) {
                throw new Exception('판매할 수 없는 보석입니다.');
            }

            // 레벨별 판매 포인트 계산
            $sellPoints = $this->calculateSellPoints($gem->level);

            // 포인트 지급
            $currency = $user->currency()->firstOrCreate(['user_id' => $user->id]);
            $currency->increment('points', $sellPoints);

            // 보석 상태를 판매됨으로 변경
            $gem->status = Gem::STATUS_SOLD;
            $gem->save();

            // 일일 강화 횟수 차감 (판매 시 5회 차감)
            $userGemGame = $user->userGemGame()->firstOrCreate(['user_id' => $user->id]);
            $userGemGame->increment('daily_attempts_used', 1);
            $userGemGame->increment('total_points_earned', $sellPoints);

            if($userGemGame->daily_attempts_used === Gem::GAME_LIMIT) {
                $userGemGame->last_attempt_date = now();
                $userGemGame->save();
            }

            // 판매 로그 기록
            $user->gemLogs()->create([
                'gem_id' => $gem->id,
                'level_before' => $gem->level,
                'level_after' => $gem->level,
                'attempt_level' => $gem->level,
                'success_rate_used' => 0,
                'result' => 'sold',
                'points_earned' => $sellPoints,
                'used_enhancement_stone' => false,
                'used_protection_stone' => false,
            ]);

            $this->currencyLogService->createCurrencyLog(
                $user->id,
                'sell',
                $sellPoints,
                $user->currency->points,
                '보석 판매',
                2
            );

            DB::commit();

            return [
                'result' => true,
                'user' => $user->load('currency'),
                'gem' => $gem->fresh(),
                'points_earned' => $sellPoints,
                'daily_attempts_remaining' => max(0, 30 - ($userGemGame->daily_attempts_used ?? 0)),
            ];

        } catch (Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * 레벨별 판매 포인트 계산
     */
    private function calculateSellPoints(int $level): int
    {
        $points = [
            1 => 0,
            2 => 1,
            3 => 2,
            4 => 3,
            5 => 5,
            6 => 10,
            7 => 20,
            8 => 40,
            9 => 80,
            10 => 200,
            11 => 500,
            12 => 30000,
        ];

        return $points[$level] ?? 1;
    }

    /**
     * 보석 강화
     */
    public function upgradeGem(User $user, int $gemId, bool $useEnhancementStone = false, bool $useProtectionStone = false): array
    {
        DB::beginTransaction();

        try {
            $gem = $user->gems()->find($gemId);
            if (!$gem) {
                $gem = $this->getOrCreateGem($user, $gemId);
            }

            if ($gem->status === Gem::STATUS_DESTROYED) {
                throw new Exception('파괴된 보석입니다.');
            }

            if ($gem->status === Gem::STATUS_SOLD) {
                throw new Exception('판매된 보석입니다.');
            }

            $currentLevel = $gem->level;
            // 강화 가능 여부 확인
            if (!$gem->canEnhance()) {
                throw new Exception('강화할 수 없는 보석입니다.');
            }

            // 일일 시도 횟수 확인
            $userGemGame = $user->userGemGame()->firstOrCreate(['user_id' => $user->id]);
            if (($userGemGame->daily_attempts_used ?? 0) >= Gem::GAME_LIMIT) {
                throw new Exception('일일 강화 횟수를 초과했습니다.');
            }

            // 아이템 사용 가능 여부 확인
            $enhancementStone = null;
            $protectionStone = null;

            if ($useEnhancementStone) {
                $enhancementStone = $user->gemInventories()->where('item_type', GemInventory::ITEM_TYPE_ENHANCEMENT_STONE)->first();
                if (!$enhancementStone || $enhancementStone->quantity <= 0) {
                    throw new Exception('강화석이 부족합니다.');
                }
            }

            if ($useProtectionStone) {
                $protectionStone = $user->gemInventories()->where('item_type', GemInventory::ITEM_TYPE_PROTECTION_STONE)->first();
                if (!$protectionStone || $protectionStone->quantity <= 0) {
                    throw new Exception('파괴방지석이 부족합니다.');
                }
                // 파괴방지석 레벨당 3회 제한 체크
                if (!$gem->canUseProtectionStone()) {

                    throw new Exception('해당 레벨에서 파괴방지석은 최대 3회까지만 사용할 수 있습니다.');
                }
            }

            // 아이템 소모
            if ($useEnhancementStone && $enhancementStone) {
                $enhancementStone->useItem(1, 'upgrade');
            }

            if ($useProtectionStone && $protectionStone) {
                $protectionStone->useItem(1, 'upgrade');
            }

            // 강화 시도
            $enhanceResult = $gem->enhance($useEnhancementStone, $useProtectionStone);
            $gem->value = $this->calculateSellPoints($gem->level);

            if($userGemGame->daily_attempts_used >= Gem::GAME_LIMIT) {
                $userGemGame->last_attempt_date = now();
                $userGemGame->save();
            }


            if ($enhanceResult['result'] === 'destruction' || $enhanceResult['result'] === 'protection') {
                // 강화 로그 기록
                $user->gemLogs()->create([
                    'gem_id' => $gem->id,
                    'level_before' => $currentLevel,
                    'level_after' => $gem->level,
                    'attempt_level' => $gem->level,
                    'success_rate_used' => $gem->getFinalSuccessRate($useEnhancementStone),
                    'result' => $enhanceResult['result'],
                    'points_earned' => $gem->value,
                    'used_enhancement_stone' => $useEnhancementStone,
                    'used_protection_stone' => $useProtectionStone,
                ]);
            }


            // 인벤토리 정보 조회
            $inventory = $this->getUserInventory($user);

            // 아이템 사용 가능 여부 재계산
            $canUseEnhancementStone = ($inventory[0]['quantity'] ?? 0) > 0;
            $canUseProtectionStone = ($inventory[1]['quantity'] ?? 0) > 0;

            DB::commit();

            // protection_stone_used_count 계산
            $protectionStoneUsedCount = ($useProtectionStone && in_array($enhanceResult['result'], ['protection', 'destruction'])) ? 1 : 0;

            return [
                'status' => $enhanceResult['result'],
                'user' => $user->load('currency'),
                'gem' => $gem->fresh(),
                'can_use_enhancement_stone' => $canUseEnhancementStone,
                'can_use_protection_stone' => $canUseProtectionStone,
                'inventory' => $inventory,
                'is_destruction' => $enhanceResult['result'] === 'destruction' ? true : false,
                'value' => $gem->value,
                'protection_stone_used_count' => $protectionStoneUsedCount,
            ];

        } catch (Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * 게임 시작 (현재 상태 조회)
     */
    public function startGame(User $user): array
    {
        try {
            // 사용자의 첫 번째 정상 보석 조회 (없으면 새로 생성)
            $gem = $user->gems()->normal()->orderBy('id')->first();

            if (!$gem) {
                // 새로운 보석 생성
                $gem = $user->gems()->create([
                    'level' => 1,
                    'status' => Gem::STATUS_NORMAL,
                ]);
            }

            // 사용자 통화 정보 로드
            $user->load('currency');

            // 인벤토리 정보 조회
            $inventory = $this->getUserInventory($user);

            // 아이템 사용 가능 여부 계산
            $canUseEnhancementStone = ($inventory[0]['quantity'] ?? 0) > 0;
            $canUseProtectionStone = ($inventory[1]['quantity'] ?? 0) > 0;

            $gem->value = $this->calculateSellPoints($gem->level);
            return [
                'status' => true, // 게임 시작 성공
                'user' => $user,
                'gem' => $gem,
                'can_use_enhancement_stone' => $canUseEnhancementStone,
                'can_use_protection_stone' => $canUseProtectionStone,
                'inventory' => $inventory,
                'value' => $gem->value,
            ];

        } catch (Exception $e) {
            throw $e;
        }
    }

    /**
     * 보석 조회 또는 생성
     */
    private function getOrCreateGem(User $user, int $gemId): Gem
    {
        // 1. 요청한 gem_id에 해당하는 보석이 사용자 소유이고 정상 상태인지 확인
        $gem = $user->gems()->normal()->find($gemId);

        if ($gem) {
            return $gem;
        }

        // 2. 사용자의 첫 번째 정상 보석 조회
        $firstGem = $user->gems()->normal()->orderBy('id')->first();

        if ($firstGem) {
            return $firstGem;
        }

        // 3. 사용자가 보석을 가지고 있지 않다면 새로운 보석 생성
        return $user->gems()->create([
            'level' => 1,
            'status' => Gem::STATUS_NORMAL,
        ]);
    }

    /**
     * 강화석 판매: 다량 차감, 포인트 지급, CurrencyLog 기록
     */
    public function sellEnhancementStone(User $user, int $quantity = 1): array
    {
        DB::beginTransaction();
        try {
            $enhancementStone = $user->gemInventories()->where('item_type', GemInventory::ITEM_TYPE_ENHANCEMENT_STONE)->first();
            if (!$enhancementStone || $enhancementStone->quantity < $quantity) {
                throw new Exception('보유한 강화석이 부족합니다.');
            }
            // 강화석 N개 차감
            $enhancementStone->useItem($quantity, 'sell');
            // 포인트 N 지급
            $currency = $user->currency()->firstOrCreate(['user_id' => $user->id]);
            $currency->increment('points', $quantity);
            // CurrencyLog 기록
            $this->currencyLogService->createCurrencyLog(
                $user->id,
                'enhancement_stone_sell',
                $quantity,
                $currency->points,
                '강화석 판매',
                2
            );
            DB::commit();
            return [
                'enhancement_stone_quantity' => $enhancementStone->quantity,
                'points_earned' => $quantity,
            ];
        } catch (Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * 사용자 인벤토리 조회
     */
    private function getUserInventory(User $user): array
    {
        $enhancementStone = $user->gemInventories()->where('item_type', GemInventory::ITEM_TYPE_ENHANCEMENT_STONE)->first();
        $protectionStone = $user->gemInventories()->where('item_type', GemInventory::ITEM_TYPE_PROTECTION_STONE)->first();

        return [
            [
                'item_id' => 1,
                'item_name' => '강화석',
                'quantity' => $enhancementStone?->quantity ?? 0,
                'total_obtained' => $enhancementStone?->total_obtained ?? 0,
                'total_used' => $enhancementStone?->total_used ?? 0,
            ],
            [
                'item_id' => 2,
                'item_name' => '파괴방지석',
                'quantity' => $protectionStone?->quantity ?? 0,
                'total_obtained' => $protectionStone?->total_obtained ?? 0,
                'total_used' => $protectionStone?->total_used ?? 0,
            ]
        ];
    }
}
