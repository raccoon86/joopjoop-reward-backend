<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\Goal\GoalRequest;
use App\Http\Resources\Api\Goal\GoalResource;
use App\Http\Responses\ApiResponse;
use App\Models\User;
use App\Services\Goal\GoalService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class GoalController extends Controller
{
    protected $goalService;

    public function __construct(GoalService $goalService)
    {
        $this->goalService = $goalService;
    }

    /**
     * @OA\Get(
     *     path="/api/goals/voucher-list",
     *     summary="목표 상품권 리스트 조회",
     *     tags={"Goals"},
     *     security={{"bearerAuth":{}}},
     *     @OA\Response(
     *         response=200,
     *         description="목표 상품권 리스트 조회 성공",
     *         @OA\JsonContent(
     *             @OA\Property(
     *                 property="data",
     *                 type="object",
     *                 @OA\Property(
     *                     property="result",
     *                     type="object",
     *                     @OA\Property(
     *                         property="vouchers",
     *                         type="array",
     *                         @OA\Items(
     *                             @OA\Property(property="id", type="integer", example=1),
     *                             @OA\Property(property="name", type="string", example="이마트 모바일 상품권 5000원"),
     *                             @OA\Property(property="image", type="string", example="https://example.com/voucher.jpg")
     *                         )
     *                     ),
     *                     @OA\Property(
     *                         property="meta",
     *                         type="object",
     *                         @OA\Property(property="timestamp", type="string", example="2025-01-06T12:00:30Z"),
     *                         @OA\Property(property="processing_time", type="integer", example=35)
     *                     )
     *                 )
     *             )
     *         )
     *     )
     * )
     */
    public function listGoalVouchers(): JsonResponse
    {
        return $this->goalService->listGoalVouchers();
    }

    /**
     * @OA\Post(
     *     path="/api/goals/set",
     *     summary="목표 설정",
     *     tags={"Goals"},
     *     security={{"bearerAuth":{}}},
     *     @OA\RequestBody(
     *         @OA\JsonContent(
     *             @OA\Property(property="voucher_id", type="integer", example=1),
     *             @OA\Property(property="voucher_code", type="string", example="1234567890"),
     *             @OA\Property(property="value", type="integer", example=1000),
     *         )
     *     ),
     *     @OA\Response(response=200, description="목표 설정 완료",
     *         @OA\JsonContent(
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="id", type="integer", example=1),
     *                 @OA\Property(property="voucher_id", type="integer", example=1),
     *                 @OA\Property(property="voucher_name", type="string", example="이마트 모바일 상품권 5000원"),
     *                 @OA\Property(property="voucher_image", type="string", example="https://example.com/voucher.jpg"),
     *                 @OA\Property(property="target_points", type="integer", example=5000),
     *                 @OA\Property(property="start_date", type="string", example="2025-01-01"),
     *                 @OA\Property(property="completed_date", type="string", example="2025-01-01"),
     *             ),
     *             @OA\Property(property="meta", type="object",
     *                 @OA\Property(property="timestamp", type="string", example="2025-01-06T12:00:30Z"),
     *                 @OA\Property(property="processing_time", type="integer", example=35)
     *             )
     *         )
     *     )
     * )
     */
    public function setGoal(GoalRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $voucherCode = $validated['voucher_code'];
        $voucherId = $validated['voucher_id'];
        $value = $validated['value'];
        $user = auth()->user();
        return $this->goalService->setGoal($user, $voucherId, $value, $voucherCode);
    }

    /**
     * @OA\Get(
     *     path="/api/goals/get",
     *     summary="목표 조회",
     *     description="사용자의 현재 목표와 달성 퍼센티지를 조회합니다",
     *     tags={"Goals"},
     *     security={{"bearerAuth":{}}},
     *     @OA\Response(
     *         response=200,
     *         description="목표 조회 성공",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="success"),
     *             @OA\Property(
     *                 property="data",
     *                 type="object",
     *                 @OA\Property(property="goal", type="object",
     *                     @OA\Property(property="id", type="integer", example=1),
     *                     @OA\Property(property="voucher_id", type="integer", example=1),
     *                     @OA\Property(property="voucher_name", type="string", example="이마트 모바일 상품권 5000원"),
     *                     @OA\Property(property="voucher_image", type="string", example="https://example.com/voucher.jpg"),
     *                     @OA\Property(property="target_points", type="integer", example=5000),
     *                     @OA\Property(property="start_date", type="string", format="date", example="2025-01-01"),
     *                     @OA\Property(property="is_completed", type="boolean", example=false),
     *                     @OA\Property(property="is_acquired", type="boolean", example=false),
     *                     @OA\Property(property="acquired_date", type="string", nullable=true, example="2025-01-01 00:00:00"),
     *                     @OA\Property(property="completed_date", type="string", nullable=true, example="2025-01-01 00:00:00")
     *                 ),
     *                 @OA\Property(property="goal_percentage", type="integer", example=75)
     *             )
     *         )
     *     ),
     *     @OA\Response(response=400, description="목표 조회 실패"),
     *     @OA\Response(response=401, description="인증되지 않은 사용자"),
     *     @OA\Response(response=500, description="서버 오류")
     * )
     */
    public function getGoal(): JsonResponse
    {
        $user = auth()->user();

        if (!$user instanceof User) {
            return ApiResponse::fail(null, '인증된 사용자가 아닙니다.');
        }

        $goalPercentage = $this->goalService->getGoalAchievementPercentage($user);
        $goal = $this->goalService->getGoal($user);

        return ApiResponse::success([
            'goal' => $goal ? new GoalResource($goal) : null,
            'goal_percentage' => $goalPercentage
        ]);
    }

    /**
     * @OA\Post(
     *     path="/api/goals/confirm-purchase",
     *     summary="상품권 구매 확인",
     *     tags={"Goals"},
     *     security={{"bearerAuth":{}}},
     *     @OA\RequestBody(
     *         @OA\JsonContent(
     *             @OA\Property(property="goal_id", type="integer", example=1),
     *         )
     *     ),
     *     @OA\Response(response=200, description="상품권 구매 확인 완료",
     *         @OA\JsonContent(
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="message", type="string", example="상품권 구매가 완료되었습니다. 5% 포인트가 적립되었습니다.")
     *             ),
     *             @OA\Property(property="meta", type="object",
     *                 @OA\Property(property="timestamp", type="string", example="2025-01-06T12:00:30Z"),
     *                 @OA\Property(property="processing_time", type="integer", example=35)
     *             )
     *         )
     *     )
     * )
     */
    public function confirmPurchase(Request $request): JsonResponse
    {
        $user = auth()->user();

        if (!$user instanceof User) {
            return ApiResponse::fail(null, '인증된 사용자가 아닙니다.');
        }

        return $this->goalService->confirmPurchase($user, $request->goal_id);
    }
}
