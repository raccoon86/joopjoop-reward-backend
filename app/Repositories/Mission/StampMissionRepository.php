<?php

declare(strict_types=1);

namespace App\Repositories\Mission;

use App\Models\StampMission;
use App\Models\StampMissionWinner;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class StampMissionRepository
{
    /**
     * 사용자의 오늘 스탬프 미션 가져오기
     */
    public function getTodayStampMission(int $userId): ?StampMission
    {
        return StampMission::where('user_id', $userId)
            ->where('mission_date', Carbon::today())
            ->first();
    }

    /**
     * 사용자의 최근 스탬프 미션 가져오기
     */
    public function getLastStampMission(int $userId): ?StampMission
    {
        return StampMission::where('user_id', $userId)
            ->orderBy('level', 'desc')
            ->orderBy('mission_date', 'desc')
            ->first();
    }

    /**
     * 사용자의 현재 진행 중인 레벨 가져오기
     */
    public function getCurrentLevel(int $userId): int
    {
        $todayLevel = $this->getTodayStampMission($userId);

        return $todayLevel->level ?? 1;
    }

    /**
     * 사용자의 연속 7일 스탬프 미션 생성
     */
    public function createStampMissionsForUser(int $userId): void
    {
        $today = Carbon::today();

        for ($level = 1; $level <= 7; $level++) {
            // 첫날(level 1)은 in_progress, 나머지는 waiting으로 설정
            $status = $level === 1 ? StampMission::STATUS_IN_PROGRESS : StampMission::STATUS_WAITING;

            StampMission::create([
                'user_id' => $userId,
                'level' => $level,
                'mission_count' => 0,
                'target_mission_count' => 1,
                'is_completed' => false,
                'is_rewarded' => false,
                'status' => $status,
                'mission_date' => $today->copy()->addDays($level - 1),
            ]);
        }
    }

    /**
     * 오늘의 스탬프 미션 미션 카운트 증가
     */
    public function incrementMissionCount(int $userId, int $level): StampMission
    {
        $stampMission = $this->getTodayStampMission($userId);

        if (!$stampMission) {
            return $this->createTodayStampMission($userId, $level);
        }

        // 이미 완료된 미션이면 카운트를 증가시키지 않음
        if ($stampMission->is_completed || $stampMission->status === StampMission::STATUS_COMPLETED) {
            return $stampMission;
        }

        $stampMission->mission_count++;
        $stampMission->save();

        return $stampMission;
    }

    /**
     * 오늘의 스탬프 미션 생성
     */
    private function createTodayStampMission(int $userId, int $level): StampMission
    {
        return StampMission::create([
            'user_id' => $userId,
            'level' => $level,
            'mission_count' => 1,
            'target_mission_count' => 1,
            'is_completed' => false,
            'is_rewarded' => false,
            'status' => StampMission::STATUS_IN_PROGRESS,
            'mission_date' => Carbon::today(),
        ]);
    }

    /**
     * 스탬프 미션 완료 처리
     */
    public function completeStampMission(int $stampMissionId, int $rewardPoints): void
    {
        $stampMission = StampMission::findOrFail($stampMissionId);
        $stampMission->is_completed = true;
        $stampMission->is_rewarded = true;
        $stampMission->reward_points = $rewardPoints;
        $stampMission->status = StampMission::STATUS_COMPLETED;
        $stampMission->save();

        // 7단계 완료 후 모든 미션이 완료되었는지 확인
        if ($stampMission->level === 7) {
            $this->checkAllLevelsCompleted($stampMission->user_id);
            return;
        }

        // 다음 레벨 미션 상태 업데이트 (대기 상태에서 진행 중으로)
        $nextLevel = $stampMission->level + 1;
        if ($nextLevel <= 7) {
            $nextMission = StampMission::where('user_id', $stampMission->user_id)
                ->where('level', $nextLevel)
                ->first();

            if ($nextMission && $nextMission->status === StampMission::STATUS_WAITING) {
                $nextMission->status = StampMission::STATUS_IN_PROGRESS;
                $nextMission->save();
            }
        }
    }

    /**
     * 스탬프 미션 당첨자 등록
     */
    public function registerWinner(int $userId, int $stampMissionId, int $level, int $rewardPoints): StampMissionWinner
    {
        return StampMissionWinner::create([
            'user_id' => $userId,
            'stamp_mission_id' => $stampMissionId,
            'level' => $level,
            'reward_points' => $rewardPoints,
            'won_at' => Carbon::today(),
        ]);
    }

    /**
     * 특정 레벨의 스탬프 미션 당첨자 목록 가져오기
     */
    public function getWinnersByLevel(int $level): Collection
    {
        return StampMissionWinner::with('user')
            ->where('level', $level)
            ->orderBy('created_at', 'desc')
            ->get();
    }

    /**
     * 사용자의 완료된 스탬프 미션 레벨 수 가져오기
     * 현재 활성화된 사이클의 레벨만 계산
     */
    public function getCompletedLevelsCount(int $userId): int
    {
        // 현재 날짜로부터 7일 이내의 미션만 조회 (현재 활성화된 사이클)
        $sevenDaysAgo = Carbon::today()->subDays(7);

        return StampMission::where('user_id', $userId)
            ->where('status', StampMission::STATUS_COMPLETED)
            ->where('mission_date', '>=', $sevenDaysAgo)
            ->count();
    }

    /**
     * 특정 사용자의 특정 레벨 스탬프 미션 가져오기
     */
    public function getStampMissionByLevel(int $userId, int $level): ?StampMission
    {
        return StampMission::where('user_id', $userId)
            ->where('level', $level)
            ->first();
    }

    /**
     * 미션 실패로 표시하고 리셋 처리
     *
     * 실패 시 1단계로 돌아가도록 처리
     */
    public function failAndReset(int $userId): void
    {
        // 트랜잭션 시작
        DB::beginTransaction();

        try {
            // 새로운 스탬프 미션 세트 생성 (1단계부터 다시 시작)
            $this->resetStampMissions($userId);

            DB::commit();
        } catch (\Exception $e) {
            DB::rollback();
            throw $e;
        }
    }

    /**
     * 특정 사용자의 스탬프 미션 초기화 (1단계로 리셋)
     */
    public function resetStampMissions(int $userId): void
    {
        // 기존 스탬프 미션 삭제
        StampMission::where('user_id', $userId)->delete();

        // 새로운 스탬프 미션 생성 (1단계부터 다시 시작)
        $this->createStampMissionsForUser($userId);
    }

    /**
     * 완료되지 않은 어제의 미션 찾기
     *
     * 미션을 수행하지 않으면 실패로 간주하고 1단계로 리셋
     */
    public function findIncompleteYesterdayMissions(): Collection
    {
        $yesterday = Carbon::yesterday();

        return StampMission::where('mission_date', $yesterday)
            ->where('is_completed', false)
            ->with('user')
            ->get();
    }

    /**
     * 매일 00시에 실행되는 미션 상태 체크
     * 1. 어제 미션 중 미완료된 것은 실패로 표시
     * 2. 오늘 미션은 진행 중으로 표시
     */
    public function dailyStatusCheck(): void
    {
        $yesterday = Carbon::yesterday();
        $today = Carbon::today();

        // 어제 미션 중 미완료된 것은 실패로 표시
        StampMission::where('mission_date', $yesterday)
            ->where('is_completed', false)
            ->update(['status' => StampMission::STATUS_FAILED]);

        // 오늘 미션은 진행 중으로 표시
        StampMission::where('mission_date', $today)
            ->whereIn('status', [StampMission::STATUS_WAITING])
            ->update(['status' => StampMission::STATUS_IN_PROGRESS]);
    }

    /**
     * 모든 레벨이 완료되었는지 확인하고 새 사이클 시작
     */
    public function checkAllLevelsCompleted(int $userId): bool
    {
        // 완료된 레벨 수 계산
        $completedLevelsCount = $this->getCompletedLevelsCount($userId);

        // 모든 7단계가 완료되었는지 확인
        if ($completedLevelsCount === 7) {
            // 새로운 사이클 시작 (1단계부터 다시 시작)
            $this->startNewCycle($userId);
            return true;
        }

        return false;
    }

    /**
     * 새로운 스탬프 미션 사이클 시작 (모든 단계 완료 후)
     */
    public function startNewCycle(int $userId): void
    {
        DB::beginTransaction();

        try {
            // 기존 스탬프 미션의 완료 기록 유지 (삭제하지 않고 completed 상태로 유지)
            // 새로운 사이클 시작을 위한 새 미션 세트 생성
            $this->createStampMissionsForUser($userId);

            DB::commit();
        } catch (\Exception $e) {
            DB::rollback();
            Log::error('새 스탬프 미션 사이클 시작 실패: ' . $e->getMessage());
            throw $e;
        }
    }

    /**
     * 레벨 7이 완료된 미션을 찾기
     *
     * 스케줄러에서 자동 사이클 리셋에 사용됨
     */
    public function findCompletedLevel7Missions(): Collection
    {
        // 최근 일주일 이내의 완료된 레벨 7 미션만 가져오기
        $sevenDaysAgo = Carbon::today()->subDays(7);

        return StampMission::where('level', 7)
            ->where('status', StampMission::STATUS_COMPLETED)
            ->where('mission_date', '>=', $sevenDaysAgo)
            ->get();
    }
}
