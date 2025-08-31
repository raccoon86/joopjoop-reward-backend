<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use App\Services\Mission\MissionReportService;
use App\Services\Mission\MissionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MissionReportController extends Controller
{
    protected MissionReportService $missionReportService;
    protected MissionService $missionService;

    public function __construct(
        MissionReportService $missionReportService,
        MissionService $missionService
    )
    {
        $this->missionReportService = $missionReportService;
        $this->missionService = $missionService;
    }

    /**
     * @OA\Post(
     *     path="/api/mission-report",
     *     summary="미션 오류 신고",
     *     description="사용자가 미션 오류를 신고합니다.",
     *     tags={"Mission Report"},
     *     security={{"bearerAuth":{}}},
     *     @OA\RequestBody(
     *         required=true,
     *         description="신고 정보",
     *         @OA\JsonContent(
     *             required={"mission_id"},
     *             @OA\Property(property="mission_id",type="integer", example=1),
     *         ),
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="성공",
     *         @OA\JsonContent(
     *             @OA\Property(property="status",type="string", example="success"),
     *             @OA\Property(property="data",type="object",
     *                 @OA\Property(property="result",type="object",
     *                     @OA\Property(property="message",type="string", example="신고가 접수되었습니다."),
     *                 ),
     *                 @OA\Property(property="meta",type="object",
     *                     @OA\Property(property="timestamp",type="string", example="2025-01-06T12:00:30Z"),
     *                     @OA\Property(property="processing_time",type="integer", example=35),
     *                 ),
     *             ),
     *         ),
     *     ),
     *     @OA\Response(
     *         response=400,
     *         description="잘못된 요청",
     *         @OA\JsonContent(
     *             @OA\Property(property="status",type="string", example="fail"),
     *             @OA\Property(property="data",type="object",
     *                 @OA\Property(property="result",type="object",
     *                     @OA\Property(property="message",type="string", example="잘못된 요청입니다."),
     *                 ),
     *                 @OA\Property(property="meta",type="object",
     *                     @OA\Property(property="timestamp",type="string", example="2025-01-06T12:00:30Z"),
     *                     @OA\Property(property="processing_time",type="integer", example=35),
     *                 ),
     *             ),
     *         )
     *     ),
     *     @OA\Response(
     *         response=500,
     *         description="서버 오류",
     *         @OA\JsonContent(
     *             @OA\Property(property="status",type="string", example="fail"),
     *             @OA\Property(property="data",type="object",
     *                 @OA\Property(property="result",type="object",
     *                     @OA\Property(property="message",type="string", example="서버 오류가 발생했습니다."),
     *                 ),
     *                 @OA\Property(property="meta",type="object",
     *                     @OA\Property(property="timestamp",type="string", example="2025-01-06T12:00:30Z"),
     *                     @OA\Property(property="processing_time",type="integer", example=35),
     *                 ),
     *             ),
     *         )
     *     )
     * )
     */
    public function reportIssue(Request $request): JsonResponse
    {
        $this->missionReportService->logIssue($request);
        $this->missionService->updateMissionReport($request);
        return ApiResponse::success('신고가 접수되었습니다.');
    }
}
