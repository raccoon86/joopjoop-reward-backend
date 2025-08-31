<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\GemRewardRequest;
use App\Http\Requests\Api\GemSellRequest;
use App\Http\Requests\Api\GemUpgradeRequest;
use App\Http\Resources\Api\Gem\GemRewardResource;
use App\Http\Resources\Api\Gem\GemUpgradeResource;
use App\Http\Responses\ApiResponse;
use App\Services\Gem\GemGameService;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * @OA\Tag(
 *     name="Gem Game",
 *     description="보석 강화 게임 관련 API"
 * )
 */
class GemGameController extends Controller
{
    protected GemGameService $gemGameService;

    public function __construct(GemGameService $gemGameService)
    {
        $this->gemGameService = $gemGameService;
    }

    /**
     * @OA\Post(
     *     path="/api/game/gem/reward",
     *     summary="보석 게임 보상 지급",
     *     description="보석 강화 게임에서 보상(강화권, 파괴방지권)을 지급받습니다.",
     *     tags={"Gem Game"},
     *     security={{"bearerAuth":{}}},
     *     @OA\Response(
     *         response=200,
     *         description="보상 지급 성공",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="status", type="string", example="success"),
     *             @OA\Property(
     *                 property="data",
     *                 type="object",
     *                 @OA\Property(
     *                     property="result",
     *                     type="object",
     *                     @OA\Property(
     *                         property="reward",
     *                         type="object",
     *                         @OA\Property(property="item_id", type="integer", example=1, description="아이템 ID"),
     *                         @OA\Property(property="item_name", type="string", example="강화권", description="아이템 이름"),
     *                         @OA\Property(property="quantity", type="integer", example=1, description="획득 수량"),
     *                         @OA\Property(property="total_quantity", type="integer", example=5, description="총 보유 수량")
     *                     ),
     *                     @OA\Property(property="message", type="string", example="강화권 1개를 획득했습니다!")
     *                 ),
     *                 @OA\Property(
     *                     property="meta",
     *                     type="object",
     *                     @OA\Property(property="timestamp", type="string", format="date-time"),
     *                     @OA\Property(property="processing_time", type="number", format="float")
     *                 )
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=401,
     *         description="인증 실패",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="status", type="string", example="error"),
     *             @OA\Property(property="message", type="string", example="Unauthorized")
     *         )
     *     ),
     *     @OA\Response(
     *         response=500,
     *         description="서버 오류",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="status", type="string", example="error"),
     *             @OA\Property(property="message", type="string", example="서버 오류가 발생했습니다.")
     *         )
     *     )
     * )
     */
    public function giveReward(GemRewardRequest $request): JsonResponse
    {
        try {
            $user = Auth::user();

            // 보상 지급
            $reward = $this->gemGameService->giveReward($user);

            return ApiResponse::success(new GemRewardResource($reward));

        } catch (Exception $e) {
            return ApiResponse::error('보상 지급 중 오류가 발생했습니다: ' . $e->getMessage());
        }
    }

    /**
     * @OA\Get(
     *     path="/api/game/gem/inventory",
     *     summary="보석 게임 인벤토리 조회",
     *     description="사용자의 강화권, 파괴방지권 보유 현황을 조회합니다.",
     *     tags={"Gem Game"},
     *     security={{"bearerAuth":{}}},
     *     @OA\Response(
     *         response=200,
     *         description="인벤토리 조회 성공",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="status", type="string", example="success"),
     *             @OA\Property(
     *                 property="data",
     *                 type="object",
     *                 @OA\Property(
     *                     property="result",
     *                     type="object",
     *                     @OA\Property(
     *                         property="enhancement_stone",
     *                         type="object",
     *                         @OA\Property(property="item_id", type="integer", example=1),
     *                         @OA\Property(property="item_name", type="string", example="강화권"),
     *                         @OA\Property(property="quantity", type="integer", example=5),
     *                         @OA\Property(property="total_obtained", type="integer", example=10),
     *                         @OA\Property(property="total_used", type="integer", example=5)
     *                     ),
     *                     @OA\Property(
     *                         property="protection_stone",
     *                         type="object",
     *                         @OA\Property(property="item_id", type="integer", example=2),
     *                         @OA\Property(property="item_name", type="string", example="파괴방지권"),
     *                         @OA\Property(property="quantity", type="integer", example=3),
     *                         @OA\Property(property="total_obtained", type="integer", example=5),
     *                         @OA\Property(property="total_used", type="integer", example=2)
     *                     )
     *                 )
     *             )
     *         )
     *     )
     * )
     */
    public function getInventory(Request $request): JsonResponse
    {
        try {
            $user = Auth::user();

            $enhancementStone = $user->enhancementStones()->first();
            $protectionStone = $user->protectionStones()->first();

            $result = [
                'enhancement_stone' => [
                    'item_id' => 1,
                    'item_name' => '강화석',
                    'quantity' => $enhancementStone?->quantity ?? 0,
                    'total_obtained' => $enhancementStone?->total_obtained ?? 0,
                    'total_used' => $enhancementStone?->total_used ?? 0,
                ],
                'protection_stone' => [
                    'item_id' => 2,
                    'item_name' => '파괴방지석',
                    'quantity' => $protectionStone?->quantity ?? 0,
                    'total_obtained' => $protectionStone?->total_obtained ?? 0,
                    'total_used' => $protectionStone?->total_used ?? 0,
                ]
            ];

            return ApiResponse::success($result);

        } catch (Exception $e) {
            return ApiResponse::error('인벤토리 조회 중 오류가 발생했습니다: ' . $e->getMessage());
        }
    }

    /**
     * @OA\Get(
     *     path="/api/game/gem/start",
     *     summary="보석 게임 시작",
     *     description="보석 강화 게임을 시작하고 현재 상태를 조회합니다. 보석이 없으면 새로 생성됩니다.",
     *     tags={"Gem Game"},
     *     security={{"bearerAuth":{}}},
     *     @OA\Response(
     *         response=200,
     *         description="게임 시작 성공",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="status", type="string", example="success"),
     *             @OA\Property(
     *                 property="data",
     *                 type="object",
     *                 @OA\Property(
     *                     property="result",
     *                     type="object",
     *                     @OA\Property(property="result", type="boolean", example=true, description="게임 시작 성공 여부"),
     *                     @OA\Property(
     *                         property="user",
     *                         type="object",
     *                         @OA\Property(property="user_id", type="integer", example=1),
     *                         @OA\Property(property="nickname", type="string", example="사용자"),
     *                         @OA\Property(property="profile_photo_url", type="string", example="https://example.com/photo.jpg"),
     *                         @OA\Property(property="currency", type="integer", example=1000, description="보유 포인트")
     *                     ),
     *                     @OA\Property(
     *                         property="gem",
     *                         type="object",
     *                         @OA\Property(property="gem_id", type="integer", example=1, description="보석 ID"),
     *                         @OA\Property(property="level", type="integer", example=1, description="보석 레벨"),
     *                         @OA\Property(property="success_rate", type="number", format="float", example=100.0, description="다음 레벨 성공 확률"),
     *                         @OA\Property(property="is_enhancement_stone", type="boolean", example=true, description="강화석 사용 가능 여부"),
     *                         @OA\Property(property="is_protection_stone", type="boolean", example=false, description="파괴방지석 사용 가능 여부"),
     *                         @OA\Property(property="is_destruction", type="boolean", example=false, description="보석 파괴 여부"),
     *                         @OA\Property(property="value", type="integer", example=1000, description="보석 가치"),
     *                     ),
     *                     @OA\Property(
     *                         property="inventory",
     *                         type="array",
     *                         @OA\Items(
     *                             type="object",
     *                             @OA\Property(property="item_id", type="integer", example=1),
     *                             @OA\Property(property="item_name", type="string", example="강화석"),
     *                             @OA\Property(property="quantity", type="integer", example=5),
     *                             @OA\Property(property="total_obtained", type="integer", example=10),
     *                             @OA\Property(property="total_used", type="integer", example=5)
     *                         )
     *                     )
     *                 )
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=401,
     *         description="인증 실패",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="status", type="string", example="error"),
     *             @OA\Property(property="message", type="string", example="Unauthorized")
     *         )
     *     )
     * )
     */
    public function start(Request $request): JsonResponse
    {
        try {
            $user = Auth::user();

            $result = $this->gemGameService->startGame($user);

            return ApiResponse::success(new GemUpgradeResource($result));

        } catch (Exception $e) {
            return ApiResponse::error($e->getMessage());
        }
    }

    /**
     * @OA\Post(
     *     path="/api/game/gem/upgrade",
     *     summary="보석 강화",
     *     description="보석을 강화합니다. 강화권과 파괴방지권을 선택적으로 사용할 수 있습니다.",
     *     tags={"Gem Game"},
     *     security={{"bearerAuth":{}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             type="object",
     *             required={"gem_id"},
     *             @OA\Property(property="gem_id", type="integer", example=1, description="보석 ID"),
     *             @OA\Property(property="use_enhancement_stone", type="integer", example=0, description="강화석 사용 여부"),
     *             @OA\Property(property="use_protection_stone", type="integer", example=0, description="파괴방지석 사용 여부")
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="강화 시도 성공",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="status", type="string", example="success"),
     *             @OA\Property(
     *                 property="data",
     *                 type="object",
     *                 @OA\Property(
     *                     property="result",
     *                     type="object",
     *                     @OA\Property(property="result", type="boolean", example=true, description="강화 성공 여부"),
     *                     @OA\Property(
     *                         property="user",
     *                         type="object",
     *                         @OA\Property(property="user_id", type="integer", example=1),
     *                         @OA\Property(property="nickname", type="string", example="사용자"),
     *                         @OA\Property(property="profile_photo_url", type="string", example="https://example.com/photo.jpg"),
     *                         @OA\Property(property="currency", type="integer", example=1000, description="보유 포인트")
     *                     ),
     *                     @OA\Property(
     *                         property="gem",
     *                         type="object",
     *                         @OA\Property(property="level", type="integer", example=5, description="보석 레벨"),
     *                         @OA\Property(property="success_rate", type="number", format="float", example=50.0, description="다음 레벨 성공 확률"),
     *                         @OA\Property(property="is_enhancement_stone", type="boolean", example=true, description="강화석 사용 가능 여부"),
     *                         @OA\Property(property="is_protection_stone", type="boolean", example=false, description="파괴방지석 사용 가능 여부"),
     *                         @OA\Property(property="is_destruction", type="boolean", example=false, description="보석 파괴 여부"),
     *                         @OA\Property(property="value", type="integer", example=1000, description="보석 가치")
     *                     ),
     *                     @OA\Property(
     *                         property="inventory",
     *                         type="array",
     *                         @OA\Items(
     *                             type="object",
     *                             @OA\Property(property="item_id", type="integer", example=1),
     *                             @OA\Property(property="item_name", type="string", example="강화석"),
     *                             @OA\Property(property="quantity", type="integer", example=5)
     *                         )
     *                     )
     *                 ),
     *                 @OA\Property(
     *                     property="meta",
     *                     type="object",
     *                     @OA\Property(property="timestamp", type="string", format="date-time"),
     *                     @OA\Property(property="processing_time", type="number", format="float")
     *                 )
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=400,
     *         description="잘못된 요청",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="status", type="string", example="error"),
     *             @OA\Property(property="message", type="string", example="강화할 수 없는 보석입니다.")
     *         )
     *     ),
     *     @OA\Response(
     *         response=401,
     *         description="인증 실패",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="status", type="string", example="error"),
     *             @OA\Property(property="message", type="string", example="Unauthorized")
     *         )
     *     )
     * )
     */
    public function upgrade(GemUpgradeRequest $request): JsonResponse
    {
        try {
            $user = Auth::user();

            $result = $this->gemGameService->upgradeGem(
                $user,
                $request->gem_id,
                $request->use_enhancement_stone ?? false,
                $request->use_protection_stone ?? false
            );

            if ($result['status'] === 'protection') {
                return ApiResponse::fail(new GemUpgradeResource($result), '파괴방지석을 사용하여 보석이 파괴되지 않았습니다.');
            }

            if ($result['status'] === 'destruction') {
                return ApiResponse::fail(new GemUpgradeResource($result), '보석이 파괴되었습니다.');
            }

            if ($result['status'] === 'failure') {
                return ApiResponse::fail('다시 시도해주세요.');
            }

            return ApiResponse::success(new GemUpgradeResource($result));

        } catch (Exception $e) {
            return ApiResponse::error($e->getMessage());
        }
    }

    /**
     * @OA\Post(
     *     path="/api/game/gem/sell",
     *     summary="보석 판매",
     *     description="보석을 판매하여 포인트를 획득하고 일일 강화 횟수를 차감합니다.",
     *     tags={"Gem Game"},
     *     security={{"bearerAuth":{}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             type="object",
     *             required={"gem_id"},
     *             @OA\Property(property="gem_id", type="integer", example=1, description="판매할 보석 ID")
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="보석 판매 성공",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="status", type="string", example="success"),
     *             @OA\Property(
     *                 property="data",
     *                 type="object",
     *                 @OA\Property(
     *                     property="result",
     *                     type="object",
     *                     @OA\Property(property="message", type="string", example="보석을 판매했습니다.")
     *                 ),
     *                 @OA\Property(property="meta", type="object",
     *                     @OA\Property(property="timestamp", type="string", example="2025-01-06T12:00:30Z"),
     *                     @OA\Property(property="processing_time", type="integer", example=35)
     *                 )
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=400,
     *         description="잘못된 요청",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="status", type="string", example="error"),
     *             @OA\Property(property="message", type="string", example="판매할 수 없는 보석입니다.")
     *         )
     *     ),
     *     @OA\Response(
     *         response=401,
     *         description="인증 실패",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="status", type="string", example="error"),
     *             @OA\Property(property="message", type="string", example="Unauthorized")
     *         )
     *     )
     * )
     */
    public function sell(GemSellRequest $request): JsonResponse
    {
        try {
            $user = Auth::user();

            $this->gemGameService->sellGem($user, $request->gem_id);

            return ApiResponse::success('보석을 판매했습니다.');

        } catch (Exception $e) {
            return ApiResponse::error('보석 판매 중 오류가 발생했습니다: ' . $e->getMessage());
        }
    }

    /**
     * @OA\Post(
     *     path="/api/game/gem/sell-enhancement-stone",
     *     summary="강화석 다량 판매",
     *     description="보유한 강화석을 여러 개 판매하고, 1개당 1포인트를 획득합니다.",
     *     tags={"Gem Game"},
     *     security={{"bearerAuth":{}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             type="object",
     *             required={"quantity"},
     *             @OA\Property(property="quantity", type="integer", example=5, description="판매할 강화석 개수(1 이상)")
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="강화석 판매 성공",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="status", type="string", example="success"),
     *             @OA\Property(
     *                 property="data",
     *                 type="object",
     *                 @OA\Property(property="result", type="object",
     *                     @OA\Property(property="user", type="object"),
     *                     @OA\Property(property="enhancement_stone_quantity", type="integer", example=10, description="남은 강화석 수량"),
     *                     @OA\Property(property="points_earned", type="integer", example=5, description="획득한 포인트")
     *                 ),
     *                 @OA\Property(property="meta", type="object",
     *                     @OA\Property(property="timestamp", type="string", example="2025-01-06T12:00:30Z"),
     *                     @OA\Property(property="processing_time", type="integer", example=35)
     *                 )
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=400,
     *         description="잘못된 요청",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="status", type="string", example="error"),
     *             @OA\Property(property="message", type="string", example="보유한 강화석이 부족합니다.")
     *         )
     *     ),
     *     @OA\Response(
     *         response=401,
     *         description="인증 실패",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="status", type="string", example="error"),
     *             @OA\Property(property="message", type="string", example="Unauthorized")
     *         )
     *     )
     * )
     * 강화석 판매 (다량 판매, 1개당 1포인트 지급)
     */
    public function sellEnhancementStone(Request $request): JsonResponse
    {
        $request->validate([
            'quantity' => 'required|integer|min:1',
        ]);
        try {
            $user = Auth::user();
            $quantity = (int) $request->input('quantity', 1);
            $result = $this->gemGameService->sellEnhancementStone($user, $quantity);
            return ApiResponse::success($result);
        } catch (Exception $e) {
            return ApiResponse::error('강화석 판매 중 오류가 발생했습니다: ' . $e->getMessage());
        }
    }
}
