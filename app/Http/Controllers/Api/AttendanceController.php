<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use App\Models\User;
use App\Services\Attendance\AttendanceService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AttendanceController extends Controller
{
    protected AttendanceService $attendanceService;

    public function __construct(AttendanceService $attendanceService)
    {
        $this->attendanceService = $attendanceService;
    }

    /**
     * @OA\Get(
     *     path="/api/attendance",
     *     summary="사용자의 출석 이벤트 목록.",
     *     description="사용자의 출석 이벤트 목록을 조회합니다.",
     *     tags={"Attendance"},
     *     security={{ "bearerAuth": {} }},
     *     @OA\Response(
     *         response=200,
     *         description="출석 이벤트 목록 조회 성공",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="success"),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="result", type="object",
     *                     @OA\Property(property="attendance_missions", type="array",
     *                         @OA\Items(
     *                             @OA\Property(property="id", type="integer", example=1),
     *                             @OA\Property(property="status", type="string", example="success"),
     *                             @OA\Property(property="date", type="string", example="2025-01-01"),
     *                             @OA\Property(property="level", type="integer", example=1),
     *                             @OA\Property(property="points", type="integer", example=100),
     *                             @OA\Property(property="complete_mission_count", type="integer", example=1),
     *                             @OA\Property(property="target_mission_count", type="integer", example=1),
     *                         ),
     *                     ),
     *                     @OA\Property(property="mission_status", type="string", example="success"),
     *                     @OA\Property(property="completed_all_mission", type="string", example="success"),
     *                     @OA\Property(property="acquired_all_reward", type="integer", example=1000),
     *                 ),
     *                 @OA\Property(property="meta", type="object",
     *                     @OA\Property(property="timestamp", type="string", example="2025-01-06T12:00:30Z"),
     *                     @OA\Property(property="processing_time", type="integer", example=35)
     *                 ),
     *             ),
     *         ),
     *     ),
     * )
     */
    public function getAttendanceEventList(): JsonResponse
    {
        $user = Auth::user();
        if (!$user instanceof User) {
            return ApiResponse::error(null, '사용자 정보를 찾을 수 없습니다.');
        }

        return $this->attendanceService->getAttendanceEventList($user);
    }

    /**
     * @OA\Post(
     *     path="/api/attendance/start",
     *     summary="출석 체크 미션 시작",
     *     description="출석 체크 미션 시작",
     *     tags={"Attendance"},
     *     security={{ "bearerAuth": {} }},
     *     @OA\Response(
     *         response=200,
     *         description="출석 체크 미션 시작 성공",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="success"),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="result", type="object",
     *                     @OA\Property(property="message", type="string", example="이벤트 참여합니다."),
     *                 ),
     *                 @OA\Property(property="meta", type="object",
     *                     @OA\Property(property="timestamp", type="string", example="2025-01-06T12:00:30Z"),
     *                     @OA\Property(property="processing_time", type="integer", example=35)
     *                 ),
     *             ),
     *         ),
     *     ),
     *     @OA\Response(
     *         response=400,
     *         description="출석 체크 미션 시작 실패",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="error"),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="result", type="null", example=null),
     *                 @OA\Property(property="error", type="string", example="출석 체크 미션 시작 실패"),
     *                 @OA\Property(property="meta", type="object",
     *                     @OA\Property(property="timestamp", type="string", example="2025-01-06T12:00:30Z"),
     *                     @OA\Property(property="processing_time", type="integer", example=35)
     *                 ),
     *             ),
     *         ),
     *     ),
     *     @OA\Response(
     *         response=500,
     *         description="출석 체크 미션 시작 실패",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="error"),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="result", type="null", example=null),
     *                 @OA\Property(property="error", type="string", example="출석 체크 미션 시작 실패"),
     *                 @OA\Property(property="meta", type="object",
     *                     @OA\Property(property="timestamp", type="string", example="2025-01-06T12:00:30Z"),
     *                     @OA\Property(property="processing_time", type="integer", example=35)
     *                 ),
     *             ),
     *         ),
     *     ),
     * )
     */
    public function startAttendance(Request $request): JsonResponse
    {
        $user = Auth::user();
        if (!$user instanceof User) {
            return ApiResponse::error(null, '사용자 정보를 찾을 수 없습니다.');
        }

        return $this->attendanceService->startAttendance($user);
    }

    /**
     * @OA\Post(
     *     path="/api/attendance/reward",
     *     summary="출석 보상을 받습니다.",
     *     description="출석 보상을 받습니다.",
     *     tags={"Attendance"},
     *     security={{ "bearerAuth": {} }},
     *     @OA\Response(
     *         response=200,
     *         description="출석 보상 받기 성공",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="success"),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="result", type="integer", example=1000),
     *                 @OA\Property(property="meta", type="object",
     *                     @OA\Property(property="timestamp", type="string", example="2025-01-06T12:00:30Z"),
     *                     @OA\Property(property="processing_time", type="integer", example=35)
     *                 ),
     *             ),
     *         ),
     *     ),
     *     @OA\Response(
     *         response=400,
     *         description="사용자 정보를 찾을 수 없습니다.",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="error"),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="result", type="null", example=null),
     *                 @OA\Property(property="error", type="string", example="출석 보상을 받을 수 없습니다."),
     *                 @OA\Property(property="meta", type="object",
     *                     @OA\Property(property="timestamp", type="string", example="2025-01-06T12:00:30Z"),
     *                     @OA\Property(property="processing_time", type="integer", example=35)
     *                 ),
     *             ),
     *         ),
     *     ),
     * )
     */
    public function getAttendanceReward(): JsonResponse
    {
        $user = Auth::user();
        if (!$user instanceof User) {
            return ApiResponse::error(null, '사용자 정보를 찾을 수 없습니다.');
        }

        return $this->attendanceService->getAttendanceReward($user);
    }

    /**
     * @OA\Post(
     *     path="/api/attendance/reset",
     *     summary="출석 체크 미션을 초기화",
     *     description="출석 체크 미션을 초기화",
     *     tags={"Attendance"},
     *     security={{ "bearerAuth": {} }},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             @OA\Property(property="mission_id", type="integer", example=1)
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="출석 체크 미션 초기화 성공",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="success"),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="result", type="string", example="출석 체크 미션 초기화 완료"),
     *                 @OA\Property(property="meta", type="object",
     *                     @OA\Property(property="timestamp", type="string", example="2025-01-06T12:00:30Z"),
     *                     @OA\Property(property="processing_time", type="integer", example=35)
     *                 ),
     *             ),
     *         ),
     *     ),
     * )
     */
    public function resetAttendanceMission(Request $request): JsonResponse
    {
        $user = Auth::user();
        if (!$user instanceof User) {
            return ApiResponse::error(null, '사용자 정보를 찾을 수 없습니다.');
        }

        $missionId = $request->input('mission_id');

        return $this->attendanceService->resetAttendanceMission($missionId);
    }
}
