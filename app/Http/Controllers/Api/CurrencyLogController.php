<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use App\Repositories\Goal\GoalRepository;
use App\Services\Currency\CurrencyLogService;
use App\Services\Goal\GoalService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CurrencyLogController extends Controller
{
    protected CurrencyLogService $currencyLogService;
    protected GoalService $goalService;
    protected GoalRepository $goalRepository;

    public function __construct(
        CurrencyLogService $currencyLogService,
        GoalService        $goalService,
        GoalRepository     $goalRepository
    )
    {
        $this->currencyLogService = $currencyLogService;
        $this->goalService = $goalService;
        $this->goalRepository = $goalRepository;
    }

    /**
     * 사용자의 포인트 이력 목록을 반환합니다.
     *
     * @OA\Get(
     *     path="/api/currency-logs",
     *     summary="사용자의 포인트 이력 목록 조회",
     *     tags={"CurrencyLog"},
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="page",
     *         in="query",
     *         required=false,
     *         description="페이지 번호",
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Parameter(
     *         name="per_page",
     *         in="query",
     *         required=false,
     *         description="페이지당 날짜 그룹 수",
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="포인트 이력 목록 조회 성공",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="success"),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="result", type="object",
     *                     @OA\Property(property="user_points", type="integer", example=1000),
     *                     @OA\Property(property="point_histories", type="array",
     *                         @OA\Items(
     *                             @OA\Property(property="date", type="string", example="2025-01-26"),
     *                             @OA\Property(property="history", type="array",
     *                                 @OA\Items(
     *                                     @OA\Property(property="id", type="integer", example=1),
     *                                     @OA\Property(property="status", type="string", example="포인트 추가"),
     *                                     @OA\Property(property="points", type="integer", example=1000),
     *                                     @OA\Property(property="total_points", type="integer", example=1000),
     *                                     @OA\Property(property="description", type="string", example="포인트 추가"),
     *                                     @OA\Property(property="created_at", type="string", example="2025-01-26 12:00:00"),
     *                                 )
     *                             )
     *                         )
     *                     )
     *                 )
     *             ),
     *             @OA\Property(property="meta", type="object",
     *                 @OA\Property(property="pagination", type="object",
     *                     @OA\Property(property="current_page", type="integer", example=1),
     *                     @OA\Property(property="total_pages", type="integer", example=10),
     *                     @OA\Property(property="total_items", type="integer", example=100),
     *                     @OA\Property(property="per_page", type="integer", example=10)
     *                 ),
     *                 @OA\Property(property="timestamp", type="string", example="2025-01-06T12:00:30Z"),
     *                 @OA\Property(property="processing_time", type="integer", example=35)
     *             )
     *         )
     *     )
     * )
     */
    public function index(Request $request): JsonResponse
    {
        $user = auth()->user();
        $userId = $user->id;
        $page = $request->input('page', 1);
        $perPage = $request->input('per_page', 10);

        // 날짜별 페이지네이션된 포인트 이력 가져오기
        $result = $this->currencyLogService->getUserLogsByDate($userId, $perPage, $page);

        $userPoints = auth()->user()->currency->points ?? 0;

        // 메타 데이터 설정
        $meta['pagination'] = $result['pagination'];

        $response = [
            'user_points' => $userPoints,
            'point_histories' => $result['data']
        ];

        return ApiResponse::success($response, $meta);
    }
}
