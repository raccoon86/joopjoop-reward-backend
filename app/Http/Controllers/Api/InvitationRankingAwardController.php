<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use App\Models\InvitationRankingAward;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

/**
 * @OA\Tag(
 *     name="Ranking Awards",
 *     description="주간 랭킹 어워드 관련 API"
 * )
 */
class InvitationRankingAwardController extends Controller
{
    /**
     * 사용자 본인의 주간 랭킹 어워드 목록 조회
     *
     * @param Request $request
     * @return JsonResponse
     *
     * @OA\Get(
     *     path="/api/invitation-award/user",
     *     summary="사용자 본인의 주간 랭킹 어워드 목록 조회",
     *     description="로그인한 사용자의 주간 랭킹 어워드 목록을 페이지네이션으로 제공합니다.",
     *     tags={"Ranking Awards"},
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="limit",
     *         in="query",
     *         description="페이지당 항목 수",
     *         required=false,
     *         @OA\Schema(
     *             type="integer",
     *             default=10
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="성공",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="success"),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="result", type="object",
     *                     @OA\Property(property="awards", type="array",
     *                         @OA\Items(type="object",
     *                             @OA\Property(property="id", type="integer", example=1),
     *                             @OA\Property(property="user_id", type="integer", example=123),
     *                             @OA\Property(property="period_type", type="string", example="weekly"),
     *                             @OA\Property(property="period_key", type="string", example="2023-45"),
     *                             @OA\Property(property="ranking", type="integer", example=1),
     *                             @OA\Property(property="points_awarded", type="integer", example=3000),
     *                             @OA\Property(property="week_number", type="integer", example=45),
     *                             @OA\Property(property="created_at", type="string", format="date-time", example="2023-11-06 00:00:00"),
     *                             @OA\Property(property="updated_at", type="string", format="date-time", example="2023-11-06 00:00:00")
     *                         )
     *                     ),
     *                     @OA\Property(property="user", type="object",
     *                         @OA\Property(property="id", type="integer", example=123),
     *                         @OA\Property(property="nickname", type="string", example="사용자")
     *                     )
     *                 ),
     *                 @OA\Property(property="meta", type="object",
     *                     @OA\Property(property="pagination", type="object",
     *                         @OA\Property(property="current_page", type="integer", example=1),
     *                         @OA\Property(property="total_pages", type="integer", example=5),
     *                         @OA\Property(property="total_items", type="integer", example=45),
     *                         @OA\Property(property="per_page", type="integer", example=10)
     *                     ),
     *                     @OA\Property(property="timestamp", type="string", format="date-time", example="2023-11-06T00:00:00+09:00"),
     *                     @OA\Property(property="processing_time", type="number", format="float", example=23.45)
     *                 )
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=401,
     *         description="인증 오류",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="error"),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="result", type="null"),
     *                 @OA\Property(property="error", type="string", example="인증되지 않은 사용자입니다."),
     *                 @OA\Property(property="meta", type="object")
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=500,
     *         description="서버 오류",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="error"),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="result", type="null"),
     *                 @OA\Property(property="error", type="string", example="어워드 목록 조회 중 오류가 발생했습니다"),
     *                 @OA\Property(property="meta", type="object")
     *             )
     *         )
     *     )
     * )
     */
    public function getUserAwards(Request $request): JsonResponse
    {
        try {
            $user = Auth::user();
            $limit = $request->input('limit', 10);

            $awards = InvitationRankingAward::where('user_id', $user->id)
                ->weekly()
                ->orderBy('week_number', 'desc')
                ->orderBy('created_at', 'desc')
                ->paginate($limit);

            $result = [
                'awards' => $awards,
                'user' => [
                    'id' => $user->id,
                    'nickname' => $user->nickname,
                ]
            ];

            return ApiResponse::success($result);
        } catch (\Exception $e) {
            Log::error('주간 랭킹 어워드 목록 조회 실패', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return ApiResponse::error(null, '어워드 목록 조회 중 오류가 발생했습니다');
        }
    }

    /**
     * 최근 주간 랭킹 어워드 수상자 목록 조회
     *
     * @param Request $request
     * @return JsonResponse
     *
     * @OA\Get(
     *     path="/api/invitation-award/latest",
     *     summary="최근 주간 랭킹 어워드 수상자 목록 조회",
     *     description="가장 최근 주차의 랭킹 어워드 수상자 목록을 제공합니다.",
     *     tags={"Ranking Awards"},
     *     @OA\Response(
     *         response=200,
     *         description="성공",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="success"),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="result", type="object",
     *                     @OA\Property(property="week_number", type="integer", example=45),
     *                     @OA\Property(property="period_key", type="string", example="2023-45"),
     *                     @OA\Property(property="awards", type="array",
     *                         @OA\Items(type="object",
     *                             @OA\Property(property="ranking", type="integer", example=1),
     *                             @OA\Property(property="points_awarded", type="integer", example=3000),
     *                             @OA\Property(property="user", type="object",
     *                                 @OA\Property(property="id", type="integer", example=123),
     *                                 @OA\Property(property="nickname", type="string", example="사용자"),
     *                                 @OA\Property(property="profile_image", type="string", example="https://example.com/image.jpg")
     *                             )
     *                         )
     *                     )
     *                 ),
     *                 @OA\Property(property="meta", type="object",
     *                     @OA\Property(property="timestamp", type="string", format="date-time", example="2023-11-06T00:00:00+09:00"),
     *                     @OA\Property(property="processing_time", type="number", format="float", example=23.45)
     *                 )
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=500,
     *         description="서버 오류",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="error"),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="result", type="null"),
     *                 @OA\Property(property="error", type="string", example="어워드 조회 중 오류가 발생했습니다"),
     *                 @OA\Property(property="meta", type="object")
     *             )
     *         )
     *     )
     * )
     */
    public function getLatestAwards(Request $request): JsonResponse
    {
        try {
            // 가장 최근 주차 정보 조회
            $latestAward = InvitationRankingAward::weekly()
                ->orderBy('created_at', 'desc')
                ->first();

            if (!$latestAward) {
                return ApiResponse::success([
                    'week_number' => null,
                    'period_key' => null,
                    'awards' => []
                ]);
            }

            $periodKey = $latestAward->period_key;
            $weekNumber = $latestAward->week_number;

            // 해당 주차의 모든 어워드 조회
            $awards = InvitationRankingAward::weekly()
                ->forPeriod($periodKey)
                ->with(['user:id,nickname,profile_image'])
                ->orderBy('ranking')
                ->get()
                ->map(function ($award) {
                    return [
                        'ranking' => $award->ranking,
                        'points_awarded' => $award->points_awarded,
                        'user' => $award->user ? [
                            'id' => $award->user->id,
                            'nickname' => $award->user->nickname,
                            'profile_image' => $award->user->profile_image
                        ] : null
                    ];
                });

            $result = [
                'week_number' => $weekNumber,
                'period_key' => $periodKey,
                'awards' => $awards
            ];

            return ApiResponse::success($result);
        } catch (\Exception $e) {
            Log::error('최근 주간 랭킹 어워드 조회 실패', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return ApiResponse::error(null, '어워드 조회 중 오류가 발생했습니다');
        }
    }

    /**
     * 특정 주차의 주간 랭킹 어워드 조회
     *
     * @param Request $request
     * @param int $weekNumber 주차 번호
     * @return JsonResponse
     *
     * @OA\Get(
     *     path="/api/invitation-award/weekly/{weekNumber}",
     *     summary="특정 주차의 주간 랭킹 어워드 조회",
     *     description="지정된 주차의 랭킹 어워드 수상자 목록을 제공합니다.",
     *     tags={"Ranking Awards"},
     *     @OA\Parameter(
     *         name="weekNumber",
     *         in="path",
     *         description="조회할 주차 번호",
     *         required=true,
     *         @OA\Schema(
     *             type="integer",
     *             format="int64"
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="성공",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="success"),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="result", type="object",
     *                     @OA\Property(property="week_number", type="integer", example=45),
     *                     @OA\Property(property="period_key", type="string", example="2023-45"),
     *                     @OA\Property(property="awards", type="array",
     *                         @OA\Items(type="object",
     *                             @OA\Property(property="ranking", type="integer", example=1),
     *                             @OA\Property(property="points_awarded", type="integer", example=3000),
     *                             @OA\Property(property="user", type="object",
     *                                 @OA\Property(property="id", type="integer", example=123),
     *                                 @OA\Property(property="nickname", type="string", example="사용자"),
     *                                 @OA\Property(property="profile_image", type="string", example="https://example.com/image.jpg")
     *                             )
     *                         )
     *                     )
     *                 ),
     *                 @OA\Property(property="meta", type="object",
     *                     @OA\Property(property="timestamp", type="string", format="date-time", example="2023-11-06T00:00:00+09:00"),
     *                     @OA\Property(property="processing_time", type="number", format="float", example=23.45)
     *                 )
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=500,
     *         description="서버 오류",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="error"),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="result", type="null"),
     *                 @OA\Property(property="error", type="string", example="어워드 조회 중 오류가 발생했습니다"),
     *                 @OA\Property(property="meta", type="object")
     *             )
     *         )
     *     )
     * )
     */
    public function getWeeklyAwards(Request $request, int $weekNumber): JsonResponse
    {
        try {
            // 해당 주차의 어워드 존재 여부 확인
            $awardExists = InvitationRankingAward::weekly()
                ->where('week_number', $weekNumber)
                ->exists();

            if (!$awardExists) {
                return ApiResponse::success([
                    'week_number' => $weekNumber,
                    'awards' => []
                ]);
            }

            // 해당 주차의 모든 어워드 조회
            $awards = InvitationRankingAward::weekly()
                ->where('week_number', $weekNumber)
                ->with(['user:id,nickname,profile_image'])
                ->orderBy('ranking')
                ->get()
                ->map(function ($award) {
                    return [
                        'ranking' => $award->ranking,
                        'points_awarded' => $award->points_awarded,
                        'user' => $award->user ? [
                            'id' => $award->user->id,
                            'nickname' => $award->user->nickname,
                            'profile_image' => $award->user->profile_image
                        ] : null
                    ];
                });

            $result = [
                'week_number' => $weekNumber,
                'period_key' => $awards->first()['period_key'] ?? null,
                'awards' => $awards
            ];

            return ApiResponse::success($result);
        } catch (\Exception $e) {
            Log::error('주간 랭킹 어워드 조회 실패', [
                'week_number' => $weekNumber,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return ApiResponse::error(null, '어워드 조회 중 오류가 발생했습니다');
        }
    }
}
