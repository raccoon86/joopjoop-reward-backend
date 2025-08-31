<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use App\Services\Ranking\InvitationRankingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class InvitationRankingController extends Controller
{
    /**
     * 초대 랭킹 서비스
     *
     * @var InvitationRankingService
     */
    protected $invitationRankingService;

    /**
     * 컨트롤러 인스턴스 생성
     *
     * @param InvitationRankingService $invitationRankingService
     * @return void
     */
    public function __construct(InvitationRankingService $invitationRankingService)
    {
        $this->invitationRankingService = $invitationRankingService;

        // 내 랭킹 조회 API만 인증 미들웨어 적용
        $this->middleware('auth:api')->only([
            'getMyWeeklyRanking',
            'getMyMonthlyRanking'
        ]);
    }

    /**
     * 주간 랭킹 목록 조회 (전체)
     *
     * @OA\Get(
     *     path="/api/invitation/rankings/weekly",
     *     summary="주간 초대 랭킹 목록 조회",
     *     tags={"Invitation Rankings"},
     *     @OA\Parameter(
     *         name="page",
     *         in="query",
     *         description="페이지 번호 (기본값: 1)",
     *         required=false,
     *         @OA\Schema(type="integer", default=1)
     *     ),
     *     @OA\Parameter(
     *         name="per_page",
     *         in="query",
     *         description="페이지당 랭킹 개수 (기본값: 10)",
     *         required=false,
     *         @OA\Schema(type="integer", default=10)
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="주간 랭킹 목록 조회 성공",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="success"),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="result", type="array",
     *                     @OA\Items(type="object",
     *                         @OA\Property(property="rank", type="integer", example=1),
     *                         @OA\Property(property="user_id", type="integer", example=123),
     *                         @OA\Property(property="nickname", type="string", example="사용자01"),
     *                         @OA\Property(property="profile_photo_url", type="string", example="https://example.com/profile.jpg"),
     *                         @OA\Property(property="points", type="integer", example=500),
     *                         @OA\Property(property="rank_change", type="integer", example=2)
     *                     )
     *                 ),
     *                 @OA\Property(property="meta", type="object",
     *                     @OA\Property(property="timestamp", type="string", example="2025-01-06T12:00:30Z"),
     *                     @OA\Property(property="processing_time", type="integer", example=35),
     *                     @OA\Property(property="pagination", type="object",
     *                         @OA\Property(property="total", type="integer", example=100),
     *                         @OA\Property(property="per_page", type="integer", example=10),
     *                         @OA\Property(property="current_page", type="integer", example=1),
     *                         @OA\Property(property="total_pages", type="integer", example=10)
     *                     )
     *                 )
     *             )
     *         )
     *     )
     * )
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function getWeeklyRankings(Request $request): JsonResponse
    {
        $page = $request->input('page', 1);
        $perPage = $request->input('per_page', 10);

        $rankings = $this->invitationRankingService->getWeeklyRankings(null, $perPage, $page);

        $formattedRankings = $rankings->map(function ($ranking) {
            return [
                'rank' => $ranking->current_rank,
                'user_id' => $ranking->user_id,
                'nickname' => $ranking->user->nickname,
                'profile_photo_url' => $ranking->user->profile_photo_url,
                'points' => $ranking->total_points,
                'rank_change' => $ranking->rank_change
            ];
        });

        return ApiResponse::success(['rankings' => $formattedRankings]);
    }

    /**
     * 내 주간 랭킹 조회
     *
     * @OA\Get(
     *     path="/api/invitation/rankings/weekly/me",
     *     summary="내 주간 초대 랭킹 조회",
     *     tags={"Invitation Rankings"},
     *     security={{"bearerAuth":{}}},
     *     @OA\Response(
     *         response=200,
     *         description="내 주간 랭킹 조회 성공",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="success"),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="result", type="object",
     *                     @OA\Property(property="rank", type="integer", example=1),
     *                     @OA\Property(property="user_id", type="integer", example=123),
     *                     @OA\Property(property="nickname", type="string", example="사용자01"),
     *                     @OA\Property(property="profile_photo_url", type="string", example="https://example.com/profile.jpg"),
     *                     @OA\Property(property="points", type="integer", example=500),
     *                     @OA\Property(property="rank_change", type="integer", example=2)
     *                 ),
     *                 @OA\Property(property="meta", type="object",
     *                     @OA\Property(property="timestamp", type="string", example="2025-01-06T12:00:30Z"),
     *                     @OA\Property(property="processing_time", type="integer", example=35),
     *                 )
     *             )
     *         )
     *     )
     * )
     *
     * @return JsonResponse
     */
    public function getMyWeeklyRanking(): JsonResponse
    {
        $user = Auth::user();
        $myRanking = $this->invitationRankingService->getUserWeeklyRanking($user->id);

        $result = $myRanking ? [
            'rank' => $myRanking->current_rank,
            'user_id' => $myRanking->user_id,
            'nickname' => $myRanking->user->nickname,
            'points' => $myRanking->total_points,
            'profile_photo_url' => $myRanking->user->profile_photo_url,
            'rank_change' => $myRanking->rank_change
        ] : [
            'rank' => 0,
            'user_id' => $user->id,
            'nickname' => $user->nickname,
            'profile_photo_url' => $user->profile_photo_url,
            'points' => 0,
            'rank_change' => 0
        ];

        return ApiResponse::success(['my_ranking' => $result]);
    }

    /**
     * 월간 랭킹 목록 조회 (전체)
     *
     * @OA\Get(
     *     path="/api/invitation/rankings/monthly",
     *     summary="월간 초대 랭킹 목록 조회",
     *     tags={"Invitation Rankings"},
     *     @OA\Parameter(
     *         name="page",
     *         in="query",
     *         description="페이지 번호 (기본값: 1)",
     *         required=false,
     *         @OA\Schema(type="integer", default=1)
     *     ),
     *     @OA\Parameter(
     *         name="per_page",
     *         in="query",
     *         description="페이지당 랭킹 개수 (기본값: 10)",
     *         required=false,
     *         @OA\Schema(type="integer", default=10)
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="월간 랭킹 목록 조회 성공",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="success"),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="result", type="array",
     *                     @OA\Items(type="object",
     *                         @OA\Property(property="rank", type="integer", example=1),
     *                         @OA\Property(property="user_id", type="integer", example=123),
     *                         @OA\Property(property="nickname", type="string", example="사용자01"),
     *                         @OA\Property(property="profile_photo_url", type="string", example="https://example.com/profile.jpg"),
     *                         @OA\Property(property="points", type="integer", example=500),
     *                         @OA\Property(property="rank_change", type="integer", example=2)
     *                     )
     *                 ),
     *                 @OA\Property(property="meta", type="object",
     *                     @OA\Property(property="timestamp", type="string", example="2025-01-06T12:00:30Z"),
     *                     @OA\Property(property="processing_time", type="integer", example=35),
     *                     @OA\Property(property="pagination", type="object",
     *                         @OA\Property(property="total", type="integer", example=100),
     *                         @OA\Property(property="per_page", type="integer", example=10),
     *                         @OA\Property(property="current_page", type="integer", example=1),
     *                         @OA\Property(property="total_pages", type="integer", example=10)
     *                     )
     *                 )
     *             )
     *         )
     *     )
     * )
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function getMonthlyRankings(Request $request): JsonResponse
    {
        $page = $request->input('page', 1);
        $perPage = $request->input('per_page', 10);

        $rankings = $this->invitationRankingService->getMonthlyRankings(null, $perPage, $page);

        $formattedRankings = $rankings->map(function ($ranking) {
            return [
                'rank' => $ranking->current_rank,
                'user_id' => $ranking->user_id,
                'nickname' => $ranking->user->nickname,
                'profile_photo_url' => $ranking->user->profile_photo_url,
                'points' => $ranking->total_points,
                'rank_change' => $ranking->rank_change
            ];
        });

        return ApiResponse::success(['rankings' => $formattedRankings]);
    }

    /**
     * 내 월간 랭킹 조회
     *
     * @OA\Get(
     *     path="/api/invitation/rankings/monthly/me",
     *     summary="내 월간 초대 랭킹 조회",
     *     tags={"Invitation Rankings"},
     *     security={{"bearerAuth":{}}},
     *     @OA\Response(
     *         response=200,
     *         description="내 월간 랭킹 조회 성공",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="success"),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="result", type="object",
     *                     @OA\Property(property="rank", type="integer", example=15),
     *                     @OA\Property(property="user_id", type="integer", example=123),
     *                     @OA\Property(property="nickname", type="string", example="사용자01"),
     *                     @OA\Property(property="points", type="integer", example=100),
     *                     @OA\Property(property="profile_photo_url", type="string", example="https://example.com/profile.jpg"),
     *                     @OA\Property(property="rank_change", type="integer", example=-3)
     *                 ),
     *                 @OA\Property(property="meta", type="object",
     *                     @OA\Property(property="timestamp", type="string", example="2025-01-06T12:00:30Z"),
     *                     @OA\Property(property="processing_time", type="integer", example=35),
     *                 )
     *             )
     *         )
     *     )
     * )
     *
     * @return JsonResponse
     */
    public function getMyMonthlyRanking(): JsonResponse
    {
        $user = Auth::user();
        $myRanking = $this->invitationRankingService->getUserMonthlyRanking($user->id);

        $result = $myRanking ? [
            'rank' => $myRanking->current_rank,
            'user_id' => $myRanking->user_id,
            'nickname' => $myRanking->user->nickname,
            'points' => $myRanking->total_points,
            'profile_photo_url' => $myRanking->user->profile_photo_url,
            'rank_change' => $myRanking->rank_change
        ] : [
            'rank' => 0,
            'user_id' => $user->id,
            'nickname' => $user->nickname,
            'profile_photo_url' => $user->profile_photo_url,
            'points' => 0,
            'rank_change' => 0
        ];

        return ApiResponse::success(['my_ranking' => $result]);
    }
}
