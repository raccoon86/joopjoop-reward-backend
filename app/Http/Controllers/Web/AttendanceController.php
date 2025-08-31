<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\AttendanceMission;
use App\Models\UserEventMissionStatus;
use App\Repositories\Attendance\AttendanceMissionRepository;
use App\Repositories\User\UserEventMissionStatusRepository;
use App\Services\Attendance\AttendanceService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AttendanceController extends Controller
{
    private AttendanceService $attendanceService;
    private AttendanceMissionRepository $attendanceMissionRepository;
    private UserEventMissionStatusRepository $userEventMissionStatusRepository;

    public function __construct(
        AttendanceService $attendanceService,
        AttendanceMissionRepository $attendanceMissionRepository,
        UserEventMissionStatusRepository $userEventMissionStatusRepository
    ) {
        $this->attendanceService = $attendanceService;
        $this->attendanceMissionRepository = $attendanceMissionRepository;
        $this->userEventMissionStatusRepository = $userEventMissionStatusRepository;

        // 인증이 필요한 메소드에 미들웨어 적용
        $this->middleware('auth', ['except' => ['index']]);
    }

    /**
     * 출석체크 페이지를 표시합니다.
     */
    public function index(): View
    {
        $user = Auth::user();
        $attendanceMissions = [];
        $existsAttendanceMission = false;
        $eventStatus = null;

        if ($user) {
            $attendanceMissions = AttendanceMission::where('user_id', $user->id)
                ->orderBy('level', 'asc')
                ->get();

            $existsAttendanceMission = $attendanceMissions->count() > 0;

            // 이벤트 상태 정보 가져오기
            $eventStatus = $this->userEventMissionStatusRepository->getEventStatus($user->id, 'attendance');
        }

        return view('attendance.index', [
            'attendanceMissions' => $attendanceMissions,
            'existsAttendanceMission' => $existsAttendanceMission,
            'eventStatus' => $eventStatus
        ]);
    }

    /**
     * 출석체크를 시작합니다.
     */
    public function start(Request $request)
    {
        $user = Auth::user();

        if (!$user) {
            return redirect()->route('login')->with('error', '로그인이 필요합니다.');
        }

        // 이미 출석체크 미션이 있는지 확인
        $existingMission = AttendanceMission::where('user_id', $user->id)->first();

        if ($existingMission) {
            return redirect()->route('attendance.index')->with('error', '이미 출석체크가 진행 중입니다.');
        }

        // 출석체크 미션 생성
        $this->attendanceMissionRepository->createAttendanceMission($user->id);

        // 이벤트 상태 업데이트 - 시작됨
        $this->userEventMissionStatusRepository->updateStatus(
            $user->id,
            'attendance',
            UserEventMissionStatus::STATUS_STARTED,
            [
                'start_date' => now()->format('Y-m-d'),
                'end_date' => now()->addDays(7)->format('Y-m-d')
            ]
        );

        return redirect()->route('attendance.index')->with('success', '출석체크가 시작되었습니다.');
    }

    /**
     * 출석체크 보상을 받습니다.
     */
    public function getReward(Request $request)
    {
        $user = Auth::user();

        if (!$user) {
            return redirect()->route('login')->with('error', '로그인이 필요합니다.');
        }

        // 모든 미션이 성공했는지 확인
        $allMissionsSuccess = AttendanceMission::where('user_id', $user->id)
            ->where('status', '!=', 'success')
            ->count() === 0;

        if (!$allMissionsSuccess) {
            return redirect()->route('attendance.index')->with('error', '모든 미션을 완료해야 보상을 받을 수 있습니다.');
        }

        // 이벤트 상태 업데이트 - 완료됨
        $this->userEventMissionStatusRepository->updateStatus(
            $user->id,
            'attendance',
            UserEventMissionStatus::STATUS_COMPLETED
        );

        return redirect()->route('attendance.index')->with('success', '최종 보상을 받았습니다!');
    }

    /**
     * 출석체크 미션을 리셋합니다. (테스트용)
     */
    public function reset(Request $request)
    {
        $user = Auth::user();

        if (!$user) {
            return redirect()->route('login')->with('error', '로그인이 필요합니다.');
        }

        // 기존 출석체크 미션 삭제
        AttendanceMission::where('user_id', $user->id)->delete();

        // 이벤트 상태 업데이트 - 대기 중
        $this->userEventMissionStatusRepository->updateStatus(
            $user->id,
            'attendance',
            UserEventMissionStatus::STATUS_WAITING
        );

        return redirect()->route('attendance.index')->with('success', '출석체크가 리셋되었습니다.');
    }

    /**
     * 테스트용: 미션 완료 처리
     */
    public function completeMission(Request $request, $missionId)
    {
        $user = Auth::user();

        if (!$user) {
            return redirect()->route('login')->with('error', '로그인이 필요합니다.');
        }

        $mission = AttendanceMission::where('id', $missionId)
            ->where('user_id', $user->id)
            ->first();

        if (!$mission) {
            return redirect()->route('attendance.index')->with('error', '미션을 찾을 수 없습니다.');
        }

        // 미션 완료 처리
        $mission->complete_mission_count = $mission->target_mission_count;
        $mission->status = 'success';

        // 테스트를 위해 날짜를 어제로 설정 (스케줄링 작업이 이 미션을 처리할 수 있도록)
        $mission->date = now()->subDay()->format('Y-m-d');

        $mission->save();

        // 다음 미션 활성화
        $nextMission = AttendanceMission::where('user_id', $user->id)
            ->where('level', $mission->level + 1)
            ->first();

        if ($nextMission) {
            $nextMission->status = 'started';
            // 다음 미션의 날짜도 어제로 설정하여 스케줄링 테스트가 가능하도록 함
            $nextMission->date = now()->subDay()->format('Y-m-d');
            $nextMission->save();
        }

        return redirect()->route('attendance.index')->with('success', '미션이 완료되었습니다. (테스트를 위해 날짜가 어제로 설정되었습니다)');
    }

    /**
     * 테스트용: 모든 이벤트 미션 데이터 삭제
     */
    public function deleteAllMissions(Request $request)
    {
        $user = Auth::user();

        if (!$user) {
            return redirect()->route('login')->with('error', '로그인이 필요합니다.');
        }

        // 사용자의 모든 미션 데이터 삭제
        AttendanceMission::where('user_id', $user->id)->delete();

        // 사용자 이벤트 미션 상태 데이터도 삭제
        $this->userEventMissionStatusRepository->updateStatus(
            $user->id,
            'attendance',
            UserEventMissionStatus::STATUS_WAITING
        );

        return redirect()->route('attendance.index')->with('success', '모든 이벤트 미션 데이터가 삭제되었습니다.');
    }

    /**
     * 테스트용: 미션 실패 처리
     */
    public function failMission(Request $request, $missionId)
    {
        $user = Auth::user();

        if (!$user) {
            return redirect()->route('login')->with('error', '로그인이 필요합니다.');
        }

        $mission = AttendanceMission::where('id', $missionId)
            ->where('user_id', $user->id)
            ->first();

        if (!$mission) {
            return redirect()->route('attendance.index')->with('error', '미션을 찾을 수 없습니다.');
        }

        // 미션 실패 처리를 위한 설정
        $mission->complete_mission_count = 0;
        $mission->date = now()->subDay()->format('Y-m-d');
        $mission->save();

        // 이벤트 상태 업데이트 - 실패
        $this->userEventMissionStatusRepository->updateStatus(
            $user->id,
            'attendance',
            UserEventMissionStatus::STATUS_FAILED
        );

        return redirect()->route('attendance.index')->with('success', '미션 실패 테스트가 설정되었습니다. (스케줄러 실행 버튼을 클릭하세요)');
    }

    /**
     * 테스트용: 스케줄러 실행
     */
    public function runScheduler(Request $request)
    {
        $user = Auth::user();

        if (!$user) {
            if ($request->expectsJson()) {
                return response()->json(['success' => false, 'message' => '로그인이 필요합니다.'], 401);
            }
            return redirect()->route('login')->with('error', '로그인이 필요합니다.');
        }

        // 스케줄러 명령 실행
        Artisan::call('attendance:check');

        // 모든 미션이 성공했는지 확인
        $allMissionsSuccess = AttendanceMission::where('user_id', $user->id)
            ->where('status', '!=', 'success')
            ->where('status', '!=', 'failed')
            ->count() === 0;

        $anyMissionFailed = AttendanceMission::where('user_id', $user->id)
            ->where('status', 'failed')
            ->exists();

        // 모든 미션이 성공했으면 이벤트 상태 업데이트
        if ($allMissionsSuccess && !$anyMissionFailed) {
            $this->userEventMissionStatusRepository->updateStatus(
                $user->id,
                'attendance',
                UserEventMissionStatus::STATUS_SUCCESS
            );
        } else if ($anyMissionFailed) {
            $this->userEventMissionStatusRepository->updateStatus(
                $user->id,
                'attendance',
                UserEventMissionStatus::STATUS_FAILED
            );
        }

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => '스케줄러가 실행되었습니다.',
                'status' => [
                    'allMissionsSuccess' => $allMissionsSuccess,
                    'anyMissionFailed' => $anyMissionFailed
                ]
            ]);
        }

        return redirect()->route('attendance.index')->with('success', '스케줄러가 실행되었습니다.');
    }

    /**
     * 테스트용: 미션 날짜 설정
     */
    public function performTest(Request $request, $missionId)
    {
        $user = Auth::user();

        if (!$user) {
            if ($request->expectsJson()) {
                return response()->json(['success' => false, 'message' => '로그인이 필요합니다.'], 401);
            }
            return redirect()->route('login')->with('error', '로그인이 필요합니다.');
        }

        $mission = AttendanceMission::where('id', $missionId)
            ->where('user_id', $user->id)
            ->first();

        if (!$mission) {
            if ($request->expectsJson()) {
                return response()->json(['success' => false, 'message' => '미션을 찾을 수 없습니다.'], 404);
            }
            return redirect()->route('attendance.index')->with('error', '미션을 찾을 수 없습니다.');
        }

        // 미션 날짜를 어제로 설정
        $mission->date = now()->subDay()->format('Y-m-d');
        $mission->save();

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => '미션 날짜가 테스트를 위해 어제로 설정되었습니다.',
                'mission' => $mission
            ]);
        }

        return redirect()->route('attendance.index')->with('success', '미션 날짜가 테스트를 위해 어제로 설정되었습니다.');
    }
}
