<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\Admin\Award\AwardResource;
use App\Http\Responses\ApiResponse;
use App\Services\Award\AwardService;
use Carbon\Carbon;
use Illuminate\Http\Request;

class AwardController extends Controller
{
    public function __construct(
        private readonly AwardService $awardService
    ) {}

    /**
     * @OA\Get(
     *     path="/api/admin/awards/weekly-invite",
     *     summary="현재 주간 초대 랭킹 조회",
     *     tags={"Admin Awards"},
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="per_page",
     *         in="query",
     *         description="페이지당 항목 수",
     *         required=false,
     *         @OA\Schema(type="integer", default=10)
     *     ),
     *     @OA\Parameter(
     *         name="page",
     *         in="query",
     *         description="페이지 번호",
     *         required=false,
     *         @OA\Schema(type="integer", default=1)
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="주간 초대 랭킹 조회 성공",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="status", type="string", example="success"),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="result", type="array",
     *                     @OA\Items(
     *                         type="object",
     *                         @OA\Property(property="weekly", type="string")
     *                     )
     *                 ),
     *                 @OA\Property(property="meta", type="object",
     *                     @OA\Property(property="pagination", type="object",
     *                         @OA\Property(property="current_page", type="integer"),
     *                         @OA\Property(property="last_page", type="integer"),
     *                         @OA\Property(property="per_page", type="integer"),
     *                         @OA\Property(property="total", type="integer")
     *                     ),
     *                     @OA\Property(property="timestamp", type="string"),
     *                     @OA\Property(property="processing_time", type="integer")
     *                 )
     *             )
     *         )
     *     )
     * )
     */
    public function getWeeklyInviteRanking(Request $request)
    {
        $perPage = $request->input('per_page', 10);
        $page = $request->input('page', 1);

        try {
            $rankings = $this->awardService->getWeeklyInviteRanking((int)$perPage, (int)$page);

            // 데이터 변환
            $formattedRankings = $rankings->map(function ($ranking) {
                list($year, $week) = explode('-', $ranking->period_key);

                return [
                    'period_key' => $ranking->period_key,
                    'weekly' => $year . '년 ' . $week . '주차',
                ];
            });

            $meta = ApiResponse::getPaginationMeta($rankings);

            return ApiResponse::success($formattedRankings, $meta);
        } catch (\Exception $e) {
            \Log::error('주간 랭킹 조회 실패', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return ApiResponse::error(null, '주간 랭킹 조회 중 오류가 발생했습니다.');
        }
    }

    /**
     * @OA\Get(
     *     path="/api/admin/awards/weekly-invite/{period_key}",
     *     summary="현재 주간 초대 랭킹 상세 조회",
     *     tags={"Admin Awards"},
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="period_key",
     *         in="path",
     *         description="주간 초대 랭킹 기간",
     *         required=true,
     *         @OA\Schema(type="string", example="2025-03")
     *     ),
     *     @OA\Parameter(
     *         name="per_page",
     *         in="query",
     *         description="페이지당 항목 수",
     *         required=false,
     *         @OA\Schema(type="integer", default=10)
     *     ),
     *     @OA\Parameter(
     *         name="page",
     *         in="query",
     *         description="페이지 번호",
     *         required=false,
     *         @OA\Schema(type="integer", default=1)
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="현재 주간 초대 랭킹 상세 조회 성공",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="status", type="string", example="success"),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="result", type="object",
     *                     @OA\Property(property="weekly", type="string"),
     *                     @OA\Property(property="awards", type="array",
     *                         @OA\Items(
     *                             type="object",
     *                             @OA\Property(property="ranking", type="integer"),
     *                             @OA\Property(property="user_id", type="integer"),
     *                             @OA\Property(property="nickname", type="string"),
     *                             @OA\Property(property="profile_image", type="string"),
     *                             @OA\Property(property="points_awarded", type="integer"),
     *                             @OA\Property(property="total_points", type="integer"),
     *                         ),
     *                     ),
     *                 ),
     *                 @OA\Property(property="meta", type="object",
     *                     @OA\Property(property="pagination", type="object",
     *                         @OA\Property(property="current_page", type="integer"),
     *                         @OA\Property(property="last_page", type="integer"),
     *                         @OA\Property(property="per_page", type="integer"),
     *                         @OA\Property(property="total", type="integer")
     *                     ),
     *                     @OA\Property(property="timestamp", type="string"),
     *                     @OA\Property(property="processing_time", type="integer")
     *                 )
     *             ),
     *         ),
     *     ),
     * )
     *
     */
    public function getDetailWeeklyInviteRanking(string $periodKey, Request $request)
    {
        // periodKey 유효성 검사 (YYYY-WW 형식)
        if (!preg_match('/^\d{4}-\d{2}$/', $periodKey)) {
            return ApiResponse::fail(null, 'period_key는 YYYY-WW 형식이어야 합니다. (예: 2025-03)', 400);
        }

        $perPage = $request->input('per_page', 10);
        $page = $request->input('page', 1);

        try {
            $awards = $this->awardService->getDetailInviteRanking($periodKey, (int)$perPage, (int)$page);

            $weekly = explode('-', $periodKey);
            $weekly = $weekly[0] . '년 ' . $weekly[1] . '주차';

            $meta = ApiResponse::getPaginationMeta($awards);
            return ApiResponse::success([
                'weekly' => $weekly,
                'awards' => AwardResource::collection($awards)
            ], $meta);
        } catch (\Exception $e) {
            \Log::error('주간 랭킹 상세 조회 실패', [
                'period_key' => $periodKey,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return ApiResponse::error(null, '주간 랭킹 상세 조회 중 오류가 발생했습니다.');
        }
    }

    /**
     * @OA\Get(
     *     path="/api/admin/awards/monthly",
     *     summary="현재 월간 초대 랭킹 조회",
     *     tags={"Admin Awards"},
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="per_page",
     *         in="query",
     *         description="페이지당 항목 수",
     *         required=false,
     *         @OA\Schema(type="integer", default=10)
     *     ),
     *     @OA\Parameter(
     *         name="page",
     *         in="query",
     *         description="페이지 번호",
     *         required=false,
     *         @OA\Schema(type="integer", default=1)
     *     ),
     *     @OA\Parameter(
     *         name="type",
     *         in="path",
     *         description="월간 랭킹 타입",
     *         required=true,
     *         @OA\Schema(type="string", example="invite, point")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="월간 초대 랭킹 조회 성공",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="status", type="string", example="success"),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="result", type="array",
     *                     @OA\Items(
     *                         type="object",
     *                         @OA\Property(property="monthly", type="string")
     *                     )
     *                 ),
     *                 @OA\Property(property="meta", type="object",
     *                     @OA\Property(property="pagination", type="object",
     *                         @OA\Property(property="current_page", type="integer"),
     *                         @OA\Property(property="last_page", type="integer"),
     *                         @OA\Property(property="per_page", type="integer"),
     *                         @OA\Property(property="total", type="integer")
     *                     ),
     *                     @OA\Property(property="timestamp", type="string"),
     *                     @OA\Property(property="processing_time", type="integer")
     *                 )
     *             )
     *         )
     *     )
     * )
     */
    public function getMonthlyRanking(Request $request)
    {
        $perPage = $request->input('per_page', 10);
        $page = $request->input('page', 1);
        $type = $request->input('type');

        if ($type != 'invite' && $type != 'point') {
            return ApiResponse::fail(null, 'type 파라미터는 invite 또는 point만 허용됩니다.');
        }

        try {
            if ($type === 'invite') {
                $ranking = $this->awardService->getMonthlyInviteRanking((int)$perPage, (int)$page);
            } else {
                $ranking = $this->awardService->getMonthlyPointRanking((int)$perPage, (int)$page);
            }

            $meta = ApiResponse::getPaginationMeta($ranking);

            return ApiResponse::success($ranking, $meta);
        } catch (\Exception $e) {
            \Log::error('월간 랭킹 조회 실패', [
                'type' => $type,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return ApiResponse::error(null, '월간 랭킹 조회 중 오류가 발생했습니다.');
        }
    }

    /**
     * @OA\Get(
     *     path="/api/admin/awards/monthly/{period_key}",
     *     summary="현재 월간 초대 랭킹 상세 조회",
     *     tags={"Admin Awards"},
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="period_key",
     *         in="path",
     *         description="월간 초대 랭킹 기간",
     *         required=true,
     *         @OA\Schema(type="string", example="2025-03")
     *     ),
     *     @OA\Parameter(
     *         name="type",
     *         in="path",
     *         description="월간 랭킹 타입",
     *         required=true,
     *         @OA\Schema(type="string", example="invite, point")
     *     ),
     *     @OA\Parameter(
     *         name="per_page",
     *         in="query",
     *         description="페이지당 항목 수",
     *         required=false,
     *         @OA\Schema(type="integer", default=10)
     *     ),
     *     @OA\Parameter(
     *         name="page",
     *         in="query",
     *         description="페이지 번호",
     *         required=false,
     *         @OA\Schema(type="integer", default=1)
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="현재 주간 초대 랭킹 상세 조회 성공",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="status", type="string", example="success"),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="result", type="object",
     *                     @OA\Property(property="weekly", type="string"),
     *                     @OA\Property(property="awards", type="array",
     *                         @OA\Items(
     *                             type="object",
     *                             @OA\Property(property="ranking", type="integer"),
     *                             @OA\Property(property="user_id", type="integer"),
     *                             @OA\Property(property="nickname", type="string"),
     *                             @OA\Property(property="profile_image", type="string"),
     *                             @OA\Property(property="points_awarded", type="integer"),
     *                             @OA\Property(property="total_points", type="integer"),
     *                         ),
     *                     ),
     *                 ),
     *                 @OA\Property(property="meta", type="object",
     *                     @OA\Property(property="pagination", type="object",
     *                         @OA\Property(property="current_page", type="integer"),
     *                         @OA\Property(property="last_page", type="integer"),
     *                         @OA\Property(property="per_page", type="integer"),
     *                         @OA\Property(property="total", type="integer")
     *                     ),
     *                     @OA\Property(property="timestamp", type="string"),
     *                     @OA\Property(property="processing_time", type="integer")
     *                 )
     *             ),
     *         ),
     *     ),
     * )
     *
     */
    public function getDetailMonthlyRanking(string $periodKey, Request $request)
    {
        $type = $request->input('type');

        if ($type != 'invite' && $type != 'point') {
            return ApiResponse::fail(null, 'type 파라미터는 invite 또는 point만 허용됩니다.');
        }

        // periodKey 유효성 검사 (YYYY-MM 형식)
        if (!preg_match('/^\d{4}-\d{2}$/', $periodKey)) {
            return ApiResponse::fail(null, 'period_key는 YYYY-MM 형식이어야 합니다. (예: 2025-03)', 400);
        }

        $perPage = $request->input('per_page', 10);
        $page = $request->input('page', 1);

        // type 파라미터 유효성 검사
        if (!in_array($type, ['invite', 'point'])) {
            return ApiResponse::fail(null, 'type 파라미터는 invite 또는 point만 허용됩니다.');
        }

        try {
            if ($type === 'invite') {
                $awards = $this->awardService->getDetailInviteRanking($periodKey, (int)$perPage, (int)$page);
            } else {
                $awards = $this->awardService->getDetailPointRanking($periodKey, (int)$perPage, (int)$page);
            }

            $monthly = Carbon::parse($periodKey)->format('Y년 m월');

            $meta = ApiResponse::getPaginationMeta($awards);
            return ApiResponse::success([
                'monthly' => $monthly,
                'awards' => AwardResource::collection($awards)
            ], $meta);
        } catch (\Exception $e) {
            \Log::error('월간 랭킹 상세 조회 실패', [
                'period_key' => $periodKey,
                'type' => $type,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return ApiResponse::error(null, '월간 랭킹 상세 조회 중 오류가 발생했습니다.');
        }
    }
}
