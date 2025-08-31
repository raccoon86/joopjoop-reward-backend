<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use App\Services\Lottery\LotteryService;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * @OA\Tag(
 *     name="Lottery",
 *     description="복권 게임 API"
 * )
 */
class LotteryController extends Controller
{
    public function __construct(private LotteryService $lotteryService) {}

    /**
     * @OA\Post(
     *     path="/api/game/lottery/play",
     *     summary="복권 결과 생성(미리보기)",
     *     description="포인트 변동 없이 1/2/3 구역 결과를 생성하여 반환합니다. 세션 ID가 발급됩니다.",
     *     tags={"Lottery"},
     *     security={{"bearerAuth":{}}},
     *     @OA\Response(
     *         response=200,
     *         description="성공",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="status", type="string", example="success"),
     *             @OA\Property(
     *                 property="data",
     *                 type="object",
     *                 @OA\Property(
     *                     property="result",
     *                     type="object",
     *                     @OA\Property(property="session_id", type="integer", example=123),
     *                     @OA\Property(property="is_win", type="boolean", example=true),
     *                     @OA\Property(property="zones", type="object",
     *                         @OA\Property(property="first", type="integer", example=7),
     *                         @OA\Property(property="second", type="integer", example=7),
     *                         @OA\Property(property="third", type="integer", example=50)
     *                     )
     *                 )
     *             )
     *         )
     *     )
     * )
     */
    public function play(): JsonResponse
    {
        $user = Auth::user();
        $result = $this->lotteryService->play($user);
        return ApiResponse::success($result);
    }

    /**
     * @OA\Post(
     *     path="/api/game/lottery/result",
     *     summary="복권 결과 확정(포인트 반영)",
     *     description="세션 ID를 전달하여 참가비 차감 및 보상 지급/로그/위너 기록을 반영합니다.",
     *     tags={"Lottery"},
     *     security={{"bearerAuth":{}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             type="object",
     *             required={"session_id"},
     *             @OA\Property(property="session_id", type="integer", example=123)
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="성공",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="status", type="string", example="success"),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="result", type="object",
     *                     @OA\Property(property="is_win", type="boolean", example=true),
     *                     @OA\Property(property="zones", type="object",
     *                         @OA\Property(property="first", type="integer", example=7),
     *                         @OA\Property(property="second", type="integer", example=7),
     *                         @OA\Property(property="third", type="integer", example=50)
     *                     ),
     *                     @OA\Property(property="user", type="object",
     *                         @OA\Property(property="user_id", type="integer", example=1),
     *                         @OA\Property(property="currency", type="integer", example=995)
     *                     )
     *                 ),
     *                 @OA\Property(property="meta", type="object",
     *                     @OA\Property(property="timestamp", type="string", format="date-time"),
     *                     @OA\Property(property="processing_time", type="number", format="float")
     *                 )
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=400,
     *         description="세션 오류",
     *         @OA\JsonContent(type="object",
     *             @OA\Property(property="status", type="string", example="error"),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="error", type="string", example="세션이 만료되었습니다.")
     *             )
     *         )
     *     )
     * )
     */
    public function result(Request $request): JsonResponse
    {
        $request->validate(['session_id' => 'required|integer']);
        try {
            $user = Auth::user();
            $result = $this->lotteryService->result($user, (int)$request->input('session_id'));
            return ApiResponse::success($result);
        } catch (Exception $e) {
            return ApiResponse::error($e->getMessage());
        }
    }

    /**
     * @OA\Get(
     *     path="/api/game/lottery/winners",
     *     summary="복권 위너 목록",
     *     description="최근 위너 목록을 조회합니다. rank(1~5)로 필터링 가능",
     *     tags={"Lottery"},
     *     @OA\Parameter(name="rank", in="query", required=false, description="필터 등수(1~5)", @OA\Schema(type="integer", minimum=1, maximum=5)),
     *     @OA\Parameter(name="limit", in="query", required=false, description="리스트 개수(기본 50)", @OA\Schema(type="integer", minimum=1, maximum=200)),
     *     @OA\Response(
     *         response=200,
     *         description="성공",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="status", type="string", example="success"),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="result", type="array",
     *                     @OA\Items(type="object",
     *                         @OA\Property(property="id", type="integer", example=10),
     *                         @OA\Property(property="user_id", type="integer", example=1),
     *                         @OA\Property(property="nickname", type="string", example="닉네임"),
     *                         @OA\Property(property="amount", type="integer", example=100),
     *                         @OA\Property(property="rank", type="integer", example=1),
     *                         @OA\Property(property="created_at", type="string", format="date-time")
     *                     )
     *                 ),
     *                 @OA\Property(property="meta", type="object")
     *             )
     *         )
     *     )
     * )
     */
    public function winners(Request $request): JsonResponse
    {
        $rank = $request->integer('rank');
        $page = $request->integer('page', 1);
        $limit = $request->integer('limit', 50);
        $result = $this->lotteryService->listWinners($rank ?: null, $page, $limit);
        $meta = ApiResponse::getPaginationMeta($result);
        return ApiResponse::success($result, $meta);
    }
}
