<?php

declare(strict_types=1);

namespace App\Repositories\Award;

use App\Models\InvitationRankingAward;
use App\Models\RankingAward;
use Carbon\Carbon;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class AwardRepository
{
    /**
     * 주간 초대 랭킹 조회
     */
    public function getWeeklyInviteRanking(int $perPage = 10, int $page = 1): LengthAwarePaginator
    {
        return InvitationRankingAward::select('period_key')
            ->weekly()
            ->groupBy('period_key')
            ->paginate($perPage, ['*'], 'page', $page);
    }

    /**
     * 월간 초대 랭킹 조회
     */
    public function getMonthlyInviteRanking(int $perPage = 10, int $page = 1): LengthAwarePaginator
    {
        return InvitationRankingAward::select('period_key')
        ->monthly()
        ->groupBy('period_key')
        ->paginate($perPage, ['*'], 'page', $page);
    }

    /**
     * 월간 포인트 랭킹 조회
     */
    public function getMonthlyPointRanking(int $perPage = 10, int $page = 1): LengthAwarePaginator
    {
        return RankingAward::select('period_key')
        ->monthly()
        ->groupBy('period_key')
        ->paginate($perPage, ['*'], 'page', $page);
    }

    /**
     * 전체 랭킹 조회 (최신 월간 데이터 기준)
     */
    public function getTotalRanking(): array
    {
        $currentMonth = Carbon::now()->format('Y-m');

        // 초대 랭킹과 포인트 랭킹을 합쳐서 종합 랭킹 생성
        $inviteRankings = InvitationRankingAward::with('user:id,name,profile_image')
            ->monthly()
            ->forPeriod($currentMonth)
            ->get()
            ->keyBy('user_id');

        $pointRankings = RankingAward::with('user:id,name,profile_image')
            ->monthly()
            ->where('period_key', $currentMonth)
            ->get()
            ->keyBy('user_id');

        $totalRankings = [];

        // 초대 랭킹 기준으로 합산
        foreach ($inviteRankings as $userId => $inviteAward) {
            $pointAward = $pointRankings->get($userId);

            $totalRankings[] = [
                'user_id' => $userId,
                'user' => $inviteAward->user,
                'invite_ranking' => $inviteAward->ranking,
                'invite_points' => $inviteAward->total_points,
                'point_ranking' => $pointAward ? $pointAward->ranking : null,
                'point_total' => $pointAward ? $pointAward->total_points : 0,
                'total_score' => $inviteAward->total_points + ($pointAward ? $pointAward->total_points : 0),
            ];
        }

        // 포인트 랭킹에만 있는 사용자 추가
        foreach ($pointRankings as $userId => $pointAward) {
            if (!$inviteRankings->has($userId)) {
                $totalRankings[] = [
                    'user_id' => $userId,
                    'user' => $pointAward->user,
                    'invite_ranking' => null,
                    'invite_points' => 0,
                    'point_ranking' => $pointAward->ranking,
                    'point_total' => $pointAward->total_points,
                    'total_score' => $pointAward->total_points,
                ];
            }
        }

        // 총점 기준으로 정렬
        usort($totalRankings, function ($a, $b) {
            return $b['total_score'] <=> $a['total_score'];
        });

        // 순위 부여
        foreach ($totalRankings as $index => &$ranking) {
            $ranking['total_ranking'] = $index + 1;
        }

        return $totalRankings;
    }

    public function getDetailInviteRanking(string $periodKey, int $perPage = 10, int $page = 1): LengthAwarePaginator
    {
        return InvitationRankingAward::with('user:id,nickname,profile_photo_url')
            ->select('user_id', 'ranking', 'total_points', 'points_awarded')
            ->where('period_key', $periodKey)
            ->orderBy('ranking', 'asc')
            ->paginate($perPage, ['*'], 'page', $page);
    }

    public function getDetailPointRanking(string $periodKey, int $perPage = 10, int $page = 1): LengthAwarePaginator
    {
        return RankingAward::with('user:id,nickname,profile_photo_url')
            ->select('user_id', 'ranking', 'total_points', 'points_awarded')
            ->where('period_key', $periodKey)
            ->orderBy('ranking', 'asc')
            ->paginate($perPage, ['*'], 'page', $page);
    }
}
