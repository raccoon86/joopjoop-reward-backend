<?php

namespace App\Console\Commands;

use App\Models\UserEventMissionStatus;
use App\Repositories\Attendance\AttendanceMissionRepository;
use App\Repositories\User\UserEventMissionStatusRepository;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class CheckAttendanceMission extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'attendance:check';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = '출석 미션 체크';

    public function __construct(
        protected AttendanceMissionRepository $attendanceMissionRepository,
        protected UserEventMissionStatusRepository $userEventMissionStatusRepo
    )
    {
        parent::__construct();
    }

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $missions = $this->attendanceMissionRepository->getAttendanceMissionBySubDate();
        foreach ($missions as $mission) {
            if ($mission->status === 'success') {
                $isFailedMission = $this->attendanceMissionRepository->getFailedAttendanceMissionByUserId($mission->user_id);
                $nextMission = $this->attendanceMissionRepository->getNextMission($mission->user_id);
                $isStartMission = $this->attendanceMissionRepository->getStartAttendanceMissionByUserId($mission->user_id);
                if (isset($nextMission) && !$isFailedMission && !$isStartMission) {
                    $nextMission->date = now()->format('Y-m-d');
                    $nextMission->status = 'started';
                    $nextMission->save();
                } else {
                    Log::warning('다음 미션 없음', ['user_id' => $mission->user_id]);
                }
            } else {

                $attendanceMission = $this->attendanceMissionRepository->getAttendanceMissionById($mission->id);
                $attendanceMission->status = "failed";
                $attendanceMission->save();

                $this->userEventMissionStatusRepo->createOrUpdate([
                    'user_id' => $mission->user_id,
                    'event_mission_type' => 'attendance',
                    'status' => UserEventMissionStatus::STATUS_FAILED,
                    'end_date' => now(),
                ]);
            }
        }
    }
}
