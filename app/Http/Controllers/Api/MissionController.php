<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\Mission\AnswerRequest;
use App\Http\Responses\ApiResponse;
use App\Models\User;
use App\Services\Mission\MissionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;


class MissionController extends Controller
{
    protected $missionService;

    public function __construct(MissionService $missionService)
    {
        $this->missionService = $missionService;
    }

    /**
     * @OA\Get(
     *     path="/api/mission/start",
     *     summary="미션 시작",
     *     tags={"Mission"},
     *     security={{"bearerAuth":{}}},
     *     @OA\Response(
     *         response=200,
     *         description="미션 시작 성공",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="success"),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="result", type="object",
     *                     @OA\Property(property="is_mission", type="boolean", example=true),
     *                     @OA\Property(property="is_completed", type="boolean", example=false),
     *                     @OA\Property(property="is_airplane", type="boolean", example=true),
     *                     @OA\Property(property="currency", type="integer", example=1000),
     *                     @OA\Property(property="mission_id", type="integer", example=1),
     *                     @OA\Property(property="type", type="string", example="미션 타입"),
     *                     @OA\Property(property="remaining_time", type="integer", example=100),
     *                     @OA\Property(property="shop_name", type="string", example="상점 명"),
     *                     @OA\Property(property="total_acquired_reward", type="integer", example="총 획득한 리워드 포인트"),
     *                 ),
     *                 @OA\Property(property="meta", type="object",
     *                     @OA\Property(property="timestamp", type="string", example="2025-01-06T12:00:30Z"),
     *                     @OA\Property(property="processing_time", type="integer", example=35),
     *                 )
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=422,
     *         description="유효성 검사 실패",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="fail"),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="result", type="string", example="null"),
     *                 @OA\Property(property="error", type="string", example="가능한 미션이 없습니다.")
     *             )
     *         )
     *     )
     * )
     */
    public function startMission(Request $request): JsonResponse
    {
        $user = Auth::user();

        return $this->missionService->startMission($user, $request);
    }

    /**
     * @OA\Get(
     *     path="/api/mission/{mission_id}",
     *     summary="미션 상세 조회",
     *     tags={"Mission"},
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         description="미션 ID",
     *         in="path",
     *         name="mission_id",
     *         required=true,
     *         @OA\Schema(
     *             type="integer",
     *             format="int64"
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="미션 상세 조회 성공",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="success"),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="result", type="object",
     *                     @OA\Property(property="id", type="integer", example=1),
     *                     @OA\Property(property="type", type="string", example="미션 타입"),
     *                     @OA\Property(property="shop_name", type="string", example="상점 명"),
     *                     @OA\Property(property="keywords", type="string", example="검색 키워드"),
     *                     @OA\Property(property="answer_required", type="string", example="정답 필요 여부"),
     *                     @OA\Property(property="is_completed", type="boolean", example="완료 여부"),
     *                     @OA\Property(property="reward", type="integer", example=100),
     *                     @OA\Property(property="place_id", type="integer", example=5),
     *                     @OA\Property(property="place_url", type="string", example="플레이스 url"),
     *                 ),
     *                 @OA\Property(property="meta", type="object",
     *                     @OA\Property(property="timestamp", type="string", example="2025-01-06T12:00:30Z"),
     *                     @OA\Property(property="processing_time", type="integer", example=35),
     *                 )
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="미션 찾을 수 없음",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="fail"),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="error", type="string", example="미션을 찾을 수 없습니다.")
     *             )
     *         )
     *     )
     * )
     */
    public function detailMission(string $mission_id): JsonResponse
    {
        return $this->missionService->detailMission($mission_id);
    }

    /**
     * @OA\Post(
     *     path="/api/mission/submit-answer",
     *     summary="미션 정답 제출",
     *     tags={"Mission"},
     *     security={{"bearerAuth":{}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"mission_id", "user_answer"},
     *             @OA\Property(property="mission_id", type="integer"),
     *             @OA\Property(property="user_answer", type="string"),
     *             @OA\Property(property="is_place", type="boolean"),
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="정답 제출 성공",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="success"),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="result", type="object",
     *                     @OA\Property(property="mission_id", type="integer", example=1),
     *                     @OA\Property(property="today_reward", type="integer", example=100),
     *                     @OA\Property(property="mission_reward", type="integer", example=100),
     *                     @OA\Property(property="is_ticket_rewarded", type="boolean", example=true),
     *                     @OA\Property(property="total_tickets", type="integer", example=1),
     *                 ),
     *             ),
     *         ),
     *     ),
     *     @OA\Response(
     *         response=400,
     *         description="유효성 검사 실패",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="fail"),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="error", type="string", example="유효하지 않은 미션입니다.")
     *             )
     *         )
     *     )
     * )
     */
    public function submitAnswer(AnswerRequest $request): JsonResponse
    {
        $user = Auth::user();
        if (!$user instanceof User) {
            return ApiResponse::error(null, '사용자 정보를 찾을 수 없습니다.');
        }
        return $this->missionService->submitAnswer($user, $request);
    }

    /**
     * @OA\Get(
     *     path="/api/mission/airplane-ajegag",
     *     summary="비행기 미션 아재개그",
     *     tags={"Mission"},
     *     security={{"bearerAuth":{}}},
     *     @OA\Response(
     *         response=200,
     *         description="비행기 미션 아재개그 성공",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="success"),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="result", type="object",
     *                     @OA\Property(property="quiz", type="string", example="문제"),
     *                     @OA\Property(property="answer", type="string", example="정답"),
     *                 )
     *             ),
     *             @OA\Property(property="meta", type="object",
     *                 @OA\Property(property="timestamp", type="string", example="2025-01-06T12:00:30Z"),
     *                 @OA\Property(property="processing_time", type="integer", example=35),
     *             ),
     *         ),
     *     ),
     * ),
     */
    public function getAirplaneMissionAjeGagMission(): JsonResponse
    {
        return $this->missionService->getAirplaneMissionAjeGagMission();
    }

    /**
     * @OA\Post(
     *     path="/api/mission/check-ip-change",
     *     summary="IP 변경 확인",
     *     tags={"Mission"},
     *     security={{"bearerAuth":{}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             @OA\Property(property="mission_id", type="integer"),
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="IP 변경 확인 성공",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="success"),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="result", type="object",
     *                     @OA\Property(property="ip_changed", type="boolean", example=true),
     *                     @OA\Property(property="previous_ip", type="string", example="127.0.0.1"),
     *                     @OA\Property(property="current_ip", type="string", example="127.0.0.2"),
     *                     @OA\Property(property="message", type="string", example="IP가 변경되었습니다. 5포인트가 지급되었습니다."),
     *                     @OA\Property(property="today_reward", type="integer", example=100),
     *                     @OA\Property(property="mission_reward", type="integer", example=100),
     *                 ),
     *             ),
     *             @OA\Property(property="meta", type="object",
     *                 @OA\Property(property="timestamp", type="string", example="2025-01-06T12:00:30Z"),
     *                 @OA\Property(property="processing_time", type="integer", example=35),
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=400,
     *         description="IP 변경 확인 실패",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="fail"),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="result", type="object",
     *                     @OA\Property(property="ip_changed", type="boolean", example=false),
     *                     @OA\Property(property="previous_ip", type="string", example="127.0.0.1"),
     *                     @OA\Property(property="current_ip", type="string", example="127.0.0.2"),
     *                     @OA\Property(property="message", type="string", example="IP가 변경되지 않았습니다."),
     *                 ),
     *             ),
     *             @OA\Property(property="meta", type="object",
     *                 @OA\Property(property="message", type="string", example="IP가 변경되지 않았습니다."),
     *                 @OA\Property(property="timestamp", type="string", example="2025-01-06T12:00:30Z"),
     *                 @OA\Property(property="processing_time", type="integer", example=35),
     *             )
     *         )
     *     )
     * )
     */
    public function checkIpChange(Request $request): JsonResponse
    {
        $user = Auth::user();
        $currentIp = $request->ip();

        return $this->missionService->checkIpChange($user, $currentIp, $request);
    }


    /**
     * @OA\Post(
     *     path="/api/mission/check-wifi",
     *     summary="WiFi 상태 확인",
     *     tags={"Mission"},
     *     security={{"bearerAuth":{}}},
     *     @OA\RequestBody(
     *         @OA\JsonContent(
     *             @OA\Property(property="is_wifi", type="boolean", example=true),
     *         ),
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="WiFi 상태 확인 성공",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="success"),
     *             @OA\Property(property="data", type="string", example="미션 가능합니다"),
     *             @OA\Property(property="meta", type="object",
     *                 @OA\Property(property="timestamp", type="string", example="2025-01-06T12:00:30Z"),
     *                 @OA\Property(property="processing_time", type="integer", example=35),
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=400,
     *         description="WiFi 상태 확인 실패",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="fail"),
     *             @OA\Property(property="data", type="string", example="와이파이를 끄셔야 생성 가능합니다"),
     *             @OA\Property(property="meta", type="object",
     *                 @OA\Property(property="timestamp", type="string", example="2025-01-06T12:00:30Z"),
     *                 @OA\Property(property="processing_time", type="integer", example=35),
     *             )
     *         )
     *     )
     * )
     */
    public function checkWifi(Request $request): JsonResponse
    {
        $user = Auth::user();
        return $this->missionService->checkWifi($user, $request);
    }
}
