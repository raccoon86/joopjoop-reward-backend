<?php

namespace App\Repositories\Attendance;

use App\Models\AttendanceMission;
use Illuminate\Support\Collection;
use function App\Repositories\now;

class AttendanceMissionRepository
{
    public function getAttendanceMissionById(int $id): ?AttendanceMission
    {
        return AttendanceMission::find(id: $id);
    }

    public function getNextMission(int $userId): ?AttendanceMission
    {
        return AttendanceMission::where('user_id', $userId)
            ->where('status', 'waiting')
            ->orderBy('level', 'asc')
            ->first();
    }

    public function getGeneralMissionByUserId(int $userId): ?AttendanceMission
    {
        return AttendanceMission::where('user_id', $userId)
            ->where('status', 'started')
            ->whereIn('level', [1, 2, 3, 5, 7, 9])
            ->orderBy('level', 'asc')
            ->first();
    }

    public function getLoginMissionByUserId(int $userId): ?AttendanceMission
    {
        return AttendanceMission::where('user_id', $userId)
            ->where('status', 'started')
            ->where('level', 4)
            ->orderBy('level', 'asc')
            ->first();
    }

    public function getFortuneMissionByUserId(int $userId): ?AttendanceMission
    {
        return AttendanceMission::where('user_id', $userId)
            ->where('status', 'started')
            ->where('level', 6)
            ->orderBy('level', 'asc')
            ->first();
    }

    public function getFriendMissionByUserId(int $userId): ?AttendanceMission
    {
        return AttendanceMission::where('user_id', $userId)
            ->where('status', 'started')
            ->whereIn('level', [8, 10])
            ->orderBy('level', 'asc')
            ->first();
    }

    public function getTotalAttendanceMissions(int $userId): Collection
    {
        return AttendanceMission::where('user_id', $userId)->get();
    }

    public function getSuccessAttendanceMissionCountByUserId(int $userId): int
    {
        return AttendanceMission::where('user_id', $userId)->where('status', 'success')->count();
    }

    public function getFailedAttendanceMissionByUserId(int $userId): bool
    {
        return AttendanceMission::where('user_id', $userId)->where('status', 'failed')->exists();
    }

    public function getStartAttendanceMissionByUserId(int $userId): bool
    {
        return AttendanceMission::where('user_id', $userId)->where('status', 'started')->exists();
    }

    public function existsAttendanceMissionByUserId(int $userId): bool
    {
        return AttendanceMission::where('user_id', $userId)->exists();
    }

    public function createAttendanceMission(int $userId): void
    {
        $missions = [
            1 => ['targetMissionCount' => 3, 'point' => 60, 'status' => 'started'],
            2 => ['targetMissionCount' => 3, 'point' => 60, 'status' => 'waiting'],
            3 => ['targetMissionCount' => 3, 'point' => 60, 'status' => 'waiting'],
            4 => ['targetMissionCount' => 1, 'point' => 50, 'status' => 'waiting'],
            5 => ['targetMissionCount' => 5, 'point' => 60, 'status' => 'waiting'],
            6 => ['targetMissionCount' => 1, 'point' => 50, 'status' => 'waiting'],
            7 => ['targetMissionCount' => 7, 'point' => 70, 'status' => 'waiting'],
            8 => ['targetMissionCount' => 1, 'point' => 100, 'status' => 'waiting'],
            9 => ['targetMissionCount' => 9, 'point' => 90, 'status' => 'waiting'],
            10 => ['targetMissionCount' => 1, 'point' => 350, 'status' => 'waiting'],
        ];

        foreach ($missions as $day => $details) {
            AttendanceMission::create([
                'user_id' => $userId,
                'date' => $day === 1 ? now()->format('Y-m-d') : null,
                'status' => $details['status'],
                'points' => $details['point'],
                'level' => $day,
                'target_mission_count' => $details['targetMissionCount'],
            ]);
        }
    }

    public function getAcquiredAllMissionRewardByUserId(int $userId): int
    {
        return AttendanceMission::where('user_id', $userId)->where('status', 'success')->sum('points');
    }

    public function resetAttendanceMission(int $missionId): void
    {
        $attendanceMission = AttendanceMission::find($missionId);
        $attendanceMission->status = 'started';
        $attendanceMission->complete_mission_count = 0;
        $attendanceMission->date = now()->format('Y-m-d');
        $attendanceMission->chance -= 1;
        $attendanceMission->save();
    }
    public function getAttendanceMissionBySubDate(): Collection
    {
        $date = now()->subDay()->format('Y-m-d');
        return AttendanceMission::where('date', operator: $date)->get();
    }
}
