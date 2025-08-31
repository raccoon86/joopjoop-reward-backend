<?php

namespace App\Services\Ranking;

use App\Models\MonthlyRankingAward;
use App\Models\Ranking;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class MonthlyRankingAwardService
{
    private const POINTS = [
        1 => 10000, // 1위
        2 => 5000,  // 2위
        3 => 3000,  // 3위
        4 => 2000,  // 4위
        5 => 1000,  // 5위
    ];

    public function processMonthlyAwards(): array
    {
        try {
            DB::beginTransaction();

            $monthKey = Carbon::now()->subMonth()->format('Y-m');

            // 이미 처리된 월인지 확인
            if (MonthlyRankingAward::where('month_key', $monthKey)->exists()) {
                return [
                    'success' => false,
                    'message' => '이미 처리된 월입니다.',
                ];
            }

            // 상위 5명의 사용자 조회
            $topUsers = Ranking::query()
                ->with('user')
                ->monthly()
                ->forPeriod($monthKey)
                ->orderByRank()
                ->limit(5)
                ->get();

            $awardedUsers = [];
            foreach ($topUsers as $index => $ranking) {
                $rank = $index + 1;
                $points = self::POINTS[$rank] ?? 0;

                // 어워드 기록
                MonthlyRankingAward::create([
                    'user_id' => $ranking->user_id,
                    'rank' => $rank,
                    'points' => $points,
                    'month_key' => $monthKey,
                ]);

                // 포인트 지급
                $ranking->user->increment('points', $points);

                $awardedUsers[] = [
                    'user_id' => $ranking->user_id,
                    'nickname' => $ranking->user->nickname,
                    'rank' => $rank,
                    'points' => $points,
                ];
            }

            DB::commit();

            return [
                'success' => true,
                'message' => '월간 랭킹 어워드 처리가 완료되었습니다.',
                'data' => [
                    'month_key' => $monthKey,
                    'awarded_users' => $awardedUsers,
                ],
            ];

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('월간 랭킹 어워드 처리 실패', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return [
                'success' => false,
                'message' => '월간 랭킹 어워드 처리 중 오류가 발생했습니다.',
            ];
        }
    }

    public function sendMonthlyAwardNotifications(string $monthKey): array
    {
        try {
            $awards = MonthlyRankingAward::with('user')
                ->where('month_key', $monthKey)
                ->get();

            $notifiedCount = 0;
            $failedCount = 0;

            foreach ($awards as $award) {
                try {
                    // 알림 발송 로직 구현
                    // 예: $award->user->notify(new MonthlyRankingAwardNotification($award));
                    $notifiedCount++;
                } catch (\Exception $e) {
                    Log::error('월간 랭킹 어워드 알림 발송 실패', [
                        'user_id' => $award->user_id,
                        'error' => $e->getMessage(),
                    ]);
                    $failedCount++;
                }
            }

            return [
                'success' => true,
                'message' => '알림 발송이 완료되었습니다.',
                'data' => [
                    'notified_count' => $notifiedCount,
                    'failed_count' => $failedCount,
                ],
            ];

        } catch (\Exception $e) {
            Log::error('월간 랭킹 어워드 알림 발송 실패', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return [
                'success' => false,
                'message' => '알림 발송 중 오류가 발생했습니다.',
            ];
        }
    }
}
