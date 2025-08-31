<?php

namespace App\Services\Award;

use App\Models\Ranking;
use App\Models\RankingAward;
use App\Models\User;
use App\Repositories\Currency\CurrencyRepository;
use App\Repositories\Ranking\RankingRepository;
use App\Services\Fcm\NotificationService;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use function App\Services\now;

class RankingAwardService
{
    /**
     * 포인트 보상 정의 (순위별)
     */
    const AWARD_POINTS = [
        1 => 10000,
        2 => 7000,
        3 => 5000,
        4 => 3000,
        5 => 1000,
    ];

    protected RankingRepository $rankingRepository;
    protected CurrencyRepository $currencyRepository;
    protected NotificationService $notificationService;

    public function __construct(
        RankingRepository $rankingRepository,
        CurrencyRepository $currencyRepository,
        NotificationService $notificationService
    ) {
        $this->rankingRepository = $rankingRepository;
        $this->currencyRepository = $currencyRepository;
        $this->notificationService = $notificationService;
    }

    /**
     * 월간 포인트 랭킹 어워드 처리
     *
     * @return array 처리 결과
     */
    public function processMonthlyAwards(): array
    {
        Log::info('월간 포인트 랭킹 어워드 처리 시작');

        try {
            return DB::transaction(function () {
                $previousMonthKey = Carbon::now()->subMonth()->format('Y-m');

                // 이전 달의 상위 5위 랭킹 조회
                $topRankings = Ranking::monthly()
                    ->forPeriod($previousMonthKey)
                    ->orderByRank()
                    ->with('user')
                    ->take(5)
                    ->get();

                if ($topRankings->isEmpty()) {
                    Log::warning('해당 월의 랭킹 데이터가 없습니다', [
                        'period_key' => $previousMonthKey
                    ]);
                    return [
                        'success' => false,
                        'message' => '해당 월의 랭킹 데이터가 없습니다',
                        'data' => ['month_key' => $previousMonthKey]
                    ];
                }

                $awardedUsers = [];

                // 각 순위별 어워드 생성 및 포인트 지급
                foreach ($topRankings as $ranking) {
                    $rank = $ranking->current_rank;

                    // 상위 5위까지만 처리
                    if ($rank > 5) {
                        continue;
                    }

                    $points = self::AWARD_POINTS[$rank] ?? 0;
                    $user = $ranking->user;

                    if (!$user) {
                        Log::warning('랭킹 사용자를 찾을 수 없습니다', [
                            'user_id' => $ranking->user_id,
                            'rank' => $rank
                        ]);
                        continue;
                    }

                    // 어워드 생성
                    $award = RankingAward::create([
                        'user_id' => $user->id,
                        'period_type' => 'monthly',
                        'period_key' => $previousMonthKey,
                        'ranking' => $rank,
                        'points_awarded' => $points,
                        'total_points' => $ranking->total_points,
                    ]);

                    // 포인트 지급
                    $user->currency()->increment('points', $points);

                    // 통화 로그 생성
                    $this->currencyRepository->createCurrencyLog(
                        $user,
                        $points,
                        "{$previousMonthKey}월 포인트 랭킹 {$rank}위 보상",
                        0
                    );

                    // 알림 전송
                    $result = $this->sendAwardNotification($user, $rank, $points, $previousMonthKey);
                    if ($result['success']) {
                        $awardedUsers[] = [
                            'user_id' => $user->id,
                            'nickname' => $user->nickname,
                            'rank' => $rank,
                            'points' => $points
                        ];
                    }

                    Log::info('포인트 랭킹 어워드 생성 및 포인트 지급 완료', [
                        'user_id' => $user->id,
                        'rank' => $rank,
                        'points' => $points,
                        'period_key' => $previousMonthKey
                    ]);
                }

                return [
                    'success' => true,
                    'message' => '월간 포인트 랭킹 어워드 처리 완료',
                    'data' => [
                        'month_key' => $previousMonthKey,
                        'awarded_users' => $awardedUsers
                    ]
                ];
            });
        } catch (\Exception $e) {
            Log::error('월간 포인트 랭킹 어워드 처리 중 오류 발생', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return [
                'success' => false,
                'message' => '어워드 처리 중 오류 발생: ' . $e->getMessage(),
                'data' => null
            ];
        }
    }

    /**
     * 어워드 알림 전송
     *
     * @param User $user 사용자
     * @param int $rank 순위
     * @param int $points 보상 포인트
     * @param string $monthKey 월 키
     * @return array 알림 발송 결과
     */
    protected function sendAwardNotification(User $user, int $rank, int $points, string $monthKey): array
    {
        try {
            $monthKey = Carbon::parse($monthKey)->format('Y년 m월');
            $title = '🏆 월간 랭킹 어워드 수상';
            $body = "축하합니다! {$monthKey}랭킹 {$rank}위를 달성하여 {$points}P를 획득했습니다.";
            $data = [
                'type' => 'monthly_ranking_award',
                'time' => now()->toIso8601String(),
                'action' => 'open_ranking',
                'ranking_type' => 'monthly',
                'rank' => $rank,
                'points' => $points,
                'month_key' => $monthKey
            ];

            $result = $this->notificationService->sendToUser($user, $title, $body, $data);

            if ($result && ($result['success'] ?? false)) {
                Log::info('월간 랭킹 어워드 수상 알림 발송 성공', [
                    'user_id' => $user->id,
                    'rank' => $rank
                ]);
            } else {
                Log::warning('월간 랭킹 어워드 수상 알림 발송 실패', [
                    'user_id' => $user->id,
                    'result' => $result
                ]);
            }

            return $result;
        } catch (\Exception $e) {
            Log::error('월간 랭킹 어워드 수상 알림 발송 중 오류 발생', [
                'user_id' => $user->id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return [
                'success' => false,
                'message' => '알림 발송 중 오류 발생: ' . $e->getMessage(),
                'data' => null
            ];
        }
    }
}
