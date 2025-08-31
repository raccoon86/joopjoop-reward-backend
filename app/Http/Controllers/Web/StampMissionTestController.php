<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\StampMission;
use App\Models\User;
use App\Repositories\Mission\StampMissionRepository;
use App\Services\Mission\StampMissionService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * 스탬프 미션 테스트 웹 컨트롤러
 */
class StampMissionTestController extends Controller
{
    protected StampMissionService $stampMissionService;
    protected StampMissionRepository $stampMissionRepository;

    /**
     * 생성자
     */
    public function __construct(
        StampMissionService $stampMissionService,
        StampMissionRepository $stampMissionRepository
    ) {
        $this->stampMissionService = $stampMissionService;
        $this->stampMissionRepository = $stampMissionRepository;
    }

    /**
     * 스탬프 미션 테스트 환경 인덱스 페이지
     */
    public function index(): View
    {
        return view('stamp-mission.probability-test');
    }

    /**
     * 실제 사용자를 대상으로 스탬프 미션 당첨 확률 테스트 실행
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function testWithRealUsers(Request $request): JsonResponse
    {
        $request->validate([
            'level' => 'required|integer|in:5,7',
            'user_count' => 'required|integer|min:1|max:1000',
        ]);

        return $this->stampMissionService->testWithRealUsers(
            (int) $request->input('user_count'),
            (int) $request->input('level')
        );
    }

    /**
     * 사용자 미션 상태 조회
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function getUserStatus(Request $request): JsonResponse
    {
        $request->validate([
            'user_id' => 'required|integer|exists:users,id',
        ]);

        // 여기서는 사용자 객체를 조회하여 전달합니다
        $user = \App\Models\User::findOrFail($request->input('user_id'));

        return $this->stampMissionService->getStampMissionStatus($user);
    }

    /**
     * 데일리 미션 체크 실행 (관리자용)
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function runDailyCheck(Request $request): JsonResponse
    {
        try {
            $this->stampMissionService->dailyMissionCheck();

            return response()->json([
                'status' => 'success',
                'message' => '데일리 미션 체크가 성공적으로 실행되었습니다.',
                'processed_count' => 0, // 실제로는 처리된 미션 수를 반환해야 합니다
                'reset_count' => 0 // 실제로는 리셋된 사용자 수를 반환해야 합니다
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => '데일리 미션 체크 중 오류가 발생했습니다: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * 어제 날짜로 사용자의 미션 생성
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function createYesterdayMission(Request $request): JsonResponse
    {
        $request->validate([
            'user_id' => 'required|integer|exists:users,id',
            'level' => 'required|integer|min:1|max:7',
        ]);

        $userId = (int) $request->input('user_id');
        $level = (int) $request->input('level');

        try {
            DB::beginTransaction();

            // 사용자 찾기
            $user = User::findOrFail($userId);

            // 어제 날짜 계산
            $yesterday = Carbon::yesterday();

            // 해당 날짜의 동일 레벨 미션이 있으면 삭제
            StampMission::where('user_id', $userId)
                ->where('mission_date', $yesterday)
                ->delete();

            // 어제 날짜로 미션 생성
            $mission = StampMission::create([
                'user_id' => $userId,
                'level' => $level,
                'mission_count' => 0,
                'target_mission_count' => 1,
                'is_completed' => false,
                'is_rewarded' => false,
                'status' => StampMission::STATUS_IN_PROGRESS,
                'mission_date' => $yesterday,
            ]);

            DB::commit();

            return response()->json([
                'status' => 'success',
                'message' => '어제 날짜로 미션을 생성했습니다.',
                'data' => [
                    'mission_id' => $mission->id,
                    'user_id' => $userId,
                    'level' => $level,
                    'mission_date' => $yesterday->format('Y-m-d'),
                ]
            ]);

        } catch (\Exception $e) {
            DB::rollback();

            return response()->json([
                'status' => 'error',
                'message' => '어제 날짜 미션 생성 중 오류가 발생했습니다: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * 어제 날짜 미션의 상태 변경 (완료 또는 실패)
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function updateYesterdayMissionStatus(Request $request): JsonResponse
    {
        $request->validate([
            'user_id' => 'required|integer|exists:users,id',
            'status' => 'required|string|in:completed,failed',
        ]);

        $userId = (int) $request->input('user_id');
        $status = $request->input('status');
        $yesterday = Carbon::yesterday();

        try {
            DB::beginTransaction();

            // 어제 날짜의 미션 찾기
            $mission = StampMission::where('user_id', $userId)
                ->where('mission_date', $yesterday)
                ->first();

            if (!$mission) {
                return response()->json([
                    'status' => 'error',
                    'message' => '어제 날짜의 미션을 찾을 수 없습니다.'
                ], 404);
            }

            // 미션 상태 업데이트
            if ($status === 'completed') {
                $mission->is_completed = true;
                $mission->is_rewarded = true;
                $mission->reward_points = $mission->level * 10; // 간단한 보상 포인트 계산
                $mission->status = StampMission::STATUS_COMPLETED;

                // 다음 레벨 미션 상태 업데이트 (대기 상태에서 진행 중으로)
                $nextLevel = $mission->level + 1;
                if ($nextLevel <= 7) {
                    $nextMission = StampMission::where('user_id', $userId)
                        ->where('level', $nextLevel)
                        ->first();

                    if ($nextMission && $nextMission->status === StampMission::STATUS_WAITING) {
                        $nextMission->status = StampMission::STATUS_IN_PROGRESS;
                        $nextMission->save();
                    }
                }
            } else { // failed
                $mission->status = StampMission::STATUS_FAILED;
            }

            $mission->save();
            DB::commit();

            return response()->json([
                'status' => 'success',
                'message' => '어제 날짜 미션의 상태가 ' . ($status === 'completed' ? '완료' : '실패') . '로 변경되었습니다.',
                'data' => [
                    'mission_id' => $mission->id,
                    'user_id' => $userId,
                    'level' => $mission->level,
                    'status' => $mission->status,
                ]
            ]);

        } catch (\Exception $e) {
            DB::rollback();

            return response()->json([
                'status' => 'error',
                'message' => '어제 날짜 미션 상태 변경 중 오류가 발생했습니다: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * 테스트를 위한 새로운 미션 시작
     * 기존에 완료된 미션들의 날짜를 이전 날짜로 변경하고 새로운 미션을 오늘 날짜로 생성
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function startNewMissionTest(Request $request): JsonResponse
    {
        $request->validate([
            'user_id' => 'required|integer|exists:users,id',
        ]);

        $userId = (int) $request->input('user_id');

        try {
            DB::beginTransaction();

            // 사용자 조회
            $user = User::findOrFail($userId);

            // 현재 레벨 조회
            $currentLevel = $this->stampMissionRepository->getCurrentLevel($userId);

            // 오늘 날짜 계산
            $today = Carbon::today();

            // 이전에 완료된 미션의 날짜를 과거로 설정 (기간 : 7일 전부터 1일 전까지)
            $completedMissions = StampMission::where('user_id', $userId)
                ->where('is_completed', true)
                ->orderBy('level', 'asc')
                ->get();

            $startDate = Carbon::today()->subDays(count($completedMissions) + 1);

            foreach ($completedMissions as $mission) {
                $startDate = $startDate->copy()->addDay();
                $mission->mission_date = $startDate;
                $mission->save();
            }

            // 현재 진행 중인 미션(완료되지 않은)의 날짜를 오늘로 설정
            $activeMission = StampMission::where('user_id', $userId)
                ->where('level', $currentLevel)
                ->where('is_completed', false)
                ->first();

            if ($activeMission) {
                $activeMission->mission_date = $today;
                $activeMission->save();
            } else {
                // 만약 활성 미션이 없다면 새로 생성
                $activeMission = StampMission::create([
                    'user_id' => $userId,
                    'level' => $currentLevel,
                    'mission_count' => 0,
                    'target_mission_count' => 1,
                    'is_completed' => false,
                    'is_rewarded' => false,
                    'status' => StampMission::STATUS_IN_PROGRESS,
                    'mission_date' => $today,
                ]);
            }

            DB::commit();

            return response()->json([
                'status' => 'success',
                'message' => '미션 일자가 조정되었습니다. 기존 완료 미션은 과거로, 현재 진행중인 미션은 오늘 날짜로 설정되었습니다.',
                'data' => [
                    'user_id' => $userId,
                    'current_level' => $currentLevel,
                    'today_mission' => [
                        'mission_id' => $activeMission->id,
                        'level' => $activeMission->level,
                        'mission_date' => $today->format('Y-m-d'),
                    ],
                    'completed_missions_count' => $completedMissions->count(),
                ]
            ]);

        } catch (\Exception $e) {
            DB::rollback();

            return response()->json([
                'status' => 'error',
                'message' => '미션 테스트 설정 중 오류가 발생했습니다: ' . $e->getMessage()
            ], 500);
        }
    }
}
