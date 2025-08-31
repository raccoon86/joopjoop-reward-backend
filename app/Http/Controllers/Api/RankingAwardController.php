<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use App\Models\InvitationPoint;
use App\Models\InvitationRankingAward;
use App\Models\RaffleEntry;
use App\Models\RaffleWinner;
use App\Models\RankingAward;
use App\Models\StampMissionWinner;
use App\Services\Ranking\InvitationRankingService;
use App\Services\Ranking\RankingService;
use Carbon\Carbon;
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
class RankingAwardController extends Controller
{
    protected RankingService $rankingService;
    protected InvitationRankingService $invitationRankingService;

    public function __construct(
        RankingService           $rankingService,
        InvitationRankingService $invitationRankingService
    )
    {
        $this->rankingService = $rankingService;
        $this->invitationRankingService = $invitationRankingService;
    }

    /**
     * 사용자 본인의 주간 랭킹 어워드 목록 조회
     *
     * @param Request $request
     * @return JsonResponse
     *
     * @OA\Get(
     *     path="/api/ranking-award/user",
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

            $awards = RankingAward::where('user_id', $user->id)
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
     *     path="/api/ranking-award/latest",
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
            $latestAward = RankingAward::weekly()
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
            $awards = RankingAward::weekly()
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
     *     path="/api/ranking-award/weekly/{weekNumber}",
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
            $awardExists = RankingAward::weekly()
                ->where('week_number', $weekNumber)
                ->exists();

            if (!$awardExists) {
                return ApiResponse::success([
                    'week_number' => $weekNumber,
                    'awards' => []
                ]);
            }

            // 해당 주차의 모든 어워드 조회
            $awards = RankingAward::weekly()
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

    /**
     * 통합 랭킹 어워드 리스트 조회
     *
     * @OA\Get(
     *     path="/api/ranking-award/awards",
     *     summary="통합 랭킹 어워드 리스트 조회",
     *     description="최근 주간 랭킹 어워드와 최근 월간 랭킹 어워드를 통합하여 제공합니다.",
     *     tags={"Ranking Awards"},
     *     @OA\Response(
     *         response=200,
     *         description="성공",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="success"),
     *             @OA\Property(
     *                 property="data",
     *                 type="object",
     *                 @OA\Property(
     *                     property="result",
     *                     type="object",
     *                     @OA\Property(
     *                         property="weekly_invitation_rankings",
     *                         type="array",
     *                         @OA\Items(
     *                             type="object",
     *                             @OA\Property(property="type", type="string", example="줍줍력 주간 랭킹 어워드"),
     *                             @OA\Property(property="user_id", type="integer", example=123),
     *                             @OA\Property(property="rank", type="integer", example=1),
     *                             @OA\Property(property="period_key", type="string", example="2023-45"),
     *                             @OA\Property(property="nickname", type="string", example="사용자")
     *                         )
     *                     ),
     *                     @OA\Property(
     *                         property="monthly_invitation_rankings",
     *                         type="array",
     *                         @OA\Items(
     *                             type="object",
     *                             @OA\Property(property="type", type="string", example="줍줍력 월간 랭킹 어워드"),
     *                             @OA\Property(property="user_id", type="integer", example=123),
     *                             @OA\Property(property="rank", type="integer", example=1),
     *                             @OA\Property(property="period_key", type="string", example="2023-45"),
     *                             @OA\Property(property="nickname", type="string", example="사용자")
     *                         )
     *                     ),
     *                     @OA\Property(
     *                         property="monthly_point_rankings",
     *                         type="array",
     *                         @OA\Items(
     *                             type="object",
     *                             @OA\Property(property="type", type="string", example="포인트 월간 랭킹 어워드"),

     *                             @OA\Property(property="user_id", type="integer", example=123),
     *                             @OA\Property(property="rank", type="integer", example=1),
     *                             @OA\Property(property="period_key", type="string", example="2023-45"),
     *                             @OA\Property(property="nickname", type="string", example="사용자")
     *                         )
     *                     )
     *                 ),
     *                 @OA\Property(
     *                     property="meta",
     *                     type="object",
     *                     @OA\Property(property="timestamp", type="string", format="date-time", example="2023-11-06T00:00:00+09:00"),
     *                     @OA\Property(property="processing_time", type="number", format="float", example=23.45)
     *                 )
     *             )
     *         )
     *     )
     * )
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function getRankingAwards(Request $request): JsonResponse
    {
        // 현재 주/월 키 또는 요청된 주/월 키 사용
        $weekKey = Carbon::now()->subWeek()->format('Y-W');
        $monthKey = Carbon::now()->subMonth()->format('Y-m');
        $limit = $request->input('limit', 10);

        try {
            // 1. 줍줍력 주간 랭킹
            $weeklyInvitationRankings = InvitationRankingAward::weekly()
                ->where('period_key', $weekKey)
                ->orderBy('ranking', 'asc')
                ->with('user:id,nickname')
                ->get()
                ->map(function ($ranking) use ($weekKey) {
                    // 주차의 시작일과 종료일 계산
                    list($year, $week) = explode('-', $weekKey);
                    $startDate = Carbon::now()
                        ->setISODate($year, $week)
                        ->startOfWeek(Carbon::MONDAY)
                        ->startOfDay();
                    $endDate = Carbon::now()
                        ->setISODate($year, $week)
                        ->endOfWeek(Carbon::SUNDAY)
                        ->endOfDay();

                    $totalInvitationMissionCount = InvitationPoint::where('user_id', $ranking->user_id)
                        ->whereNotNull('mission_id')
                        ->whereBetween('created_at', [$startDate, $endDate])
                        ->count();

                    $totalInvitationBasicCount = InvitationPoint::where('user_id', $ranking->user_id)
                        ->whereNull('mission_id')
                        ->whereBetween('created_at', [$startDate, $endDate])
                        ->count();

                    // 미션 포인트와 기본 포인트를 분리하여 계산
                    $missionInvitationPoints = InvitationPoint::where('user_id', $ranking->user_id)
                        ->whereNotNull('mission_id')
                        ->whereBetween('created_at', [$startDate, $endDate])
                        ->sum('points');

                    $basicInvitationPoints = InvitationPoint::where('user_id', $ranking->user_id)
                        ->whereNull('mission_id')
                        ->whereBetween('created_at', [$startDate, $endDate])
                        ->sum('points');

                    $invitationAwardCount = InvitationRankingAward::where('user_id', $ranking->user_id)->count();
                    $pointAwardCount = RankingAward::where('user_id', $ranking->user_id)->count();

                    $totalAwardCount = $invitationAwardCount + $pointAwardCount;
                    // 미션 포인트는 110포인트를 1포인트로 환산하여 계산
                    $totalInvitationPoints = $missionInvitationPoints + $basicInvitationPoints;

                    return [
                        'type' => '줍줍력 주간 랭킹 어워드',
                        'rank' => $ranking->ranking,
                        'user_id' => $ranking->user_id,
                        'period_key' => $ranking->period_key,
                        'nickname' => $ranking->user->nickname,
                        'points_awarded' => $ranking->points_awarded,
                        'total_points' => $ranking->total_points,
                        'invitation_mission_count' => $totalInvitationMissionCount,
                        'invitation_basic_count' => $totalInvitationBasicCount,
                        'invitation_total_points' => $totalInvitationPoints,
                        'invitation_award_count' => $invitationAwardCount,
                        'point_award_count' => $pointAwardCount,
                        'total_award_count' => $totalAwardCount,
                    ];
                });

            // 2. 줍줍력 월간 랭킹
            $monthlyInvitationRankings = InvitationRankingAward::monthly()
                ->when($monthKey, function ($query) use ($monthKey) {
                    return $query->where('period_key', $monthKey);
                })
                ->orderBy('ranking', 'asc')
                ->with('user:id,nickname,profile_photo_url')
                ->limit($limit)
                ->get()
                ->map(function ($ranking) {

                    return [
                        'type' => '줍줍력 월간 랭킹 어워드',
                        'rank' => $ranking->ranking,
                        'user_id' => $ranking->user_id,
                        'period_key' => $ranking->period_key,
                        'nickname' => $ranking->user->nickname,
                    ];
                });

            // 3. 포인트 월간 랭킹
            $monthlyPointRankings = RankingAward::monthly()
                ->when($monthKey, function ($query) use ($monthKey) {
                    return $query->where('period_key', $monthKey);
                })
                ->orderBy('ranking', 'asc')
                ->with('user:id,nickname,profile_photo_url')
                ->get()
                ->map(function ($ranking) {
                    return [
                        'type' => '포인트 월간 랭킹 어워드',
                        'rank' => $ranking->ranking,
                        'user_id' => $ranking->user_id,
                        'period_key' => $ranking->period_key,
                        'nickname' => $ranking->user->nickname,
                        'points_awarded' => $ranking->points_awarded,
                    ];
                });

            // 모든 랭킹을 하나의 컬렉션으로 합치기
            $result = [
                'weekly_invitation_rankings' => $weeklyInvitationRankings,
                'monthly_invitation_rankings' => $monthlyInvitationRankings,
                'monthly_point_rankings' => $monthlyPointRankings
            ];

            return ApiResponse::success($result);
        } catch (\Exception $e) {
            Log::error('통합 랭킹 어워드 목록 조회 실패', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return ApiResponse::error(null, '랭킹 어워드 목록 조회 중 오류가 발생했습니다');
        }
    }

    /**
     * 통합 랭킹 어워드 상세 조회
     *
     * @OA\Get(
     *     path="/api/ranking-award/awards/detail",
     *     summary="통합 랭킹 어워드 상세 조회",
     *     description="최근 주간 랭킹 어워드와 최근 월간 랭킹 어워드를 통합하여 제공합니다.",
     *     tags={"Ranking Awards"},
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
     *         description="페이지 당 아이템 수",
     *         required=false,
     *         @OA\Schema(type="integer", default=10)
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="성공",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="success"),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="result", type="object",
     *                     @OA\Property(property="weekly_invitation_rankings", type="array",
     *                         @OA\Items(type="object",
     *                             @OA\Property(property="type", type="string", example="줍줍력 주간 랭킹 어워드"),
     *                             @OA\Property(property="user_id", type="integer", example=123),
     *                             @OA\Property(property="rank", type="integer", example=1),
     *                             @OA\Property(property="period_key", type="string", example="2023-45"),
     *                             @OA\Property(property="nickname", type="string", example="사용자"),
     *                             @OA\Property(property="points_awarded", type="integer", example=1000),
     *                             @OA\Property(property="total_points", type="integer", example=1000),
     *                             @OA\Property(property="invitation_mission_count", type="integer", example=10),
     *                             @OA\Property(property="invitation_basic_count", type="integer", example=10),
     *                             @OA\Property(property="invitation_total_points", type="integer", example=1000)
     *                         )
     *                     ),
     *                     @OA\Property(property="monthly_invitation_rankings", type="array",
     *                         @OA\Items(type="object",
     *                             @OA\Property(property="type", type="string", example="줍줍력 월간 랭킹 어워드"),
     *                             @OA\Property(property="user_id", type="integer", example=123),
     *                             @OA\Property(property="rank", type="integer", example=1),
     *                             @OA\Property(property="period_key", type="string", example="2023-45"),
     *                             @OA\Property(property="nickname", type="string", example="사용자"),
     *                             @OA\Property(property="points_awarded", type="integer", example=1000),
     *                             @OA\Property(property="total_points", type="integer", example=1000),
     *                             @OA\Property(property="invitation_mission_count", type="integer", example=10),
     *                             @OA\Property(property="invitation_basic_count", type="integer", example=10),
     *                             @OA\Property(property="invitation_total_points", type="integer", example=1000)
     *                         )
     *                     ),
     *                     @OA\Property(property="monthly_point_rankings", type="array",
     *                         @OA\Items(type="object",
     *                             @OA\Property(property="type", type="string", example="포인트 월간 랭킹 어워드"),
     *                             @OA\Property(property="user_id", type="integer", example=123),
     *                             @OA\Property(property="rank", type="integer", example=1),
     *                             @OA\Property(property="period_key", type="string", example="2023-45"),
     *                             @OA\Property(property="nickname", type="string", example="사용자"),
     *                             @OA\Property(property="points_awarded", type="integer", example=1000)
     *                         )
     *                     )
     *                 ),
     *                 @OA\Property(property="meta", type="object",
     *                    @OA\Property(property="pagination", type="object",
     *                        @OA\Property(property="current_page", type="integer"),
     *                        @OA\Property(property="last_page", type="integer"),
     *                        @OA\Property(property="per_page", type="integer"),
     *                        @OA\Property(property="total", type="integer")
     *                    ),
     *                    @OA\Property(property="timestamp", type="string"),
     *                    @OA\Property(property="processing_time", type="integer")
     *                )
     *             )
     *         )
     *     )
     * )
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function getAwardsDetail(Request $request): JsonResponse
    {
        // 현재 주/월 키 또는 요청된 주/월 키 사용
        $weekKey = Carbon::now()->subWeek()->format('Y-W');
        $monthKey = Carbon::now()->subMonth()->format('Y-m');
        $limit = $request->input('limit', 10);

        try {
            // 1. 줍줍력 주간 랭킹
            $weeklyInvitationRankings = InvitationRankingAward::weekly()
                ->when($weekKey, function ($query) use ($weekKey) {
                    return $query->where('period_key', $weekKey);
                })
                ->orderBy('ranking', 'asc')
                ->with('user:id,nickname')
                ->get()
                ->map(function ($ranking) use ($weekKey) {
                    // 주차의 시작일과 종료일 계산
                    list($year, $week) = explode('-', $weekKey);
                    $startDate = Carbon::now()
                        ->setISODate($year, $week)
                        ->startOfWeek(Carbon::MONDAY)
                        ->startOfDay();
                    $endDate = Carbon::now()
                        ->setISODate($year, $week)
                        ->endOfWeek(Carbon::SUNDAY)
                        ->endOfDay();

                    $totalInvitationMissionCount = InvitationPoint::where('user_id', $ranking->user_id)
                        ->whereNotNull('mission_id')
                        ->whereBetween('created_at', [$startDate, $endDate])
                        ->count();

                    $totalInvitationBasicCount = InvitationPoint::where('user_id', $ranking->user_id)
                        ->whereNull('mission_id')
                        ->whereBetween('created_at', [$startDate, $endDate])
                        ->count();

                    // 미션 포인트와 기본 포인트를 분리하여 계산
                    $missionInvitationPoints = InvitationPoint::where('user_id', $ranking->user_id)
                        ->whereNotNull('mission_id')
                        ->whereBetween('created_at', [$startDate, $endDate])
                        ->sum('points');

                    $basicInvitationPoints = InvitationPoint::where('user_id', $ranking->user_id)
                        ->whereNull('mission_id')
                        ->whereBetween('created_at', [$startDate, $endDate])
                        ->sum('points');

                    $invitationAwardCount = InvitationRankingAward::where('user_id', $ranking->user_id)->count();
                    $pointAwardCount = RankingAward::where('user_id', $ranking->user_id)->count();

                    $totalAwardCount = $invitationAwardCount + $pointAwardCount;
                    // 미션 포인트는 110포인트를 1포인트로 환산하여 계산
                    $totalInvitationPoints = ($missionInvitationPoints / 110) + $basicInvitationPoints;

                    return [
                        'type' => '줍줍력 주간 랭킹 어워드',
                        'rank' => $ranking->ranking,
                        'user_id' => $ranking->user_id,
                        'period_key' => $ranking->period_key,
                        'nickname' => $ranking->user->nickname,
                        'points_awarded' => $ranking->points_awarded,
                        'total_points' => $ranking->total_points,
                        'invitation_mission_count' => $totalInvitationMissionCount,
                        'invitation_basic_count' => $totalInvitationBasicCount,
                        'invitation_total_points' => $totalInvitationPoints,
                        'invitation_award_count' => $invitationAwardCount,
                        'point_award_count' => $pointAwardCount,
                        'total_award_count' => $totalAwardCount,
                    ];
                });

            // 2. 줍줍력 월간 랭킹
            $monthlyInvitationRankings = InvitationRankingAward::monthly()
                ->when($monthKey, function ($query) use ($monthKey) {
                    return $query->where('period_key', $monthKey);
                })
                ->orderBy('ranking', 'asc')
                ->with('user:id,nickname,profile_photo_url')
                ->limit($limit)
                ->get()
                ->map(function ($ranking) {

                    // 유저의 초대 수 조회
                    $totalInvitationMissionCount = InvitationPoint::where('user_id', $ranking->user_id)->whereNotNull('mission_id')->count();
                    $totalInvitationBasicCount = InvitationPoint::where('user_id', $ranking->user_id)->whereNull('mission_id')->count();
                    // 미션 포인트와 기본 포인트를 분리하여 계산
                    $missionInvitationPoints = InvitationPoint::where('user_id', $ranking->user_id)
                        ->whereNotNull('mission_id')
                        ->sum('points');
                    $basicInvitationPoints = InvitationPoint::where('user_id', $ranking->user_id)
                        ->whereNull('mission_id')
                        ->sum('points');

                    $invitationAwardCount = InvitationRankingAward::where('user_id', $ranking->user_id)->count();
                    $pointAwardCount = RankingAward::where('user_id', $ranking->user_id)->count();
                    $totalAwardCount = $invitationAwardCount + $pointAwardCount;

                    // 미션 포인트는 110포인트를 1포인트로 환산하여 계산
                    $totalInvitationPoints = ($missionInvitationPoints / 110) + $basicInvitationPoints;

                    return [
                        'type' => '줍줍력 월간 랭킹 어워드',
                        'rank' => $ranking->ranking,
                        'user_id' => $ranking->user_id,
                        'period_key' => $ranking->period_key,
                        'nickname' => $ranking->user->nickname,
                        'points_awarded' => $ranking->points_awarded,
                        'total_points' => $ranking->total_points,
                        'invitation_mission_count' => $totalInvitationMissionCount,
                        'invitation_basic_count' => $totalInvitationBasicCount,
                        'invitation_total_points' => $totalInvitationPoints,
                        'invitation_award_count' => $invitationAwardCount,
                        'point_award_count' => $pointAwardCount,
                        'total_award_count' => $totalAwardCount,
                    ];
                });

            // 3. 포인트 월간 랭킹
            $monthlyPointRankings = RankingAward::monthly()
                ->when($monthKey, function ($query) use ($monthKey) {
                    return $query->where('period_key', $monthKey);
                })
                ->orderBy('ranking', 'asc')
                ->with('user:id,nickname,profile_photo_url')
                ->get()
                ->map(function ($ranking) {
                    // 유저의 초대 수 조회
                    $totalInvitationMissionCount = InvitationPoint::where('user_id', $ranking->user_id)->whereNotNull('mission_id')->count();
                    $totalInvitationBasicCount = InvitationPoint::where('user_id', $ranking->user_id)->whereNull('mission_id')->count();
                    // 미션 포인트와 기본 포인트를 분리하여 계산
                    $missionInvitationPoints = InvitationPoint::where('user_id', $ranking->user_id)
                        ->whereNotNull('mission_id')
                        ->sum('points');
                    $basicInvitationPoints = InvitationPoint::where('user_id', $ranking->user_id)
                        ->whereNull('mission_id')
                        ->sum('points');

                    $invitationAwardCount = InvitationRankingAward::where('user_id', $ranking->user_id)->count();
                    $pointAwardCount = RankingAward::where('user_id', $ranking->user_id)->count();
                    $totalAwardCount = $invitationAwardCount + $pointAwardCount;

                    // 미션 포인트는 110포인트를 1포인트로 환산하여 계산
                    $totalInvitationPoints = ($missionInvitationPoints / 110) + $basicInvitationPoints;

                    return [
                        'type' => '월간 랭킹 어워드',
                        'rank' => $ranking->ranking,
                        'user_id' => $ranking->user_id,
                        'period_key' => $ranking->period_key,
                        'nickname' => $ranking->user->nickname,
                        'user_profile' => $ranking->user->profile_photo_url,
                        'points_awarded' => $ranking->points_awarded,
                        'total_points' => $ranking->total_points,
                        'invitation_mission_count' => $totalInvitationMissionCount,
                        'invitation_basic_count' => $totalInvitationBasicCount,
                        'invitation_total_points' => $totalInvitationPoints,
                        'invitation_award_count' => $invitationAwardCount,
                        'point_award_count' => $pointAwardCount,
                        'total_award_count' => $totalAwardCount,
                    ];
                });


            // 랜덤 추천 어워드 조회
            $totalRaffleEntryCount = RaffleEntry::sum('entries_count');
            $raffleAwards = RaffleWinner::whereMonth('awarded_at', Carbon::now()->month)->get();
            $raffleAwards = $raffleAwards->map(function ($raffleAward) {
                return [
                    'voucher_name' => $raffleAward->raffle->voucher->name,
                    'voucher_image_url' => $raffleAward->raffle->voucher->image_url,
                    'voucher_value' => $raffleAward->raffle->voucher_value,
                    'raffle_episode' => $raffleAward->raffle->episode,
                    'nickname' => $raffleAward->user->nickname,
                    'entries_count' => $raffleAward->entry->entries_count,
                ];
            });

            // stamp 조회
            $stampPerPage = $request->input('per_page', 10);
            $stampCurrentPage = $request->input('page', 1);
            $stampAwards = StampMissionWinner::orderBy('won_at', 'desc')->paginate($stampPerPage, ['*'], 'page', $stampCurrentPage);

            // 스탬프 데이터를 변환하되, 페이지네이션 객체는 유지
            $stampData = $stampAwards->map(function ($stampAward) {
                return [
                    'stamp_date' => $stampAward->won_at,
                    'user_profile' => $stampAward->user->profile_photo_url,
                    'nickname' => $stampAward->user->nickname,
                    'reward_points' => $stampAward->reward_points,
                ];
            });

            // 모든 랭킹을 하나의 컬렉션으로 합치기
            $result = [
                'weekly_invitation_rankings' => $weeklyInvitationRankings,
                'monthly_invitation_rankings' => $monthlyInvitationRankings,
                'monthly_point_rankings' => $monthlyPointRankings,
                'total_raffle_entry_count' => (int)$totalRaffleEntryCount,
                'raffle_awards' => $raffleAwards,
                'stamp_awards' => $stampData,
            ];

            // 페이지네이션 메타 정보를 ApiResponse가 이해할 수 있는 형식으로 추가
            $meta = ApiResponse::getPaginationMeta($stampAwards);

            return ApiResponse::success($result, $meta);
        } catch (\Exception $e) {
            Log::error('통합 랭킹 어워드 목록 조회 실패', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return ApiResponse::error(null, '랭킹 어워드 목록 조회 중 오류가 발생했습니다');
        }
    }
}
