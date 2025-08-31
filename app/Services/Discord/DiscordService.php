<?php

declare(strict_types=1);

namespace App\Services\Discord;

use App\Models\Mission;
use App\Models\Shop;
use App\Models\User;
use App\Models\UserMissionLog;
use App\Models\UserVoucher;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use function App\Services\collect;
use function App\Services\config;
use function App\Services\now;

class DiscordService
{
    /**
     * 회원가입 정보를 Discord 웹훅으로 전송
     *
     * @param User $user 가입한 사용자
     * @param User|null $inviter 초대한 사용자 (있는 경우)
     * @param bool $isExistingUser 기존 사용자가 초대 코드를 사용한 경우
     * @return void
     */
    public function sendSignupNotification(User $user, ?User $inviter = null, bool $isExistingUser = false): void
    {
        try {
            $webhookUrl = config('services.discord.signup_webhook_url');

            if (empty($webhookUrl)) {
                Log::warning('Discord signup webhook URL is not configured');
                return;
            }

            switch ($user->provider) {
                case 'email':
                    $provider = '이메일 가입';
                    break;
                case 'kakao':
                    $provider = '카카오 로그인';
                    break;
                case 'google':
                    $provider = '구글 로그인';
                    break;
                case 'apple':
                    $provider = '애플 로그인';
                    break;
                case 'naver':
                    $provider = '네이버 로그인';
                    break;
                default:
                    $provider = '이메일 가입';
                    break;
            }

            $content = $isExistingUser
                ? "🎮 **기존 회원이 초대 코드를 사용했습니다!**"
                : "🎉 **새로운 회원이 가입했습니다!**";

            $fields = [
                [
                    'name' => '이름',
                    'value' => $user->name,
                    'inline' => true
                ],
                [
                    'name' => '닉네임',
                    'value' => $user->nickname,
                    'inline' => true
                ],
                [
                    'name' => '이메일',
                    'value' => $user->email,
                    'inline' => true
                ],
                [
                    'name' => '가입 방식',
                    'value' => $provider,
                    'inline' => true
                ],
                [
                    'name' => '가입 일시',
                    'value' => $user->created_at->format('Y-m-d H:i:s'),
                    'inline' => true
                ],
                [
                    'name' => '마케팅 동의',
                    'value' => $user->is_marketing_agreed ? '동의함' : '동의하지 않음',
                    'inline' => true
                ]
            ];

            // 초대자 정보가 있는 경우 추가
            if ($inviter) {
                $fields[] = [
                    'name' => '초대자',
                    'value' => "**{$inviter->name}** ({$inviter->nickname})",
                    'inline' => false
                ];
            }

            $embed = [
                'title' => $isExistingUser ? '초대 코드 사용 알림' : '회원가입 알림',
                'description' => "사용자 ID: {$user->id}",
                'color' => 3066993, // 초록색
                'fields' => $fields,
                'timestamp' => now()->toIso8601String()
            ];

            Log::debug($isExistingUser ? '초대 코드 사용 알림 전송 시도' : '회원가입 알림 전송 시도', [
                'user_id' => $user->id,
                'webhook_url' => $webhookUrl,
                'is_existing_user' => $isExistingUser
            ]);

            Http::post($webhookUrl, [
                'content' => $content,
                'embeds' => [$embed]
            ]);

            Log::info($isExistingUser ? 'Discord invitation code usage notification sent' : 'Discord signup notification sent', [
                'user_id' => $user->id,
                'is_existing_user' => $isExistingUser
            ]);
        } catch (\Exception $e) {
            Log::error('Failed to send Discord signup notification', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'user_id' => $user->id,
                'is_existing_user' => $isExistingUser
            ]);
        }
    }

    /**
     * 키워드 신고 정보를 Discord 웹훅으로 전송
     *
     * @param User $reporter 신고자
     * @param Shop $shop 신고된 가맹점
     * @param string $keyword 신고된 키워드
     * @param int $reportCount 신고 횟수
     * @param bool $isActive 활성화 여부
     * @return void
     */
    public function sendKeywordReportNotification(User $reporter, Shop $shop, string $keyword, bool $isActive): void
    {
        try {
            $webhookUrl = config('services.discord.keyword_report_webhook_url');

            Log::debug('키워드 신고 웹훅 URL', ['webhook_url' => $webhookUrl]);

            if (empty($webhookUrl)) {
                Log::warning('Discord keyword report webhook URL is not configured');
                return;
            }

            // 금일 미션 완료 횟수 조회
            $todayCompletedCount = UserMissionLog::where('shop_id', $shop->id)
                ->where('keyword', $keyword)
                ->where('status', 'success')
                ->whereDate('created_at', now()->format('Y-m-d'))
                ->count();

            $content = "⚠️ **키워드 신고가 접수되었습니다!**";

            $fields = [
                [
                    'name' => '신고자',
                    'value' => "**{$reporter->name}** (ID: {$reporter->id})",
                    'inline' => true
                ],
                [
                    'name' => '신고자 닉네임',
                    'value' => $reporter->nickname ?? '없음',
                    'inline' => true
                ],
                [
                    'name' => '신고 가맹점',
                    'value' => "**{$shop->name}** (ID: {$shop->id})",
                    'inline' => true
                ],
                [
                    'name' => '신고 키워드',
                    'value' => "**{$keyword}**",
                    'inline' => true
                ],
                [
                    'name' => '활성화 여부',
                    'value' => $isActive ? '✅ 활성화' : '❌ 비활성화',
                    'inline' => true
                ],
                [
                    'name' => '금일 미션 완료 횟수',
                    'value' => "{$todayCompletedCount}회",
                    'inline' => true
                ],
                [
                    'name' => '신고 일시',
                    'value' => now()->format('Y-m-d H:i:s'),
                    'inline' => true
                ]
            ];

            $embed = [
                'title' => '키워드 신고 알림',
                'description' => "가맹점 '{$shop->name}'의 키워드 '{$keyword}'에 대한 신고가 접수되었습니다.",
                'color' => 15158332, // 빨간색
                'fields' => $fields,
                'timestamp' => now()->toIso8601String()
            ];

            $payload = [
                'content' => $content,
                'embeds' => [$embed]
            ];

            // 디버그 로그 추가
            Log::debug('Sending Discord keyword report notification', [
                'webhook_url' => $webhookUrl,
                'payload' => $payload
            ]);

            // 응답 확인 로직 추가
            $response = Http::timeout(10)->post($webhookUrl, $payload);

            if ($response->successful()) {
                Log::info('Discord keyword report notification sent successfully', [
                    'reporter_id' => $reporter->id,
                    'shop_id' => $shop->id,
                    'keyword' => $keyword,
                    'status_code' => $response->status()
                ]);
            } else {
                Log::error('Discord API returned an error', [
                    'status_code' => $response->status(),
                    'response_body' => $response->body(),
                    'reporter_id' => $reporter->id,
                    'shop_id' => $shop->id,
                    'keyword' => $keyword
                ]);
            }
        } catch (\Exception $e) {
            Log::error('Failed to send Discord keyword report notification', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'reporter_id' => $reporter->id,
                'shop_id' => $shop->id,
                'keyword' => $keyword
            ]);
        }
    }

    /**
     * 일일 미션 리포트를 Discord 웹훅으로 전송
     *
     * @param Carbon|null $date 리포트를 생성할 날짜 (기본값: 어제)
     * @return void
     */
    public function sendDailyMissionReport(?Carbon $date = null): void
    {
        try {
            Log::debug('일일 미션 리포트 시작');

            $webhookUrl = config('services.discord.mission_report_webhook_url');

            if (empty($webhookUrl)) {
                Log::warning('Discord mission report webhook URL is not configured');
                return;
            }

            // 날짜 설정 (기본값: 어제)
            $targetDate = $date ?? Carbon::yesterday();
            $startDate = $targetDate->copy()->startOfDay();
            $endDate = $targetDate->copy()->endOfDay();

            // 1. 미션 통계
            Log::debug('미션 통계 수집 시작');
            $totalMissions = $this->getMissionStatistics($startDate, $endDate);
            Log::debug('미션 통계 수집 완료', ['total_missions' => $totalMissions['total']]);

            // 2. 가맹점 미션 통계
            Log::debug('가맹점 미션 통계 수집 시작');
            $shopMissions = $this->getShopMissionStatistics($startDate, $endDate);
            Log::debug('가맹점 미션 통계 수집 완료', ['shop_count' => count($shopMissions)]);

            // 3. 유저 통계
            Log::debug('유저 통계 수집 시작');
            $userStatistics = $this->getUserStatistics($startDate, $endDate);
            Log::debug('유저 통계 수집 완료', [
                'new_users_count' => $userStatistics['new_users_count'],
                'purchased_users_count' => count($userStatistics['purchased_users'])
            ]);

            // 1. 요약 정보 전송
            $this->sendDailySummarySection($webhookUrl, $targetDate, $totalMissions, $shopMissions, $userStatistics);

            // 2. 미션 통계 전송 (시간별)
            $this->sendMissionHourlyStatisticsSection($webhookUrl, $totalMissions, $targetDate);

            // 3. 미션 통계 전송 (유저별)
            $this->sendMissionUserStatisticsSection($webhookUrl, $totalMissions, $targetDate);

            // 4. 가맹점 미션 통계 전송
            $this->sendShopMissionStatisticsSection($webhookUrl, $shopMissions, $targetDate);

            // 5. 유저 통계 전송
            $this->sendUserStatisticsSection($webhookUrl, $userStatistics, $targetDate);

            Log::info('Discord daily mission report sent successfully', [
                'date' => $targetDate->format('Y-m-d')
            ]);
        } catch (\Exception $e) {
            Log::error('Failed to send Discord daily mission report', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'date' => ($date ?? Carbon::yesterday())->format('Y-m-d'),
                'line' => $e->getLine(),
                'file' => $e->getFile()
            ]);
        }
    }

    /**
     * 일일 요약 정보를 Discord 웹훅으로 전송
     *
     * @param string $webhookUrl
     * @param Carbon $targetDate
     * @param array $totalMissions
     * @param array $shopMissions
     * @param array $userStatistics
     * @return void
     */
    private function sendDailySummarySection(string $webhookUrl, Carbon $targetDate, array $totalMissions, array $shopMissions, array $userStatistics): void
    {
        try {
            $content = "# 📈 **{$targetDate->format('Y년 m월 d일')} 일일 리포트**\n\n";
            $content .= "> " . $this->getDayOfWeekEmoji($targetDate->dayOfWeek) . " **" . $targetDate->format('Y년 m월 d일') . " (" . $this->getDayOfWeekName($targetDate->dayOfWeek) . "요일)**\n";
            $content .= "> 전일 서비스 이용 현황을 정리한 리포트입니다.\n\n";

            // 주요 지표 요약
            $content .= "## 주요 지표 요약\n";
            $content .= "- 📊 **총 미션 수**: " . $totalMissions['total'] . "회\n";
            $content .= "- 🏪 **미션 수행 가맹점**: " . count($shopMissions) . "개\n";
            $content .= "- 👥 **신규 가입자**: " . $userStatistics['new_users_count'] . "명\n";

            if (!empty($userStatistics['purchased_users'])) {
                $totalAmount = array_sum(array_column($userStatistics['purchased_users'], 'value'));
                $content .= "- 💰 **상품권 구매 금액**: " . number_format($totalAmount) . "원\n";
            }

            // 요약 정보 임베드
            $summaryEmbed = [
                'title' => '📊 일일 리포트 요약',
                'description' => "**{$targetDate->format('Y년 m월 d일')}** 서비스 이용 현황 요약입니다.",
                'color' => 0x00AAFF,
                'timestamp' => now()->toIso8601String(),
                'footer' => [
                    'text' => '일일 리포트 요약 정보'
                ]
            ];

            $payload = [
                'content' => $content,
                'embeds' => [$summaryEmbed]
            ];

            $response = Http::timeout(10)->post($webhookUrl, $payload);

            if (!$response->successful()) {
                Log::error('Discord API returned an error for daily summary section', [
                    'status_code' => $response->status(),
                    'response_body' => $response->body(),
                    'date' => $targetDate->format('Y-m-d')
                ]);
            }
        } catch (\Exception $e) {
            Log::error('Failed to send daily summary section', [
                'error' => $e->getMessage(),
                'date' => $targetDate->format('Y-m-d')
            ]);
        }
    }

    /**
     * 미션 시간별 통계 섹션을 Discord 웹훅으로 전송
     *
     * @param string $webhookUrl
     * @param array $missionStats
     * @param Carbon $targetDate
     * @return void
     */
    private function sendMissionHourlyStatisticsSection(string $webhookUrl, array $missionStats, Carbon $targetDate): void
    {
        try {
            $content = "## 📊 미션 시간별 통계 ({$targetDate->format('Y-m-d')})";

            // 시간별 미션 완료 수 포맷팅
            $maxHourlyCount = !empty($missionStats['hourly']) ? max($missionStats['hourly']) : 1;

            // 디버그 로그 추가 - 시간별 데이터 확인
            Log::debug('시간별 미션 데이터 상세', [
                'hourly_data' => $missionStats['hourly'],
                'max_count' => $maxHourlyCount,
                'data_type' => gettype($missionStats['hourly']),
                'data_count' => count($missionStats['hourly']),
                'has_18_hour' => isset($missionStats['hourly'][18]),
                'has_19_hour' => isset($missionStats['hourly'][19]),
                'has_20_hour' => isset($missionStats['hourly'][20]),
                'has_21_hour' => isset($missionStats['hourly'][21]),
                'has_22_hour' => isset($missionStats['hourly'][22]),
                'has_23_hour' => isset($missionStats['hourly'][23]),
                'hour_18_value' => $missionStats['hourly'][18] ?? 'not set',
                'hour_19_value' => $missionStats['hourly'][19] ?? 'not set',
                'hour_20_value' => $missionStats['hourly'][20] ?? 'not set',
                'hour_21_value' => $missionStats['hourly'][21] ?? 'not set',
                'hour_22_value' => $missionStats['hourly'][22] ?? 'not set',
                'hour_23_value' => $missionStats['hourly'][23] ?? 'not set',
                'all_hours' => array_keys($missionStats['hourly'])
            ]);

            // 시간대 그룹화 (6시간 단위)
            $timeGroups = [
                '새벽 (00-05시)' => [0, 1, 2, 3, 4, 5],
                '오전 (06-11시)' => [6, 7, 8, 9, 10, 11],
                '오후 (12-17시)' => [12, 13, 14, 15, 16, 17],
                '저녁 (18-23시)' => [18, 19, 20, 21, 22, 23],
            ];

            // 각 시간대 그룹별로 별도 메시지 전송
            foreach ($timeGroups as $groupName => $hours) {
                $hourlyMissionText = "**{$groupName}**\n";

                foreach ($hours as $i) {
                    // 해당 시간대의 미션 수 (없으면 0)
                    $count = isset($missionStats['hourly'][$i]) ? (int)$missionStats['hourly'][$i] : 0;

                    // 그래프 바 길이 계산
                    $barLength = $maxHourlyCount > 0 ? (int)(($count / $maxHourlyCount) * 10) : 0;

                    // 그래프 바 생성
                    $bar = str_repeat('🟦', min($barLength, 5)) . str_repeat('⬜', 5 - min($barLength, 5));

                    if ($barLength > 5) {
                        $bar .= str_repeat('🟩', min($barLength - 5, 3)) . str_repeat('⬜', 3 - min($barLength - 5, 3));
                    } else {
                        $bar .= str_repeat('⬜', 3);
                    }

                    if ($barLength > 8) {
                        $bar .= str_repeat('🟥', min($barLength - 8, 2)) . str_repeat('⬜', 2 - min($barLength - 8, 2));
                    } else {
                        $bar .= str_repeat('⬜', 2);
                    }

                    // 시간과 미션 수 출력
                    $hourlyMissionText .= sprintf("`%02d시` %s `%d회`\n", $i, $bar, $count);

                    // 디버그 로그 추가 - 각 시간대별 처리 확인
                    if ($i >= 17) {
                        Log::debug("시간대 {$i}시 처리", [
                            'count' => $count,
                            'bar_length' => $barLength,
                            'bar' => $bar
                        ]);
                    }
                }

                // 디버그 로그 추가
                Log::debug('시간대별 미션 데이터', [
                    'group_name' => $groupName,
                    'text_length' => strlen($hourlyMissionText)
                ]);

                $hourlyEmbed = [
                    'title' => "⏰ {$groupName} 미션 완료 통계",
                    'description' => "**총 미션 수**: `{$missionStats['total']}회`",
                    'color' => 3447003, // 파란색
                    'fields' => [
                        [
                            'name' => "⏰ {$groupName} 미션 완료 수",
                            'value' => $hourlyMissionText ?: '데이터 없음',
                            'inline' => false
                        ]
                    ],
                    'footer' => [
                        'text' => '미션 시간별 통계 | 그래프: 🟦 일반 🟩 많음 🟥 매우 많음'
                    ],
                    'timestamp' => now()->toIso8601String()
                ];

                $groupPayload = [
                    'content' => $groupName === '새벽 (00-05시)' ? $content : '',
                    'embeds' => [$hourlyEmbed]
                ];

                $response = Http::timeout(10)->post($webhookUrl, $groupPayload);

                if (!$response->successful()) {
                    Log::error("Discord API returned an error for {$groupName} statistics section", [
                        'status_code' => $response->status(),
                        'response_body' => $response->body(),
                        'date' => $targetDate->format('Y-m-d')
                    ]);
                }
            }

            // 전체 요약 정보 전송
            $summaryEmbed = [
                'title' => '⏰ 시간대별 미션 완료 요약',
                'description' => "**총 미션 수**: `{$missionStats['total']}회`",
                'color' => 0x00AAFF,
                'fields' => [
                    [
                        'name' => '📊 시간대별 미션 분포',
                        'value' => $this->createHourlyDistributionSummary($missionStats['hourly']),
                        'inline' => false
                    ]
                ],
                'footer' => [
                    'text' => '미션 시간별 통계 요약'
                ],
                'timestamp' => now()->toIso8601String()
            ];

            $summaryPayload = [
                'embeds' => [$summaryEmbed]
            ];

            $response = Http::timeout(10)->post($webhookUrl, $summaryPayload);

            if (!$response->successful()) {
                Log::error('Discord API returned an error for hourly summary section', [
                    'status_code' => $response->status(),
                    'response_body' => $response->body(),
                    'date' => $targetDate->format('Y-m-d')
                ]);
            }
        } catch (\Exception $e) {
            Log::error('Failed to send mission hourly statistics section', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'date' => $targetDate->format('Y-m-d')
            ]);
        }
    }

    /**
     * 시간대별 미션 분포 요약 텍스트 생성
     *
     * @param array $hourlyData
     * @return string
     */
    private function createHourlyDistributionSummary(array $hourlyData): string
    {
        $timeGroups = [
            '새벽 (00-05시)' => [0, 1, 2, 3, 4, 5],
            '오전 (06-11시)' => [6, 7, 8, 9, 10, 11],
            '오후 (12-17시)' => [12, 13, 14, 15, 16, 17],
            '저녁 (18-23시)' => [18, 19, 20, 21, 22, 23],
        ];

        $groupTotals = [];
        $totalMissions = 0;

        foreach ($timeGroups as $groupName => $hours) {
            $groupTotal = 0;
            foreach ($hours as $hour) {
                $groupTotal += isset($hourlyData[$hour]) ? (int)$hourlyData[$hour] : 0;
            }
            $groupTotals[$groupName] = $groupTotal;
            $totalMissions += $groupTotal;
        }

        $summary = '';
        foreach ($groupTotals as $groupName => $count) {
            $percentage = $totalMissions > 0 ? round(($count / $totalMissions) * 100, 1) : 0;
            $summary .= sprintf("**%s**: `%d회` (%.1f%%)\n", $groupName, $count, $percentage);
        }

        return $summary;
    }

    /**
     * 미션 유저별 통계 섹션을 Discord 웹훅으로 전송
     *
     * @param string $webhookUrl
     * @param array $missionStats
     * @param Carbon $targetDate
     * @return void
     */
    private function sendMissionUserStatisticsSection(string $webhookUrl, array $missionStats, Carbon $targetDate): void
    {
        try {
            $content = "## 👑 미션 유저별 통계 ({$targetDate->format('Y-m-d')})";

            // 최대 미션 수행 유저 포맷팅
            $topUsersText = '';

            // 상위 3명은 특별히 강조
            $topThreeUsers = array_slice($missionStats['top_users']->toArray(), 0, 3);
            if (!empty($topThreeUsers)) {
                $topUsersText .= "**🏆 명예의 전당**\n";
                foreach ($topThreeUsers as $index => $user) {
                    $medal = '';
                    if ($index === 0) $medal = '🥇';
                    else if ($index === 1) $medal = '🥈';
                    else if ($index === 2) $medal = '🥉';

                    $topUsersText .= sprintf("%s **%s** - `%d회`\n", $medal, $user['nickname'], $user['mission_count']);
                }

                // 나머지 유저들
                if (count($missionStats['top_users']) > 3) {
                    $topUsersText .= "\n**👥 상위 랭커**\n";
                    for ($i = 3; $i < min(10, count($missionStats['top_users'])); $i++) {
                        $user = $missionStats['top_users'][$i];
                        $topUsersText .= sprintf("`%2d위` %s - `%d회`\n", $i + 1, $user['nickname'], $user['mission_count']);
                    }
                }
            }

            $userEmbed = [
                'title' => '👑 최다 미션 수행 유저',
                'description' => "**총 미션 수**: `{$missionStats['total']}회`",
                'color' => 0xF1C40F, // 노란색
                'fields' => [
                    [
                        'name' => '👑 최다 미션 수행 유저',
                        'value' => $topUsersText ?: '데이터 없음',
                        'inline' => false
                    ]
                ],
                'footer' => [
                    'text' => '미션 유저별 통계'
                ],
                'timestamp' => now()->toIso8601String()
            ];

            $payload = [
                'content' => $content,
                'embeds' => [$userEmbed]
            ];

            $response = Http::timeout(10)->post($webhookUrl, $payload);

            if (!$response->successful()) {
                Log::error('Discord API returned an error for mission user statistics section', [
                    'status_code' => $response->status(),
                    'response_body' => $response->body(),
                    'date' => $targetDate->format('Y-m-d')
                ]);
            }
        } catch (\Exception $e) {
            Log::error('Failed to send mission user statistics section', [
                'error' => $e->getMessage(),
                'date' => $targetDate->format('Y-m-d')
            ]);
        }
    }

    /**
     * 미션 통계 데이터 수집
     *
     * @param Carbon $startDate
     * @param Carbon $endDate
     * @return array
     */
    private function getMissionStatistics(Carbon $startDate, Carbon $endDate): array
    {
        try {
            Log::debug('미션 통계 데이터 수집 시작', [
                'start_date' => $startDate->format('Y-m-d H:i:s'),
                'end_date' => $endDate->format('Y-m-d H:i:s')
            ]);

            // 총 미션 수
            $totalMissions = Mission::whereBetween('created_at', [$startDate, $endDate])
                ->where('is_completed', 1)
                ->count();

            Log::debug('총 미션 수 조회 완료', ['count' => $totalMissions]);

            // 시간별 미션 완료 수
            $hourlyMissionsQuery = Mission::whereBetween('created_at', [$startDate, $endDate])
                ->where('is_completed', 1)
                ->select(DB::raw('HOUR(created_at) as hour'), DB::raw('COUNT(*) as count'))
                ->groupBy(DB::raw('HOUR(created_at)'))
                ->orderBy('hour')
                ->get();

            // 모든 시간대(0-23시)에 대한 데이터 초기화
            $hourlyMissions = array_fill(0, 24, 0);

            // 실제 데이터로 채우기
            foreach ($hourlyMissionsQuery as $item) {
                $hourlyMissions[(int)$item->hour] = (int)$item->count;
            }

            // 디버그 로그 추가 - 시간별 데이터 확인
            Log::debug('시간별 미션 완료 수 조회 완료', [
                'hours_count' => count($hourlyMissions),
                'hourly_data' => $hourlyMissions,
                'has_18_hour_data' => isset($hourlyMissions[18]) ? $hourlyMissions[18] : 0,
                'has_19_hour_data' => isset($hourlyMissions[19]) ? $hourlyMissions[19] : 0,
                'has_20_hour_data' => isset($hourlyMissions[20]) ? $hourlyMissions[20] : 0,
                'has_21_hour_data' => isset($hourlyMissions[21]) ? $hourlyMissions[21] : 0,
                'has_22_hour_data' => isset($hourlyMissions[22]) ? $hourlyMissions[22] : 0,
                'has_23_hour_data' => isset($hourlyMissions[23]) ? $hourlyMissions[23] : 0,
                'raw_query_result' => $hourlyMissionsQuery->toArray()
            ]);

            // 최대 미션 수행한 유저 최대 10명
            $topUsers = Mission::whereBetween('created_at', [$startDate, $endDate])
                ->where('is_completed', 1)
                ->select('user_id', DB::raw('COUNT(*) as mission_count'))
                ->groupBy('user_id')
                ->orderByDesc('mission_count')
                ->limit(10)
                ->get()
                ->map(function ($item) {
                    $user = User::find($item->user_id);
                    return [
                        'id' => $item->user_id,
                        'nickname' => $user ? $user->nickname : '알 수 없음',
                        'mission_count' => $item->mission_count
                    ];
                });

            Log::debug('최대 미션 수행 유저 조회 완료', ['users_count' => $topUsers->count()]);

            return [
                'total' => $totalMissions,
                'hourly' => $hourlyMissions,
                'top_users' => $topUsers
            ];
        } catch (\Exception $e) {
            Log::error('미션 통계 데이터 수집 중 오류 발생', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'line' => $e->getLine(),
                'file' => $e->getFile()
            ]);

            // 기본값 반환
            return [
                'total' => 0,
                'hourly' => array_fill(0, 24, 0),
                'top_users' => collect([])
            ];
        }
    }

    /**
     * 가맹점 미션 통계 데이터 수집
     *
     * @param Carbon $startDate
     * @param Carbon $endDate
     * @return array
     */
    private function getShopMissionStatistics(Carbon $startDate, Carbon $endDate): array
    {
        try {
            Log::debug('가맹점 미션 통계 데이터 수집 시작', [
                'start_date' => $startDate->format('Y-m-d H:i:s'),
                'end_date' => $endDate->format('Y-m-d H:i:s')
            ]);

            $result = Mission::whereBetween('created_at', [$startDate, $endDate])
                ->where('is_completed', 1)
                ->select('shop_id', DB::raw('COUNT(*) as mission_count'))
                ->groupBy('shop_id')
                ->orderByDesc('mission_count')
                ->get()
                ->map(function ($item) {
                    $shop = Shop::find($item->shop_id);
                    return [
                        'id' => $item->shop_id,
                        'name' => $shop ? $shop->name : '알 수 없음',
                        'mission_count' => $item->mission_count
                    ];
                })
                ->toArray();

            Log::debug('가맹점 미션 통계 데이터 수집 완료', ['shops_count' => count($result)]);

            return $result;
        } catch (\Exception $e) {
            Log::error('가맹점 미션 통계 데이터 수집 중 오류 발생', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'line' => $e->getLine(),
                'file' => $e->getFile()
            ]);

            return [];
        }
    }

    /**
     * 유저 통계 데이터 수집
     *
     * @param Carbon $startDate
     * @param Carbon $endDate
     * @return array
     */
    private function getUserStatistics(Carbon $startDate, Carbon $endDate): array
    {
        try {
            Log::debug('유저 통계 데이터 수집 시작', [
                'start_date' => $startDate->format('Y-m-d H:i:s'),
                'end_date' => $endDate->format('Y-m-d H:i:s')
            ]);

            // 상품권 구매한 유저 정보
            $purchasedUsers = UserVoucher::whereBetween('created_at', [$startDate, $endDate])
                ->with(['user', 'voucher', 'voucherValue'])
                ->get()
                ->map(function ($userVoucher) {
                    return [
                        'user' => [
                            'id' => $userVoucher->user->id ?? 0,
                            'name' => $userVoucher->user->name ?? '알 수 없음',
                            'nickname' => $userVoucher->user->nickname ?? '알 수 없음',
                        ],
                        'voucher' => [
                            'id' => $userVoucher->voucher->id ?? 0,
                            'name' => $userVoucher->voucher->name ?? '알 수 없음',
                        ],
                        'value' => $userVoucher->voucherValue->value ?? 0,
                        'created_at' => $userVoucher->created_at,
                    ];
                })
                ->toArray();

            Log::debug('상품권 구매 유저 정보 수집 완료', ['purchased_users_count' => count($purchasedUsers)]);

            // 오늘 가입한 유저 수
            $newUsersCount = User::whereBetween('created_at', [$startDate, $endDate])
                ->count();

            Log::debug('신규 가입자 수 조회 완료', ['new_users_count' => $newUsersCount]);

            return [
                'purchased_users' => $purchasedUsers,
                'new_users_count' => $newUsersCount
            ];
        } catch (\Exception $e) {
            Log::error('유저 통계 데이터 수집 중 오류 발생', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'line' => $e->getLine(),
                'file' => $e->getFile()
            ]);

            return [
                'purchased_users' => [],
                'new_users_count' => 0
            ];
        }
    }

    /**
     * 가맹점 미션 통계 임베드 생성
     *
     * @param array $missionStats
     * @return array
     */
    private function createShopMissionEmbed(array $missionStats): array
    {
        try {
            // 가맹점 미션 통계 임베드 생성
            $fields = [];
            $shopCount = count($missionStats);

            // 상위 10개 가맹점만 표시
            $topShops = array_slice($missionStats, 0, 10);

            if (empty($topShops)) {
                $fields[] = [
                    'name' => '미션 수행 가맹점 없음',
                    'value' => '해당 기간 동안 미션을 수행한 가맹점이 없습니다.',
                    'inline' => false
                ];
            } else {
                // 테이블 형식으로 표시
                $shopListText = "```\n순위 가맹점   미션수\n";
                $shopListText .= "--------------------\n";

                foreach ($topShops as $index => $shop) {
                    $rank = $index + 1;
                    $rankText = sprintf("%2d", $rank);

                    // 가맹점 이름 6자로 제한
                    $shopName = mb_substr($shop['name'], 0, 6);
                    $shopNamePadding = str_repeat(' ', 8 - mb_strlen($shopName));

                    // 미션 수 포맷팅
                    $missionCount = sprintf("%4d회", $shop['mission_count']);

                    $shopListText .= "{$rankText}. {$shopName}{$shopNamePadding}{$missionCount}\n";
                }

                $shopListText .= "```";

                $fields[] = [
                    'name' => '🏪 미션 수행 상위 가맹점',
                    'value' => $shopListText,
                    'inline' => false
                ];

                // 상위 3개 가맹점 요약 정보 추가
                if (count($topShops) >= 3) {
                    $top3Text = '';
                    $totalMissionCount = array_sum(array_column($topShops, 'mission_count'));

                    for ($i = 0; $i < min(3, count($topShops)); $i++) {
                        $medal = ['🥇', '🥈', '🥉'][$i];
                        $shop = $topShops[$i];
                        $shopName = mb_substr($shop['name'], 0, 6);
                        $percentage = round(($shop['mission_count'] / $totalMissionCount) * 100, 1);

                        $top3Text .= "{$medal} **{$shopName}**: {$shop['mission_count']}회 ({$percentage}%)\n";
                    }

                    $fields[] = [
                        'name' => '🏆 미션 수행 TOP 3',
                        'value' => $top3Text,
                        'inline' => false
                    ];
                }
            }

            return [
                'title' => '🏪 가맹점 미션 통계',
                'description' => "총 **{$shopCount}개** 가맹점에서 미션이 수행되었습니다.",
                'color' => 0x3498DB, // 파란색
                'fields' => $fields,
                'footer' => [
                    'text' => "미션 수행 가맹점 통계"
                ]
            ];
        } catch (\Exception $e) {
            Log::error('가맹점 미션 통계 임베드 생성 중 오류 발생', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            // 오류 발생 시 기본 임베드 반환
            return [
                'title' => '🏪 가맹점 미션 통계',
                'description' => '통계 생성 중 오류가 발생했습니다.',
                'color' => 15158332 // 빨간색
            ];
        }
    }

    /**
     * 유저 통계 임베드 생성
     *
     * @param array $userStats
     * @return array
     */
    private function createUserStatisticsEmbed(array $userStats): array
    {
        $purchasedUsersText = '';

        if (!empty($userStats['purchased_users'])) {
            $purchasedUsersText .= "**💳 상품권 구매 내역**\n";
            $purchasedUsersText .= "```\n구매자                  상품권           금액\n";
            $purchasedUsersText .= "--------------------------------------------\n";

            foreach ($userStats['purchased_users'] as $index => $data) {
                if ($index >= 10) {
                    $purchasedUsersText .= "... 외 " . (count($userStats['purchased_users']) - 10) . "건\n";
                    break;
                }

                $userName = mb_substr($data['user']['nickname'] ?: $data['user']['name'], 0, 18);
                $userPadding = str_repeat(' ', 20 - mb_strlen($userName));

                $voucherName = mb_substr($data['voucher']['name'] ?? '알 수 없음', 0, 10);
                $voucherPadding = str_repeat(' ', 12 - mb_strlen($voucherName));

                $formattedValue = number_format($data['value']) . '원';

                $purchasedUsersText .= sprintf("%s%s%s%s%s\n",
                    $userName,
                    $userPadding,
                    $voucherName,
                    $voucherPadding,
                    $formattedValue
                );
            }

            $purchasedUsersText .= "```";

            // 총 구매 금액 추가
            $totalAmount = array_sum(array_column($userStats['purchased_users'], 'value'));
            $purchasedUsersText .= sprintf("\n**총 구매 금액**: `%s원`", number_format($totalAmount));
        }

        // 신규 가입자 정보 추가
        $newUsersInfo = sprintf("**📊 신규 가입자**: `%d명`", $userStats['new_users_count']);

        // 설명에 신규 가입자 정보 추가
        $description = $newUsersInfo;

        // 구매자가 없는 경우 메시지 추가
        if (empty($userStats['purchased_users'])) {
            $purchasedUsersText = "해당 기간에 상품권 구매 내역이 없습니다.";
        }

        return [
            'title' => '👥 유저 통계',
            'description' => $description,
            'color' => 10181046, // 보라색
            'thumbnail' => [
                'url' => 'https://cdn-icons-png.flaticon.com/512/2138/2138508.png'
            ],
            'fields' => [
                [
                    'name' => '💰 상품권 구매 현황',
                    'value' => $purchasedUsersText,
                    'inline' => false
                ]
            ],
            'footer' => [
                'text' => '유저 통계 데이터'
            ]
        ];
    }

    /**
     * 요일에 해당하는 이모지를 반환합니다.
     *
     * @param int $dayOfWeek
     * @return string
     */
    private function getDayOfWeekEmoji(int $dayOfWeek): string
    {
        $emojis = [
            0 => '🌞', // 일요일
            1 => '🌙', // 월요일
            2 => '🔥', // 화요일
            3 => '💧', // 수요일
            4 => '🌳', // 목요일
            5 => '✨', // 금요일
            6 => '⭐', // 토요일
        ];

        return $emojis[$dayOfWeek] ?? '📅';
    }

    /**
     * 요일 이름을 반환합니다.
     *
     * @param int $dayOfWeek
     * @return string
     */
    private function getDayOfWeekName(int $dayOfWeek): string
    {
        $names = [
            0 => '일',
            1 => '월',
            2 => '화',
            3 => '수',
            4 => '목',
            5 => '금',
            6 => '토',
        ];

        return $names[$dayOfWeek] ?? '';
    }

    /**
     * 가맹점 미션 통계 섹션을 Discord 웹훅으로 전송
     *
     * @param string $webhookUrl
     * @param array $shopMissions
     * @param Carbon $targetDate
     * @return void
     */
    private function sendShopMissionStatisticsSection(string $webhookUrl, array $shopMissions, Carbon $targetDate): void
    {
        try {
            $content = "## 🏪 가맹점 미션 통계 ({$targetDate->format('Y-m-d')})";
            $shopEmbed = $this->createShopMissionEmbed($shopMissions);
            $shopEmbed['timestamp'] = now()->toIso8601String();

            $payload = [
                'content' => $content,
                'embeds' => [$shopEmbed]
            ];

            $response = Http::timeout(10)->post($webhookUrl, $payload);

            if (!$response->successful()) {
                Log::error('Discord API returned an error for shop mission statistics section', [
                    'status_code' => $response->status(),
                    'response_body' => $response->body(),
                    'date' => $targetDate->format('Y-m-d')
                ]);
            }
        } catch (\Exception $e) {
            Log::error('Failed to send shop mission statistics section', [
                'error' => $e->getMessage(),
                'date' => $targetDate->format('Y-m-d')
            ]);
        }
    }

    /**
     * 유저 통계 섹션을 Discord 웹훅으로 전송
     *
     * @param string $webhookUrl
     * @param array $userStats
     * @param Carbon $targetDate
     * @return void
     */
    private function sendUserStatisticsSection(string $webhookUrl, array $userStats, Carbon $targetDate): void
    {
        try {
            $content = "## 👥 유저 통계 ({$targetDate->format('Y-m-d')})";
            $userEmbed = $this->createUserStatisticsEmbed($userStats);
            $userEmbed['timestamp'] = now()->toIso8601String();

            $payload = [
                'content' => $content,
                'embeds' => [$userEmbed]
            ];

            $response = Http::timeout(10)->post($webhookUrl, $payload);

            if (!$response->successful()) {
                Log::error('Discord API returned an error for user statistics section', [
                    'status_code' => $response->status(),
                    'response_body' => $response->body(),
                    'date' => $targetDate->format('Y-m-d')
                ]);
            }
        } catch (\Exception $e) {
            Log::error('Failed to send user statistics section', [
                'error' => $e->getMessage(),
                'date' => $targetDate->format('Y-m-d')
            ]);
        }
    }
}
