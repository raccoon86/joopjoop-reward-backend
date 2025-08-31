<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use App\Services\Ranking\RankingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class RankingController extends Controller
{
    protected RankingService $rankingService;

    public function __construct(RankingService $rankingService)
    {
        $this->rankingService = $rankingService;
    }

    /**
     * @OA\Get(
     *     path="/api/rankings/monthly",
     *     summary="월간 랭킹 조회",
     *     tags={"Rankings"},
     *     @OA\Parameter(
     *         name="page",
     *         in="query",
     *         description="페이지 번호",
     *         required=false,
     *         @OA\Schema(type="integer", default=1)
     *     ),
     *     @OA\Parameter(
     *         name="per_page",
     *         in="query",
     *         description="페이지당 항목 수",
     *         required=false,
     *         @OA\Schema(type="integer", default=10)
     *     ),
     *     @OA\Parameter(
     *         name="period_key",
     *         in="query",
     *         description="기간 키 (YYYY-MM 형식)",
     *         required=false,
     *         @OA\Schema(type="string")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="월간 랭킹 조회 성공",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="success"),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="result", type="array",
     *                     @OA\Items(
     *                         @OA\Property(property="rank", type="integer", example=1),
     *                         @OA\Property(property="user_id", type="integer", example=1),
     *                         @OA\Property(property="nickname", type="string", example="길동이"),
     *                         @OA\Property(property="profile_photo_url", type="string", example="이미지 URL"),
     *                         @OA\Property(property="total_points", type="integer", example=100),
     *                         @OA\Property(property="rank_change", type="integer", example=2)
     *                     )
     *                 ),
     *                 @OA\Property(property="meta", type="object",
     *                     @OA\Property(property="timestamp", type="string", example="2023-01-01T12:00:00Z"),
     *                     @OA\Property(property="processing_time", type="integer", example=35),
     *                     @OA\Property(property="pagination", type="object",
     *                         @OA\Property(property="current_page", type="integer", example=1),
     *                         @OA\Property(property="total_pages", type="integer", example=10),
     *                         @OA\Property(property="total_items", type="integer", example=100),
     *                         @OA\Property(property="per_page", type="integer", example=10)
     *                     )
     *                 )
     *             )
     *         )
     *     ),
     *     @OA\Response(response=500, description="서버 오류")
     * )
     */
    public function monthly(Request $request): JsonResponse
    {
        $perPage = $request->input('per_page', 10);
        $page = $request->input('page', 1);
        $periodKey = $request->input('period_key');

        $rankings = $this->rankingService->getMonthlyRankings($periodKey, $perPage, $page);

        $pagination = [
            'pagination' => [
                'current_page' => $rankings->currentPage(),
                'total_pages' => $rankings->lastPage(),
                'total_items' => $rankings->total(),
                'per_page' => $rankings->perPage(),
            ],
        ];

        $rankings = $rankings->map(function ($ranking) {
            return [
                'rank' => $ranking->current_rank,
                'user_id' => $ranking->user_id,
                'nickname' => $ranking->user->nickname,
                'profile_photo_url' => $ranking->user->profile_photo_url,
                'total_points' => $ranking->total_points,
                'rank_change' => $ranking->rank_change,
            ];
        });

        return ApiResponse::success($rankings, $pagination);
    }

    /**
     * @OA\Get(
     *     path="/api/rankings/total",
     *     summary="누적 랭킹 조회",
     *     tags={"Rankings"},
     *     @OA\Parameter(
     *         name="page",
     *         in="query",
     *         description="페이지 번호",
     *         required=false,
     *         @OA\Schema(type="integer", default=1)
     *     ),
     *     @OA\Parameter(
     *         name="per_page",
     *         in="query",
     *         description="페이지당 항목 수",
     *         required=false,
     *         @OA\Schema(type="integer", default=10)
     *     ),
     *     @OA\Parameter(
     *         name="period_key",
     *         in="query",
     *         description="기간 키 (YYYY-MM 형식)",
     *         required=false,
     *         @OA\Schema(type="string")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="누적 랭킹 조회 성공",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="success"),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="result", type="array",
     *                     @OA\Items(
     *                         @OA\Property(property="rank", type="integer", example=1),
     *                         @OA\Property(property="user_id", type="integer", example=1),
     *                         @OA\Property(property="nickname", type="string", example="길동이"),
     *                         @OA\Property(property="profile_photo_url", type="string", example="이미지 URL"),
     *                         @OA\Property(property="total_points", type="integer", example=450),
     *                         @OA\Property(property="rank_change", type="integer", example=0)
     *                     )
     *                 ),
     *                 @OA\Property(property="meta", type="object",
     *                     @OA\Property(property="timestamp", type="string", example="2023-01-01T12:00:00Z"),
     *                     @OA\Property(property="processing_time", type="integer", example=35),
     *                     @OA\Property(property="pagination", type="object",
     *                         @OA\Property(property="current_page", type="integer", example=1),
     *                         @OA\Property(property="total_pages", type="integer", example=10),
     *                         @OA\Property(property="total_items", type="integer", example=100),
     *                         @OA\Property(property="per_page", type="integer", example=10)
     *                     )
     *                 )
     *             )
     *         )
     *     ),
     *     @OA\Response(response=500, description="서버 오류")
     * )
     */
    public function total(Request $request): JsonResponse
    {
        $perPage = $request->input('per_page', 10);
        $page = $request->input('page', 1);
        $periodKey = $request->input('period_key');

        $rankings = $this->rankingService->getTotalRankings($periodKey, $perPage, $page);

        $pagination = [
            'pagination' => [
                'current_page' => $rankings->currentPage(),
                'total_pages' => $rankings->lastPage(),
                'total_items' => $rankings->total(),
                'per_page' => $rankings->perPage(),
            ],
        ];

        $rankings = $rankings->map(function ($ranking) {
            return [
                'rank' => $ranking->current_rank,
                'user_id' => $ranking->user_id,
                'nickname' => $ranking->user->nickname,
                'profile_photo_url' => $ranking->user->profile_photo_url,
                'total_points' => $ranking->total_points,
                'rank_change' => $ranking->rank_change,
            ];
        });

        return ApiResponse::success($rankings, $pagination);
    }

    /**
     * 사용자의 월간 랭킹 조회
     *
     * @OA\Get(
     *     path="/api/rankings/user/monthly",
     *     summary="사용자의 월간 랭킹 조회",
     *     tags={"Rankings"},
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="user_id",
     *         in="query",
     *         description="사용자 ID (없으면 현재 로그인한 사용자)",
     *         required=false,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Parameter(
     *         name="period_key",
     *         in="query",
     *         description="기간 키 (YYYY-MM 형식)",
     *         required=false,
     *         @OA\Schema(type="string")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="사용자 월간 랭킹 조회 성공",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="success"),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="result", type="object",
     *                     @OA\Property(property="rank", type="integer", example=1),
     *                     @OA\Property(property="user_id", type="integer", example=1),
     *                     @OA\Property(property="nickname", type="string", example="길동이"),
     *                     @OA\Property(property="profile_photo_url", type="string", example="이미지 URL"),
     *                     @OA\Property(property="total_points", type="integer", example=100),
     *                     @OA\Property(property="rank_change", type="integer", example=-2)
     *                 ),
     *                 @OA\Property(property="meta", type="object",
     *                     @OA\Property(property="timestamp", type="string", example="2023-01-01T12:00:00Z"),
     *                     @OA\Property(property="processing_time", type="integer", example=35)
     *                 )
     *             )
     *         )
     *     ),
     *     @OA\Response(response=404, description="사용자 랭킹을 찾을 수 없음"),
     *     @OA\Response(response=500, description="서버 오류")
     * )
     */
    public function userMonthly(Request $request): JsonResponse
    {
        $userId = $request->input('user_id', auth()->id());
        $periodKey = $request->input('period_key');

        $ranking = $this->rankingService->getUserMonthlyRanking($userId, $periodKey);

        $result = $ranking ? [
            'rank' => $ranking->current_rank,
            'user_id' => $ranking->user_id,
            'nickname' => $ranking->user->nickname,
            'profile_photo_url' => $ranking->user->profile_photo_url,
            'total_points' => $ranking->total_points,
            'rank_change' => $ranking->rank_change,
        ] : [
            'rank' => 0,
            'user_id' => auth()->id(),
            'nickname' => auth()->user()->nickname,
            'profile_photo_url' => auth()->user()->profile_photo_url,
            'total_points' => 0,
            'rank_change' => 0,
        ];
        return ApiResponse::success($result);
    }

    /**
     * @OA\Get(
     *     path="/api/rankings/user/total",
     *     summary="사용자의 누적 랭킹 조회",
     *     tags={"Rankings"},
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="user_id",
     *         in="query",
     *         description="사용자 ID (없으면 현재 로그인한 사용자)",
     *         required=false,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Parameter(
     *         name="period_key",
     *         in="query",
     *         description="기간 키 (YYYY-MM 형식)",
     *         required=false,
     *         @OA\Schema(type="string")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="사용자 누적 랭킹 조회 성공",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="success"),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="result", type="object",
     *                     @OA\Property(property="rank", type="integer", example=1),
     *                     @OA\Property(property="user_id", type="integer", example=1),
     *                     @OA\Property(property="nickname", type="string", example="길동이"),
     *                     @OA\Property(property="profile_photo_url", type="string", example="이미지 URL"),
     *                     @OA\Property(property="total_points", type="integer", example=450),
     *                     @OA\Property(property="rank_change", type="integer", example=0)
     *                 ),
     *                 @OA\Property(property="meta", type="object",
     *                     @OA\Property(property="timestamp", type="string", example="2023-01-01T12:00:00Z"),
     *                     @OA\Property(property="processing_time", type="integer", example=35)
     *                 )
     *             )
     *         )
     *     ),
     *     @OA\Response(response=404, description="사용자 랭킹을 찾을 수 없음"),
     *     @OA\Response(response=500, description="서버 오류")
     * )
     */
    public function userTotal(Request $request): JsonResponse
    {
        $userId = $request->input('user_id', auth()->id());
        $periodKey = $request->input('period_key');

        $ranking = $this->rankingService->getUserTotalRanking($userId, $periodKey);

        $result = $ranking ? [
            'rank' => $ranking->current_rank,
            'user_id' => $ranking->user_id,
            'nickname' => $ranking->user->nickname,
            'profile_photo_url' => $ranking->user->profile_photo_url,
            'total_points' => $ranking->total_points,
            'rank_change' => $ranking->rank_change,
        ] : [
            'rank' => 0,
            'user_id' => auth()->id(),
            'nickname' => auth()->user()->nickname,
            'profile_photo_url' => auth()->user()->profile_photo_url,
            'total_points' => 0,
            'rank_change' => 0,
        ];

        return ApiResponse::success($result);
    }

    /**
     * 주간 랭킹 목록 조회
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function getWeeklyRankings(Request $request)
    {
        $perPage = $request->input('per_page', 10);
        $page = $request->input('page', 1);
        $weekKey = $request->input('week_key');

        $rankings = $this->rankingService->getWeeklyRankings($weekKey, $perPage, $page);

        $pagination = [
            'pagination' => [
                'current_page' => $rankings->currentPage(),
                'total_pages' => $rankings->lastPage(),
                'total_items' => $rankings->total(),
                'per_page' => $rankings->perPage(),
            ],
        ];

        $rankings = $rankings->map(function ($ranking) {
            return [
                'rank' => $ranking->current_rank,
                'user_id' => $ranking->user_id,
                'nickname' => $ranking->user->nickname,
                'profile_photo_url' => $ranking->user->profile_photo_url,
                'total_points' => $ranking->total_points,
                'rank_change' => $ranking->rank_change,
            ];
        });

        return ApiResponse::success($rankings, $pagination);
    }

    /**
     * 사용자의 주간 랭킹 조회
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function getUserWeeklyRanking(Request $request)
    {
        $userId = $request->input('user_id', auth()->id());
        $weekKey = $request->input('week_key');

        $ranking = $this->rankingService->getUserWeeklyRanking($userId, $weekKey);

        $result = $ranking ? [
            'rank' => $ranking->current_rank,
            'user_id' => $ranking->user_id,
            'nickname' => $ranking->user->nickname,
            'profile_photo_url' => $ranking->user->profile_photo_url,
            'total_points' => $ranking->total_points,
            'rank_change' => $ranking->rank_change,
        ] : [
            'rank' => 0,
            'user_id' => auth()->id(),
            'nickname' => auth()->user()->nickname,
            'profile_photo_url' => auth()->user()->profile_photo_url,
            'total_points' => 0,
            'rank_change' => 0,
        ];

        return ApiResponse::success($result);
    }
}
