<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\Mission\StampMissionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * @OA\Tag(
 *     name="StampMission",
 *     description="스탬프 미션 관련 API"
 * )
 */
class StampMissionController extends Controller
{
    protected StampMissionService $stampMissionService;

    public function __construct(StampMissionService $stampMissionService)
    {
        $this->stampMissionService = $stampMissionService;
    }
    /**
     * @OA\Get(
     *     path="/api/stamp-missions/status",
     *     summary="스탬프 미션 현황 조회",
     *     description="사용자의 스탬프 미션 현황을 단계별로 조회합니다.",
     *     tags={"StampMission"},
     *     security={{"bearerAuth":{}}},
     *     @OA\Response(
     *         response=200,
     *         description="스탬프 미션 현황 조회 성공",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="status", type="string", example="success"),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="result", type="object",
     *                     @OA\Property(property="stamp_missions", type="array",
     *                         @OA\Items(type="object",
     *                             @OA\Property(property="id", type="integer", example=1),
     *                             @OA\Property(property="level", type="integer", example=1),
     *                             @OA\Property(property="mission_count", type="integer", example=3),
     *                             @OA\Property(property="target_mission_count", type="integer", example=10),
     *                             @OA\Property(property="is_completed", type="boolean", example=false),
     *                             @OA\Property(property="is_rewarded", type="boolean", example=false),
     *                             @OA\Property(property="reward_points", type="integer", example=100),
     *                             @OA\Property(property="mission_date", type="string", example="2025-01-01"),
     *                             @OA\Property(property="is_button_active", type="boolean", example=false)
     *                         )
     *                     ),
     *                     @OA\Property(property="current_level", type="integer", example=1)
     *                 ),
     *                 @OA\Property(property="meta", type="object",
     *                     @OA\Property(property="timestamp", type="string", example="2025-01-06T12:00:30Z"),
     *                     @OA\Property(property="processing_time", type="integer", example=35)
     *                 )
     *             )
     *         )
     *     ),
     *     @OA\Response(response=401, description="인증 실패"),
     *     @OA\Response(response=500, description="서버 오류")
     * )
     *
     * 사용자의 스탬프 미션 현황을 조회합니다.
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function status(Request $request): JsonResponse
    {
        return $this->stampMissionService->getStampMissionStatus($request->user());
    }

    /**
     * @OA\Post(
     *     path="/api/stamp-missions/increment",
     *     summary="스탬프 미션 카운트 증가",
     *     description="미션 완료 시 스탬프 미션 카운트를 증가시킵니다. 당일 미션이 이미 완료된 경우 카운트가 증가하지 않습니다.",
     *     tags={"StampMission"},
     *     security={{"bearerAuth":{}}},
     *     @OA\Response(
     *         response=200,
     *         description="스탬프 미션 카운트 증가 성공",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="status", type="string", example="success"),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="stamp_mission", type="object",
     *                     @OA\Property(property="id", type="integer", example=1),
     *                     @OA\Property(property="user_id", type="integer", example=1),
     *                     @OA\Property(property="level", type="integer", example=1),
     *                     @OA\Property(property="mission_count", type="integer", example=4),
     *                     @OA\Property(property="target_mission_count", type="integer", example=10),
     *                     @OA\Property(property="is_completed", type="boolean", example=false),
     *                     @OA\Property(property="is_rewarded", type="boolean", example=false),
     *                     @OA\Property(property="status", type="string", example="in_progress"),
     *                     @OA\Property(property="mission_date", type="string", example="2025-01-01")
     *                 ),
     *                 @OA\Property(property="is_button_active", type="boolean", example=false),
     *                 @OA\Property(property="already_completed", type="boolean", example=false, description="이미 완료된 미션인지 여부"),
     *             )
     *         )
     *     ),
     *     @OA\Response(response=401, description="인증 실패"),
     *     @OA\Response(response=500, description="서버 오류")
     * )
     *
     * 미션 완료 시 스탬프 미션 카운트 증가
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function incrementMissionCount(Request $request): JsonResponse
    {
        return $this->stampMissionService->incrementMissionCount($request->user());
    }

    /**
     * @OA\Post(
     *     path="/api/stamp-missions/check-attendance",
     *     summary="스탬프 미션 출석체크",
     *     description="미션 카운트가 목표치에 도달한 경우 출석체크를 진행합니다.",
     *     tags={"StampMission"},
     *     security={{"bearerAuth":{}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"level"},
     *             @OA\Property(property="level", type="integer", example=1, description="출석체크할 스탬프 미션 레벨 (1-7)")
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="스탬프 미션 출석체크 성공",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="status", type="string", example="success"),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="stamp_mission", type="object",
     *                     @OA\Property(property="id", type="integer", example=1),
     *                     @OA\Property(property="user_id", type="integer", example=1),
     *                     @OA\Property(property="level", type="integer", example=1),
     *                     @OA\Property(property="mission_count", type="integer", example=10),
     *                     @OA\Property(property="target_mission_count", type="integer", example=10),
     *                     @OA\Property(property="is_completed", type="boolean", example=true),
     *                     @OA\Property(property="is_rewarded", type="boolean", example=true),
     *                     @OA\Property(property="status", type="string", example="completed"),
     *                     @OA\Property(property="reward_points", type="integer", example=10),
     *                     @OA\Property(property="mission_date", type="string", example="2025-01-01")
     *                 ),
     *                 @OA\Property(property="reward_points", type="integer", example=10),
     *                 @OA\Property(property="is_winner", type="boolean", example=false),
     *                 @OA\Property(property="special_reward", type="integer", example=0)
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=400,
     *         description="잘못된 요청",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="status", type="string", example="error"),
     *             @OA\Property(property="message", type="string", example="이미 완료된 스탬프 미션입니다.")
     *         )
     *     ),
     *     @OA\Response(response=401, description="인증 실패"),
     *     @OA\Response(response=404, description="스탬프 미션을 찾을 수 없음"),
     *     @OA\Response(response=500, description="서버 오류")
     * )
     *
     * 스탬프 미션 출석체크 처리
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function checkAttendance(Request $request): JsonResponse
    {
        $request->validate([
            'level' => 'required|integer|min:1|max:7',
        ]);

        return $this->stampMissionService->checkAttendance(
            $request->user(),
            (int) $request->input('level')
        );
    }

    /**
     * @OA\Get(
     *     path="/api/stamp-missions/winners",
     *     summary="스탬프 미션 당첨자 목록 조회",
     *     description="5단계와 7단계 스탬프 미션 당첨자 목록을 조회합니다.",
     *     tags={"StampMission"},
     *     @OA\Response(
     *         response=200,
     *         description="스탬프 미션 당첨자 목록 조회 성공",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="status", type="string", example="success"),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="level5_winners", type="array",
     *                     @OA\Items(type="object",
     *                         @OA\Property(property="id", type="integer", example=1),
     *                         @OA\Property(property="user_id", type="integer", example=1),
     *                         @OA\Property(property="nickname", type="string", example="홍길동"),
     *                         @OA\Property(property="reward_points", type="integer", example=550),
     *                         @OA\Property(property="won_at", type="string", example="2025-01-01")
     *                     )
     *                 ),
     *                 @OA\Property(property="level7_winners", type="array",
     *                     @OA\Items(type="object",
     *                         @OA\Property(property="id", type="integer", example=2),
     *                         @OA\Property(property="user_id", type="integer", example=2),
     *                         @OA\Property(property="nickname", type="string", example="김철수"),
     *                         @OA\Property(property="reward_points", type="integer", example=7770),
     *                         @OA\Property(property="won_at", type="string", example="2025-01-07")
     *                     )
     *                 )
     *             )
     *         )
     *     ),
     *     @OA\Response(response=500, description="서버 오류")
     * )
     *
     * 스탬프 미션 당첨자 목록 조회
     *
     * @return JsonResponse
     */
    public function winners(): JsonResponse
    {
        return $this->stampMissionService->getWinnersList();
    }

    /**
     * @OA\Post(
     *     path="/api/stamp-missions/reset",
     *     summary="스탬프 미션 리셋",
     *     description="스탬프 미션을 실패 처리하고 1단계부터 다시 시작하도록 리셋합니다.",
     *     tags={"StampMission"},
     *     security={{"bearerAuth":{}}},
     *     @OA\Response(
     *         response=200,
     *         description="스탬프 미션 리셋 성공",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="status", type="string", example="success"),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="message", type="string", example="스탬프 미션이 리셋되었습니다. 다시 1단계부터 시작해주세요.")
     *             )
     *         )
     *     ),
     *     @OA\Response(response=401, description="인증 실패"),
     *     @OA\Response(response=500, description="서버 오류")
     * )
     *
     * 스탬프 미션 실패 및 리셋 처리
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function reset(Request $request): JsonResponse
    {
        return $this->stampMissionService->failAndResetMission($request->user());
    }

    /**
     * @OA\Get(
     *     path="/api/stamp-missions/check-status",
     *     summary="현재 진행 중인 미션 상태 확인",
     *     description="사용자의 현재 진행 중인 미션의 상태를 확인합니다.",
     *     tags={"StampMission"},
     *     security={{"bearerAuth":{}}},
     *     @OA\Response(
     *         response=200,
     *         description="미션 상태 확인 성공",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="status", type="string", example="success"),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="mission_id", type="integer", example=1),
     *                 @OA\Property(property="level", type="integer", example=3),
     *                 @OA\Property(property="mission_count", type="integer", example=5),
     *                 @OA\Property(property="target_mission_count", type="integer", example=10),
     *                 @OA\Property(property="status", type="string", example="in_progress"),
     *                 @OA\Property(property="is_completed", type="boolean", example=false),
     *                 @OA\Property(property="is_failed", type="boolean", example=false),
     *                 @OA\Property(property="mission_date", type="string", example="2025-01-01")
     *             )
     *         )
     *     ),
     *     @OA\Response(response=401, description="인증 실패"),
     *     @OA\Response(response=500, description="서버 오류")
     * )
     *
     * 현재 진행 중인 미션 상태 확인
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function checkMissionStatus(Request $request): JsonResponse
    {
        return $this->stampMissionService->checkMissionStatus($request->user());
    }

    /**
     * @OA\Post(
     *     path="/api/stamp-missions/start-new-cycle",
     *     summary="새로운 스탬프 미션 사이클 시작",
     *     description="모든 스탬프 미션 단계를 완료한 사용자가 새로운 사이클을 시작합니다.",
     *     tags={"StampMission"},
     *     security={{"bearerAuth":{}}},
     *     @OA\Response(
     *         response=200,
     *         description="새 사이클 시작 성공",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="status", type="string", example="success"),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="message", type="string", example="새로운 스탬프 미션 사이클이 시작되었습니다."),
     *                 @OA\Property(property="current_level", type="integer", example=1)
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=400,
     *         description="잘못된 요청",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="status", type="string", example="error"),
     *             @OA\Property(property="message", type="string", example="모든 단계를 완료해야 새 사이클을 시작할 수 있습니다.")
     *         )
     *     ),
     *     @OA\Response(response=401, description="인증 실패"),
     *     @OA\Response(response=500, description="서버 오류")
     * )
     *
     * 새로운 스탬프 미션 사이클 시작
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function startNewCycle(Request $request): JsonResponse
    {
        return $this->stampMissionService->startNewCycle($request->user());
    }

    /**
     * @OA\Get(
     *     path="/api/stamp-missions/test-probability",
     *     summary="5단계와 7단계 당첨 확률 테스트",
     *     description="5단계와 7단계 당첨 확률을 시뮬레이션하여 몇 번째 시도에 당첨되는지 테스트합니다.",
     *     tags={"StampMission"},
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="level",
     *         in="query",
     *         description="테스트할 레벨 (5 또는 7)",
     *         required=true,
     *         @OA\Schema(type="integer", enum={5, 7})
     *     ),
     *     @OA\Parameter(
     *         name="max_attempts",
     *         in="query",
     *         description="최대 시도 횟수 (기본값: 10000)",
     *         required=false,
     *         @OA\Schema(type="integer", default=10000)
     *     ),
     *     @OA\Parameter(
     *         name="custom_probability",
     *         in="query",
     *         description="테스트에 사용할 사용자 정의 확률 (0~1 사이 값)",
     *         required=false,
     *         @OA\Schema(type="number", format="float")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="테스트 결과",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="status", type="string", example="success"),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="level", type="integer", example=5),
     *                 @OA\Property(property="probability", type="string", example="0.01 (100명 중 1명)"),
     *                 @OA\Property(property="won", type="boolean", example=true),
     *                 @OA\Property(property="attempts", type="integer", example=87),
     *                 @OA\Property(property="simulation_results", type="array",
     *                     @OA\Items(type="object",
     *                         @OA\Property(property="attempt", type="integer", example=1),
     *                         @OA\Property(property="won", type="boolean", example=false),
     *                         @OA\Property(property="random_value", type="number", format="float", example=0.23456)
     *                     )
     *                 )
     *             )
     *         )
     *     ),
     *     @OA\Response(response=400, description="잘못된 요청"),
     *     @OA\Response(response=401, description="인증 실패")
     * )
     *
     * 5단계와 7단계 당첨 확률 테스트
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function testProbability(Request $request): JsonResponse
    {
        $request->validate([
            'level' => 'required|integer|in:5,7',
            'max_attempts' => 'nullable|integer|min:1|max:100000',
            'custom_probability' => 'nullable|numeric|min:0|max:1',
        ]);

        return $this->stampMissionService->testWinningProbability(
            $request->integer('level'),
            $request->integer('max_attempts', 10000),
            $request->float('custom_probability')
        );
    }
}
