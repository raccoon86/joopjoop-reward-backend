<?php

namespace App\Services\Attendance;

use App\Http\Responses\ApiResponse;
use App\Models\User;
use App\Models\UserEventMissionStatus;
use App\Repositories\Attendance\AttendanceMissionRepository;
use App\Repositories\Currency\CurrencyRepository;
use App\Repositories\Invitation\InvitationRepository;
use App\Repositories\Mission\MissionRepository;
use App\Repositories\User\UserEventMissionStatusRepository;
use App\Services\Fortune\FortuneMessageService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;
use function App\Services\now;

// 출석 서비스 클래스
class AttendanceService
{
    protected MissionRepository $missionRepository;
    protected FortuneMessageService $fortuneMessageService;
    protected AttendanceMissionRepository $attendanceMissionRepository;
    protected InvitationRepository $invitationRepository;
    protected CurrencyRepository $currencyRepository;
    protected UserEventMissionStatusRepository $userEventMissionStatusRepo;

    public function __construct(
        MissionRepository           $missionRepository,
        FortuneMessageService       $fortuneMessageService,
        AttendanceMissionRepository $attendanceMissionRepository,
        InvitationRepository        $invitationRepository,
        CurrencyRepository          $currencyRepository,
        UserEventMissionStatusRepository $userEventMissionStatusRepo
    )
    {
        $this->missionRepository = $missionRepository;
        $this->fortuneMessageService = $fortuneMessageService;
        $this->attendanceMissionRepository = $attendanceMissionRepository;
        $this->invitationRepository = $invitationRepository;
        $this->currencyRepository = $currencyRepository;
        $this->userEventMissionStatusRepo = $userEventMissionStatusRepo;
    }

    public function getAttendanceEventList(User $user): JsonResponse
    {
        // 유저 출석체크 모든 미션 조회
        $attendanceMissions = $this->attendanceMissionRepository->getTotalAttendanceMissions($user->id);

        $attendanceMission = $this->attendanceMissionRepository->getLoginMissionByUserId($user->id);
        if ($attendanceMission) {
            $attendanceMission->complete_mission_count = 1;
            $attendanceMission->status = 'success';
            $attendanceMission->save();

        }

        $eventStatus = $this->userEventMissionStatusRepo->getEventStatus($user->id, 'attendance');
        if (!$eventStatus) {
            $eventStatus = $this->userEventMissionStatusRepo->createOrUpdate([
                'user_id' => $user->id,
                'event_mission_type' => 'attendance',
                'status' => UserEventMissionStatus::STATUS_WAITING,
                'start_date' => $eventStatus->start_date ?? now(),
            ]);
        }

        if ($attendanceMissions->count() > 0) {
            $attendanceList = $attendanceMissions->map(function ($attendanceMission) {
                return [
                    'id' => $attendanceMission->id,
                    'status' => $attendanceMission->status,
                    'date' => $attendanceMission->date,
                    'level' => $attendanceMission->level,
                    'points' => $attendanceMission->points,
                    'complete_mission_count' => $attendanceMission->complete_mission_count,
                    'target_mission_count' => $attendanceMission->target_mission_count,
                    'chance' => $attendanceMission->chance,
                ];
            })->toArray();
            if ($eventStatus->status === UserEventMissionStatus::STATUS_WAITING) {
                $eventStatus = $this->userEventMissionStatusRepo->updateStatus(
                    $user->id,
                    'attendance',
                    UserEventMissionStatus::STATUS_STARTED,
                );
                $missionStatus = $eventStatus->status;
            } else {
                $missionStatus = $eventStatus->status ?? UserEventMissionStatus::STATUS_STARTED;
            }
        } else {
            $attendanceList = [];
            $missionStatus = $eventStatus->status ?? UserEventMissionStatus::STATUS_WAITING;
        }

        $acquiredAllMissionReward = $this->attendanceMissionRepository->getAcquiredAllMissionRewardByUserId($user->id);

        // 유저 출석체크 모든 미션 중 성공한 미션 수 조회
        $successAttendanceMissionCount = $this->attendanceMissionRepository->getSuccessAttendanceMissionCountByUserId($user->id);
        Log::debug('Success attendance mission count', ['count' => $successAttendanceMissionCount]);

        // 전부 성공했다면 10
        if ($successAttendanceMissionCount === 10) {
            if ($eventStatus->status !== UserEventMissionStatus::STATUS_COMPLETED) {
                $eventStatus = $this->userEventMissionStatusRepo->updateStatus(
                $user->id,
                'attendance',
                    UserEventMissionStatus::STATUS_SUCCESS,
                );
                $missionStatus = $eventStatus->status;
            }
            $completedAllMission = $eventStatus->status ?? UserEventMissionStatus::STATUS_SUCCESS;
            $acquiredAllMissionReward = $acquiredAllMissionReward + 200;
        } else {
            $failedAttendanceMission = $this->attendanceMissionRepository->getFailedAttendanceMissionByUserId($user->id);
            if ($failedAttendanceMission) {
                $eventStatus = $this->userEventMissionStatusRepo->updateStatus(
                    $user->id,
                    'attendance',
                    UserEventMissionStatus::STATUS_FAILED,
                    ['end_date' => now()],
                );
                $missionStatus = $eventStatus->status;
                $completedAllMission = $eventStatus->status ?? UserEventMissionStatus::STATUS_FAILED;
            }
        }

        Log::debug('Acquired all mission reward', ['reward' => $acquiredAllMissionReward]);

        $result = array(
            'mission_status' => $missionStatus,
            'attendance_missions' => $attendanceList,
            'completed_all_mission' => $completedAllMission ?? UserEventMissionStatus::STATUS_WAITING,
            'acquired_all_reward' => $acquiredAllMissionReward
        );

        Log::info('Returning attendance event list result');
        return ApiResponse::success($result);
    }

    // 출석 시작 메서드
    public function startAttendance(User $user): JsonResponse
    {
        Log::info('Starting attendance for user', ['user_id' => $user->id]);
        $existsAttendanceMission = $this->attendanceMissionRepository->existsAttendanceMissionByUserId($user->id);
        if ($existsAttendanceMission) {
            return ApiResponse::fail(null, '이미 출석 체크를 참여했습니다.');
        } else {
            $this->attendanceMissionRepository->createAttendanceMission($user->id);
            $this->userEventMissionStatusRepo->createOrUpdate([
                'user_id' => $user->id,
                'event_mission_type' => 'attendance',
                'status' => UserEventMissionStatus::STATUS_STARTED,
                'start_date' => now(),
            ]);
            Log::info('Attendance mission created successfully');
            return ApiResponse::success('출석 체크 참여합니다.');
        }
    }

    public function getAttendanceReward(User $user): JsonResponse
    {
        return \DB::transaction(function () use ($user) {

            // 유저 출석체크 모든 미션 중 성공한 미션 수 조회
            $successAttendanceMissionCount = $this->attendanceMissionRepository->getSuccessAttendanceMissionCountByUserId($user->id);
            Log::debug('Success attendance mission count', ['count' => $successAttendanceMissionCount]);

            // 전부 성공했다면 10
            if ($successAttendanceMissionCount < 10) {
                return ApiResponse::fail(null, '출석 체크 미션을 모두 완료해주세요.');
            }

            $acquiredAllMissionReward = $this->attendanceMissionRepository->getAcquiredAllMissionRewardByUserId($user->id);
            Log::debug('Acquired all mission reward', ['reward' => $acquiredAllMissionReward]);

            $totalReward = $acquiredAllMissionReward + 250;
            $user->currency()->increment('points', $totalReward);
            Log::info('User points incremented', ['user_id' => $user->id]);

            //invitationRepository
            $invitedUser = $this->invitationRepository->getInvitedUserIdByUserId($user->id);
            if (isset($invitedUser)) {
                $invitedUser->user->currency()->increment('points', 200);
                $this->currencyRepository->createCurrencyLog($invitedUser->user, 200, '친구초대 이벤트 보상');
                Log::info('Invited user reward processed', ['invited_user_id' => $invitedUser->user->id]);
            }

            $this->userEventMissionStatusRepo->updateStatus(
                $user->id,
                'attendance',
                UserEventMissionStatus::STATUS_COMPLETED,
                ['end_date' => now()]
            );

            $this->currencyRepository->createCurrencyLog($user, $totalReward, '이벤트 완료 보상');

            return ApiResponse::success($totalReward);
        });
    }

    public function resetAttendanceMission(int $missionId): JsonResponse
    {
        Log::info('Resetting attendance mission', ['mission_id' => $missionId]);
        $attendanceMission = $this->attendanceMissionRepository->getAttendanceMissionById($missionId);

        if (is_null($attendanceMission)) {
            Log::warning('Attendance mission not found', ['mission_id' => $missionId]);
            return ApiResponse::fail(null, '출석 체크 미션이 존재하지 않습니다.');
        }

        if ($attendanceMission->status === 'started') {
            Log::warning('Attendance mission is already started', ['mission_id' => $missionId]);
            return ApiResponse::fail(null, '출석 체크 미션이 진행중입니다.');
        }

        if ($attendanceMission->chance === 0) {
            Log::warning('No chances left for attendance mission', ['mission_id' => $missionId]);
            return ApiResponse::fail(null, '출석 체크 미션 기회를 모두 소진했습니다.');
        }

        $this->attendanceMissionRepository->resetAttendanceMission($missionId);
        $this->userEventMissionStatusRepo->updateStatus(
            $attendanceMission->user_id,
            'attendance',
            UserEventMissionStatus::STATUS_STARTED,
        );

        return ApiResponse::success('출석 체크 미션 초기화 완료');
    }
}

