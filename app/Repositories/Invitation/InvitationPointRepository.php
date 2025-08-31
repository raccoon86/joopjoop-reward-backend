<?php

namespace App\Repositories\Invitation;

use App\Models\InvitationPoint;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use function App\Repositories\info;

class InvitationPointRepository
{
    /**
     * 초대 포인트 생성
     *
     * @param int $invitationId 초대 ID
     * @param int $userId 초대자 ID
     * @param int $invitedUserId 초대된 사용자 ID
     * @param int|null $missionId 미션 ID
     * @param int $points 포인트
     * @param string|null $description 설명
     * @return InvitationPoint 생성된 초대 포인트
     */
    public function createInvitationPoint(
        int $invitationId,
        int $userId,
        int $invitedUserId,
        ?int $missionId = null,
        int $points = 110,
    ): InvitationPoint {
        return InvitationPoint::create([
            'invitation_id' => $invitationId,
            'user_id' => $userId,
            'invited_user_id' => $invitedUserId,
            'mission_id' => $missionId,
            'points' => $points,
        ]);
    }

    /**
     * 사용자 ID로 초대 포인트 조회
     *
     * @param int $userId 사용자 ID
     * @return Collection 초대 포인트 목록
     */
    public function getInvitationPointsByUserId(int $userId): Collection
    {
        return InvitationPoint::where('user_id', $userId)->get();
    }

    public function getSumInvitationPointsByUserIDByInvitedUserId(int $userId, int $invitedUserId): int
    {
        $missionPoints = InvitationPoint::where('user_id', $userId)
        ->where('invited_user_id', $invitedUserId)
        ->whereNotNull('mission_id')->sum('points');

        $invitationPoints = InvitationPoint::where('user_id', $userId)
        ->where('invited_user_id', $invitedUserId)
        ->whereNull('mission_id')->sum('points');

        $totalPoints = $missionPoints / 110 + $invitationPoints;
        return $totalPoints;
    }
    /**
     * 사용자 ID와 기간으로 초대 포인트 조회
     *
     * @param int $userId 사용자 ID
     * @param Carbon $startDate 시작일
     * @param Carbon $endDate 종료일
     * @return Collection 초대 포인트 목록
     */
    public function getInvitationPointsByUserIdAndPeriod(int $userId, Carbon $startDate, Carbon $endDate): Collection
    {
        info("{$userId}의 초대 포인트 조회");
        info("시작일: {$startDate}");
        info("종료일: {$endDate}");
        return InvitationPoint::where('user_id', $userId)
            ->whereBetween('created_at', [$startDate, $endDate])
            ->get();
    }

    /**
     * 주간 초대 포인트 조회
     * 일요일부터 토요일까지를 한 주로 계산합니다.
     *
     * @param int $userId 사용자 ID
     * @param string $weekKey 주 키 (YYYY-WW)
     * @return Collection 초대 포인트 목록
     */
    public function getWeeklyInvitationPoints(int $userId, string $weekKey): Collection
    {
        // 주 키 파싱 (YYYY-WW)
        list($year, $week) = explode('-', $weekKey);

        // 현재 주의 일요일 찾기
        $startDate = Carbon::create((int)$year, 1, 1)->addWeeks((int)$week - 1);
        while ($startDate->dayOfWeek !== Carbon::SUNDAY) {
            $startDate->subDay();
        }
        $startDate->startOfDay();

        // 해당 주의 토요일 찾기
        $endDate = $startDate->copy()->addDays(6)->endOfDay();

        info("주간 기간 계산: {$weekKey}");
        info("시작일: {$startDate->toDateTimeString()} (일요일)");
        info("종료일: {$endDate->toDateTimeString()} (토요일)");
        return $this->getInvitationPointsByUserIdAndPeriod($userId, $startDate, $endDate);
    }

    /**
     * 월간 초대 포인트 조회
     *
     * @param int $userId 사용자 ID
     * @param string $monthKey 월 키 (YYYY-MM)
     * @return Collection 초대 포인트 목록
     */
    public function getMonthlyInvitationPoints(int $userId, string $monthKey): Collection
    {
        // 월 키 파싱 (YYYY-MM)
        list($year, $month) = explode('-', $monthKey);

        $startDate = Carbon::createFromDate((int)$year, (int)$month, 1)->startOfMonth();
        $endDate = Carbon::createFromDate((int)$year, (int)$month, 1)->endOfMonth();

        return $this->getInvitationPointsByUserIdAndPeriod($userId, $startDate, $endDate);
    }

    /**
     * 주간 총 초대 포인트 계산
     *
     * @param int $userId 사용자 ID
     * @param string $weekKey 주 키 (YYYY-WW)
     * @return int 총 포인트
     */
    public function calculateWeeklyTotalPoints(int $userId, string $weekKey): int
    {
        info("주간 총 초대 포인트 계산 : {$weekKey}");
        $points = $this->getWeeklyInvitationPoints($userId, $weekKey);
        return $points->sum('points');
    }

    /**
     * 월간 총 초대 포인트 계산
     *
     * @param int $userId 사용자 ID
     * @param string $monthKey 월 키 (YYYY-MM)
     * @return int 총 포인트
     */
    public function calculateMonthlyTotalPoints(int $userId, string $monthKey): int
    {
        $points = $this->getMonthlyInvitationPoints($userId, $monthKey);
        return $points->sum('points');
    }

    /**
     * 초대된 사용자의 미션 완료 여부 확인
     *
     * @param int $invitationId 초대 ID
     * @param int $invitedUserId 초대된 사용자 ID
     * @param int $missionId 미션 ID
     * @return bool 완료 여부
     */
    public function hasMissionCompleted(int $invitationId, int $invitedUserId, int $missionId): bool
    {
        return InvitationPoint::where([
            'invitation_id' => $invitationId,
            'invited_user_id' => $invitedUserId,
            'mission_id' => $missionId,
        ])->exists();
    }
}
