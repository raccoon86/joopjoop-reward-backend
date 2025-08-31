<?php

namespace App\Repositories\Mission;

use App\Models\DailyMissionRecord;
use App\Models\Mission;
use App\Models\MissionType;
use App\Models\Shop;
use App\Models\ShopContract;
use App\Models\User;
use App\Models\UserMissionLog;
use App\Repositories\Shop\ShopContractRepository;
use App\Repositories\Shop\ShopKeywordRepository;
use App\Repositories\Shop\ShopRepository;
use App\Repositories\Survey\SurveyRepository;
use Illuminate\Http\Request;
use function App\Repositories\info;
use function App\Repositories\now;

class MissionRepository
{
    public function __construct(
        private ShopKeywordRepository $shopKeywordRepository,
        private ShopContractRepository $shopContractRepository,
        private SurveyRepository $surveyRepository,
        private ShopRepository $shopRepository
    ) {}

    public function getLatestMission(int $userId): ?Mission
    {
        return Mission::where('user_id', $userId)
            ->where('is_completed', false)
            ->where( 'is_report', false)
            ->orderBy('created_at', 'desc')
            ->first();
    }

    public function updateMission(int $missionId, array $data)
    {
        return Mission::where('id', $missionId)->update($data);
    }

    public function getTotalTodayAcquiredReward(int $userId)
    {
        $missions = Mission::where('user_id', $userId)
            ->whereDate('completed_at', now()->format('Y-m-d'))
            ->get();

        $totalReward = $missions->sum('reward');

        $surveyReward = $this->surveyRepository->getUserSurveyReward($userId);
        return $totalReward + $surveyReward;
    }

    /**
     * @param int $userId
     * @param string $date
     * @return mixed
     */
    public function getTotalTodayCompletedMission(int $userId, string $date)
    {
        return Mission::where('user_id', $userId)
            ->whereDate('completed_at', $date)
            ->count();
    }
    /**
     * 미션을 수행할 가맹점을 선택합니다.
     *
     * @param int $userId 사용자 ID
     * @param string $userIp 사용자 IP
     * @return Shop|null 선택된 가맹점 또는 null
     */
    public function getMissionShop(int $userId, string $userIp): ?Shop
    {
        // 미션 수행 기록이 있는 가맹점과 없는 가맹점을 함께 조회하여 정렬
        $shop = $this->getCompletedMissionToday($userId, $userIp);

        return $shop;
    }

    public function getCompletedMissionToday(int $userId, string $userIp): ?Shop
    {
        $completedMissionShopIds = $this->getCompletedMissionShopIds($userId);
        $completedMissionShopIdsByIp = $this->getCompletedMissionShopIdsByIp($userIp);
        $recentCompletedMissionShopIds = $this->getRecentCompletedMissionShopIds($userId);
        $recentReportMissionShopIds = $this->getRecentReportMissionShopIds($userId);

        return $this->shopRepository->getShopWhereNotInCompletedShopIds(
            $completedMissionShopIds,
            $completedMissionShopIdsByIp,
            $recentCompletedMissionShopIds,
            $recentReportMissionShopIds
        );
    }

    public function getRecentReportMissionShopIds(int $userId): array
    {
        return Mission::where('user_id', $userId)
            ->where('is_report', true)
            ->whereDate('created_at', now()->format('Y-m-d'))
            ->get()
            ->pluck('shop_id')
            ->toArray();
    }

    /**
     * 사용자가 최근에 완료한 미션 가맹점 중 3개를 가져옵니다.
     *
     * @param int $userId 사용자 ID
     * @return array 최근 완료한 미션 가맹점 ID 배열
     */
    public function getRecentCompletedMissionShopIds(int $userId): array
    {
        return Mission::where('user_id', $userId)
            ->where('is_completed', true)
            ->whereNotNull('completed_at')
            ->whereNotNull('shop_id')
            ->where('shop_id', '!=', 0)
            ->orderBy('completed_at', 'desc')
            ->take(3)
            ->get()
            ->pluck('shop_id')
            ->toArray();
    }

    public function getMissionById($missionId)
    {
        return Mission::find($missionId);
    }

    public function getCompletedMissionShopIds(int $userId): array
    {
        $completedMissionShopIds = Mission::where('user_id', $userId)
            ->whereDate('completed_at', now()->format('Y-m-d'))
            ->get()
            ->pluck('shop_id')
            ->toArray();

        return $completedMissionShopIds;
    }

    public function getCompletedMissionShopIdsByIp(string $userIp): array
    {
        $completedMissionShopIds = Mission::where('user_ip', $userIp)
            ->whereDate('completed_at', now()->format('Y-m-d'))
            ->get()
            ->pluck('shop_id')
            ->toArray();

        return $completedMissionShopIds;
    }

    public function getCompletedTodayMissionCount(int $userId): int
    {
        return Mission::where('user_id', $userId)
            ->where('mission_type_id', '<>', 5)
            ->whereDate('completed_at', now()->format('Y-m-d'))
            ->count();
    }

    public function createMission(string $shopId, User $user, string $userIp): Mission
    {
        $startCreateTime = microtime(true);
        $createStepLogs = [];

        // 미션 타입 결정 (방문 미션인지 장소 미션인지)
        $timeBeforeMissionType = microtime(true);
        $missionType = MissionType::where('name', $this->getMissionTypeName(user: $user, shopId: $shopId))->first();
        $createStepLogs['get_mission_type'] = round((microtime(true) - $timeBeforeMissionType) * 1000, 2);

        // 기본값 설정
        $correctAnswer = '';
        $selectedKeyword = '';
        $keywordId = null;

        // 미션 데이터 설정
        $timeBeforeMissionData = microtime(true);
        if($missionType->id === 5) {
            $shopId = 0;
        } else {
            // shopId가 0이 아닌 경우에만 가맹점 관련 처리 수행
            if ($shopId != 0) {
                // 오늘 날짜의 해당 가맹점 미션 기록 가져오기
                $dailyRecord = DailyMissionRecord::firstOrCreate(
                    [
                        'shop_id' => $shopId,
                        'date' => now()->format('Y-m-d')
                    ],
                    [
                        'visit_mission_count' => 0,
                        'place_mission_count' => 0
                    ]
                );

                // 미션 키워드 목록
                $visitMissionKeywords = $this->shopKeywordRepository->getVisitKeywordsByShopIdWithActive($shopId, $missionType->name);

                // 키워드 개수
                $keywordCount = count($visitMissionKeywords);

                \Log::info('방문 미션 키워드 선택', [
                    'shop_id' => $shopId,
                    'keyword_count' => $keywordCount,
                    'visit_mission_keywords' => $visitMissionKeywords,
                ]);

                // 현재까지 생성된 방문 미션 수
                $currentVisitMissionCount = $dailyRecord->visit_mission_count;

                // 키워드 순차적 선택 (나머지 연산을 통해 순환)
                $keywordIndex = $currentVisitMissionCount % $keywordCount;
                $selectedKeyword = $visitMissionKeywords[$keywordIndex];

                $correctAnswer = $this->getCorrectAnswer($missionType->name, $shopId);
                $keywordId = $this->shopKeywordRepository->getVisitKeywordIdByKeyword($selectedKeyword);
            }
        }
        $createStepLogs['prepare_mission_data'] = round((microtime(true) - $timeBeforeMissionData) * 1000, 2);

        // 미션 저장
        $timeBeforeSave = microtime(true);
        $mission = new Mission();
        $mission->mission_type_id = $missionType->id;
        $mission->shop_id = $shopId;
        $mission->user_id = $user->id;
        $mission->correct_answer = $correctAnswer ?? ''; // null일 경우 빈 문자열로 설정
        $mission->answer_required = $missionType->id > 3 ? false : true; // 일반 미션은 정답 필요
        $mission->keyword = $selectedKeyword ?? '';
        $mission->keyword_id = $keywordId;
        $mission->is_completed = false; // 기본값 설정
        $mission->user_ip = $userIp; // 사용자 IP 저장
        $mission->save();

        $createStepLogs['save_mission'] = round((microtime(true) - $timeBeforeSave) * 1000, 2);

        $totalCreateTime = round((microtime(true) - $startCreateTime) * 1000, 2);
        \Log::info('createMission 성능 로그', [
            'total_time_ms' => $totalCreateTime,
            'steps' => $createStepLogs,
            'mission_id' => $mission->id,
            'mission_type' => $missionType->name
        ]);

        return $mission;
    }

    private function getRecentCompletedMission(int $userId, string $shopId): ?Mission
    {
        return Mission::where('user_id', $userId)
            ->where('shop_id', $shopId)
            ->where('is_completed', true)
            ->whereDate('completed_at', now()->format('Y-m-d'))
            ->first();
    }

    private function getMissionTypeName(User $user, string $shopId): ?string
    {
        $startTypeTime = microtime(true);
        $typeStepLogs = [];

        // 1. 최근에 수행한 가맹점 확인
        $timeBeforeAvailableShops = microtime(true);
        $recentMission = $this->getRecentCompletedMission($user->id, $shopId);

        $typeStepLogs['get_available_shops'] = round((microtime(true) - $timeBeforeAvailableShops) * 1000, 2);

        $shopKeywordMissionTypes = ['attractions', 'phone'];

        if($recentMission) {
            // 가맹점에서 수행 가능한 미션 타입 목록 가져오기
            $shopKeywordMissionTypes = $this->shopKeywordRepository->getAllowedMissionTypesByShopId(
                $shopId,
                $recentMission->missionType->name
            );
        }

        // 2. 최근 수행한 미션이 없는 경우
        if (!$recentMission) {
            // 수행 가능한 미션 타입 중 첫 번째 타입 반환
            $missionTypeName = $shopKeywordMissionTypes[array_rand($shopKeywordMissionTypes)];
            return $missionTypeName;
        }

        // 3. 최근 수행한 미션이 있는 경우
        $timeBeforePreviousMissions = microtime(true);

        // 오늘 수행한 모든 미션 타입 가져오기
        $previousMissions = Mission::where('user_id', $user->id)
            ->where('shop_id', $shopId)
            ->whereDate('completed_at', now()->format('Y-m-d'))
            ->pluck('mission_type_id')
            ->toArray();

        $typeStepLogs['get_previous_missions'] = round((microtime(true) - $timeBeforePreviousMissions) * 1000, 2);

        // 미션 타입 ID와 이름 매핑
        $missionTypeMapping = [
            'phone' => 1,
            'address' => 2,
            'attractions' => 3,
        ];

        // 수행 가능한 미션 타입 중 아직 사용하지 않은 타입 찾기
        $timeBeforeFindType = microtime(true);
        foreach ($shopKeywordMissionTypes as $missionType) {
            if (!in_array($missionTypeMapping[$missionType] ?? 0, $previousMissions)) {

                $typeStepLogs['find_mission_type'] = round((microtime(true) - $timeBeforeFindType) * 1000, 2);
                $totalTypeTime = round((microtime(true) - $startTypeTime) * 1000, 2);

                \Log::info('getMissionTypeName 성능 로그 (새 미션 타입)', [
                    'total_time_ms' => $totalTypeTime,
                    'steps' => $typeStepLogs,
                    'selected_type' => $missionType
                ]);

                return $missionType;
            }
        }

        // 모든 미션 타입을 이미 사용한 경우, 첫 번째 미션 타입으로 돌아감
        $missionTypeName = !empty($shopKeywordMissionTypes) ? $shopKeywordMissionTypes[0] : 'phone';

        $totalTypeTime = round((microtime(true) - $startTypeTime) * 1000, 2);
        \Log::info('getMissionTypeName 성능 로그 (기본 미션 타입)', [
            'total_time_ms' => $totalTypeTime,
            'steps' => $typeStepLogs,
            'selected_type' => $missionTypeName
        ]);

        return $missionTypeName;
    }

    private function getCorrectAnswer(string $missionTypeName, string $shopId): ?string
    {
        $shop = Shop::find($shopId);
        if (!$shop) {
            \Log::warning('가맹점 정보를 찾을 수 없습니다.', ['shop_id' => $shopId]);
            return null;
        }

        switch ($missionTypeName) {
            case 'phone':
                $phone_number = explode('-', $shop->phone_number);
                return end($phone_number);
            case 'attractions':
                // 한글 문자열 처리 시 mb_substr 사용하여 인코딩 문제 방지
                $attraction = mb_substr($shop->attraction, 0, 2, 'UTF-8');
                info('attraction', ['attraction' => $attraction]);
                return $attraction ?: '';
            case 'address':
                return $shop->address;
            case 'place':
                // 장소 미션은 정답이 필요 없음
                return '';
            case 'airplane':
                // 비행기 미션은 정답이 필요 없음
                return '';
            default:
                \Log::warning('알 수 없는 미션 타입입니다.', ['mission_type' => $missionTypeName]);
                return null;
        }
    }

    public function updateMissionCounts(Mission $mission): void
    {
        $missionType = $mission->missionType->name;

        // shopId가 0인 경우(비행기 미션 등) 처리하지 않음
        if ($mission->shop_id == 0) {
            \Log::info('shopId가 0인 미션은 카운트를 업데이트하지 않습니다.', [
                'mission_id' => $mission->id,
                'mission_type' => $missionType
            ]);
            return;
        }

        // DailyMissionRecord가 없으면 생성
        $dailyMissionShop = DailyMissionRecord::firstOrCreate(
            [
                'shop_id' => $mission->shop_id,
                'date' => now()->format('Y-m-d'),
            ],
            [
                'visit_mission_count' => 0,
                'place_mission_count' => 0
            ]
        );

        $shopContract = ShopContract::where('shop_id', $mission->shop_id)
            ->where('status', 'active')
            ->first();

        if (!$shopContract) {
            \Log::warning('가맹점 계약 정보를 찾을 수 없습니다.', ['shop_id' => $mission->shop_id]);
            return;
        }

        // 미션 타입에 따라 카운트 증가
        if ($missionType === 'place') {
            $dailyMissionShop->increment('place_mission_count');

            if ($dailyMissionShop->place_start_date == null) {
                $dailyMissionShop->place_start_date = now()->format('Y-m-d H:i:s');
            }
        } else {
            // 방문 미션 카운트 증가 (phone, attractions, address 모두 방문 미션으로 간주)
            $dailyMissionShop->increment('visit_mission_count');

            if ($dailyMissionShop->visit_start_date == null) {
                $dailyMissionShop->visit_start_date = now()->format('Y-m-d H:i:s');
            }
        }

        // 방문 미션 완료 여부 확인
        if ($shopContract->visit_mission == $dailyMissionShop->visit_mission_count) {
            $dailyMissionShop->visit_end_date = now()->format('Y-m-d H:i:s');
            $shop = Shop::find($mission->shop_id);
            $shop->mission_active_status = 'completed';
            $shop->save();
        }

        $dailyMissionShop->save();

        $shopContract->save();
    }

    public function updateMissionCompletion(Mission $mission, Request $request): void
    {
        $mission->is_completed = true;
        $mission->completed_at = now();
        $mission->user_agent = $request->userAgent();
        $mission->user_ip = $request->ip();
        $mission->save();
    }

    public function getTodayGeneralMissionCount(User $user, Request $request): int
    {
        $userIp = $request->ip();

        $totalShopCount = ShopContract::where('status', ShopContract::STATUS_ACTIVE)->count();

        $completedGeneralMissionCount = Mission::where('user_id', $user->id)
            ->where('user_ip', $userIp)
            ->where('mission_type_id', '<>', 5)
            ->whereDate('completed_at', now()->format('Y-m-d'))
            ->distinct('shop_id')
            ->count('shop_id');

        $remainingGeneralMissionCount = $totalShopCount - $completedGeneralMissionCount;

        return $remainingGeneralMissionCount;
    }

    public function logUserMission(User $user, Mission $mission, string $status, $request): void
    {
        UserMissionLog::create([
            'user_id' => $user->id,
            'shop_id' => $mission->shop_id ?? 0,
            'mission_id' => $mission->id,
            'user_answer' => $request->user_answer ?? "",
            'status' => $status,
            'user_ip' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'keyword_id' => $mission->keyword_id,
            'keyword' => $mission->keyword,
        ]);
    }

    /**
     * 미션 수행 통계 정보를 가져옵니다.
     *
     * @param string|null $date 날짜 (기본값: 오늘)
     * @param int|null $shopId 가맹점 ID (기본값: 전체)
     * @return array
     */
    public function getMissionStatistics(?string $date = null, ?int $shopId = null): array
    {
        $date = $date ?? now()->format('Y-m-d');

        // 기본 쿼리 빌더
        $query = Mission::whereDate('created_at', $date);

        // 가맹점 ID가 지정된 경우 필터링
        if ($shopId) {
            $query->where('shop_id', $shopId);
        }

        // 총 미션 수
        $totalMissions = $query->count();

        // 완료된 미션 수
        $completedMissions = (clone $query)->where('is_completed', true)->count();

        // 미션 타입별 통계
        $missionTypeStats = (clone $query)
            ->selectRaw('mission_type_id, COUNT(*) as count, SUM(CASE WHEN is_completed = 1 THEN 1 ELSE 0 END) as completed_count')
            ->groupBy('mission_type_id')
            ->get()
            ->map(function ($item) {
                $missionType = MissionType::find($item->mission_type_id);
                return [
                    'mission_type_id' => $item->mission_type_id,
                    'mission_type_name' => $missionType ? $missionType->name : '알 수 없음',
                    'total_count' => $item->count,
                    'completed_count' => $item->completed_count,
                    'completion_rate' => $item->count > 0 ? round(($item->completed_count / $item->count) * 100, 2) : 0
                ];
            });

        // 키워드별 통계
        $keywordStats = (clone $query)
            ->whereNotNull('keyword')
            ->selectRaw('keyword, COUNT(*) as count, SUM(CASE WHEN is_completed = 1 THEN 1 ELSE 0 END) as completed_count')
            ->groupBy('keyword')
            ->get()
            ->map(function ($item) {
                return [
                    'keyword' => $item->keyword,
                    'total_count' => $item->count,
                    'completed_count' => $item->completed_count,
                    'completion_rate' => $item->count > 0 ? round(($item->completed_count / $item->count) * 100, 2) : 0
                ];
            });

        // 사용자별 통계
        $userStats = (clone $query)
            ->where('is_completed', true)
            ->selectRaw('user_id, COUNT(*) as completed_count')
            ->groupBy('user_id')
            ->get()
            ->map(function ($item) {
                $user = User::find($item->user_id);
                return [
                    'user_id' => $item->user_id,
                    'user_name' => $user ? $user->name : '알 수 없음',
                    'completed_count' => $item->completed_count
                ];
            })
            ->sortByDesc('completed_count')
            ->values();

        // IP별 통계
        $ipStats = (clone $query)
            ->where('is_completed', true)
            ->whereNotNull('user_ip')
            ->selectRaw('user_ip, COUNT(*) as completed_count')
            ->groupBy('user_ip')
            ->get()
            ->map(function ($item) {
                return [
                    'user_ip' => $item->user_ip,
                    'completed_count' => $item->completed_count
                ];
            })
            ->sortByDesc('completed_count')
            ->values();

        // 가맹점별 통계
        $shopStats = (clone $query)
            ->whereNotNull('shop_id')
            ->selectRaw('shop_id, COUNT(*) as count, SUM(CASE WHEN is_completed = 1 THEN 1 ELSE 0 END) as completed_count')
            ->groupBy('shop_id')
            ->get()
            ->map(function ($item) {
                $shop = Shop::find($item->shop_id);
                $shopContract = ShopContract::where('shop_id', $item->shop_id)->first();

                return [
                    'shop_id' => $item->shop_id,
                    'shop_name' => $shop ? $shop->name : '알 수 없음',
                    'total_count' => $item->count,
                    'completed_count' => $item->completed_count,
                    'completion_rate' => $item->count > 0 ? round(($item->completed_count / $item->count) * 100, 2) : 0,
                    'visit_mission_count' => $shopContract ? $shopContract->visit_mission_count : 0,
                    'place_mission_count' => $shopContract ? $shopContract->place_mission_count : 0
                ];
            })
            ->sortByDesc('completed_count')
            ->values();

        // 시간대별 통계
        $hourlyStats = (clone $query)
            ->where('is_completed', true)
            ->selectRaw('HOUR(completed_at) as hour, COUNT(*) as completed_count')
            ->groupBy('hour')
            ->get()
            ->map(function ($item) {
                return [
                    'hour' => $item->hour,
                    'time_range' => sprintf('%02d:00 - %02d:59', $item->hour, $item->hour),
                    'completed_count' => $item->completed_count
                ];
            })
            ->sortBy('hour')
            ->values();

        // 최근 완료된 미션 목록 (최대 10개)
        $recentCompletedMissions = (clone $query)
            ->where('is_completed', true)
            ->with(['user', 'missionType'])
            ->orderBy('completed_at', 'desc')
            ->limit(10)
            ->get()
            ->map(function ($mission) {
                $shop = Shop::find($mission->shop_id);
                return [
                    'mission_id' => $mission->id,
                    'user_id' => $mission->user_id,
                    'user_name' => $mission->user ? $mission->user->name : '알 수 없음',
                    'user_ip' => $mission->user_ip,
                    'shop_id' => $mission->shop_id,
                    'shop_name' => $shop ? $shop->name : '알 수 없음',
                    'mission_type' => $mission->missionType ? $mission->missionType->name : '알 수 없음',
                    'keyword' => $mission->keyword,
                    'completed_at' => $mission->completed_at ? $mission->completed_at->format('Y-m-d H:i:s') : null
                ];
            });

        // 일별 미션 수행 추이 (최근 7일)
        $dailyStats = [];
        for ($i = 6; $i >= 0; $i--) {
            $targetDate = now()->subDays($i)->format('Y-m-d');
            $dailyTotal = Mission::whereDate('created_at', $targetDate)->count();
            $dailyCompleted = Mission::whereDate('completed_at', $targetDate)->count();

            $dailyStats[] = [
                'date' => $targetDate,
                'total_count' => $dailyTotal,
                'completed_count' => $dailyCompleted,
                'completion_rate' => $dailyTotal > 0 ? round(($dailyCompleted / $dailyTotal) * 100, 2) : 0
            ];
        }

        return [
            'date' => $date,
            'shop_id' => $shopId,
            'summary' => [
                'total_missions' => $totalMissions,
                'completed_missions' => $completedMissions,
                'completion_rate' => $totalMissions > 0 ? round(($completedMissions / $totalMissions) * 100, 2) : 0
            ],
            'mission_type_stats' => $missionTypeStats,
            'keyword_stats' => $keywordStats,
            'user_stats' => $userStats,
            'ip_stats' => $ipStats,
            'shop_stats' => $shopStats,
            'hourly_stats' => $hourlyStats,
            'daily_stats' => $dailyStats,
            'recent_completed_missions' => $recentCompletedMissions
        ];
    }

    /**
     * 특정 가맹점의 미션 수행 현황을 가져옵니다.
     *
     * @param int $shopId 가맹점 ID
     * @param string|null $date 날짜 (기본값: 오늘)
     * @return array
     */
    public function getShopMissionStatus(int $shopId, ?string $date = null): array
    {
        $date = $date ?? now()->format('Y-m-d');

        // 가맹점 정보
        $shop = Shop::find($shopId);
        if (!$shop) {
            return [
                'success' => false,
                'message' => '가맹점 정보를 찾을 수 없습니다.'
            ];
        }

        // 가맹점 계약 정보
        $shopContract = ShopContract::where('shop_id', $shopId)->first();
        if (!$shopContract) {
            return [
                'success' => false,
                'message' => '가맹점 계약 정보를 찾을 수 없습니다.'
            ];
        }

        // 일일 미션 기록
        $dailyRecord = DailyMissionRecord::where('shop_id', $shopId)
            ->where('date', $date)
            ->first();

        // 방문 미션 통계
        $visitMissions = Mission::where('shop_id', $shopId)
            ->whereDate('created_at', $date)
            ->whereIn('mission_type_id', [1, 2, 3]) // 방문 미션 타입 ID
            ->get();

        $visitMissionCount = $visitMissions->count();
        $completedVisitMissionCount = $visitMissions->where('is_completed', true)->count();

        // 장소 미션 통계
        $placeMissions = Mission::where('shop_id', $shopId)
            ->whereDate('created_at', $date)
            ->where('mission_type_id', 4) // 장소 미션 타입 ID
            ->get();

        $placeMissionCount = $placeMissions->count();
        $completedPlaceMissionCount = $placeMissions->where('is_completed', true)->count();

        // 키워드별 통계
        $keywordStats = Mission::where('shop_id', $shopId)
            ->whereDate('created_at', $date)
            ->whereNotNull('keyword')
            ->selectRaw('keyword, COUNT(*) as count, SUM(CASE WHEN is_completed = 1 THEN 1 ELSE 0 END) as completed_count')
            ->groupBy('keyword')
            ->get()
            ->map(function ($item) {
                return [
                    'keyword' => $item->keyword,
                    'total_count' => $item->count,
                    'completed_count' => $item->completed_count,
                    'completion_rate' => $item->count > 0 ? round(($item->completed_count / $item->count) * 100, 2) : 0
                ];
            });

        // 시간대별 통계
        $hourlyStats = Mission::where('shop_id', $shopId)
            ->whereDate('created_at', $date)
            ->where('is_completed', true)
            ->selectRaw('HOUR(completed_at) as hour, COUNT(*) as completed_count')
            ->groupBy('hour')
            ->get()
            ->map(function ($item) {
                return [
                    'hour' => $item->hour,
                    'time_range' => sprintf('%02d:00 - %02d:59', $item->hour, $item->hour),
                    'completed_count' => $item->completed_count
                ];
            })
            ->sortBy('hour')
            ->values();

        // 최근 완료된 미션 목록 (최대 10개)
        $recentCompletedMissions = Mission::where('shop_id', $shopId)
            ->whereDate('created_at', $date)
            ->where('is_completed', true)
            ->with(['user', 'missionType'])
            ->orderBy('completed_at', 'desc')
            ->limit(10)
            ->get()
            ->map(function ($mission) {
                return [
                    'mission_id' => $mission->id,
                    'user_id' => $mission->user_id,
                    'user_name' => $mission->user ? $mission->user->name : '알 수 없음',
                    'user_ip' => $mission->user_ip,
                    'mission_type' => $mission->missionType ? $mission->missionType->name : '알 수 없음',
                    'keyword' => $mission->keyword,
                    'completed_at' => $mission->completed_at ? $mission->completed_at->format('Y-m-d H:i:s') : null
                ];
            });

        return [
            'success' => true,
            'date' => $date,
            'shop' => [
                'id' => $shop->id,
                'name' => $shop->name,
                'address' => $shop->address,
                'phone_number' => $shop->phone_number
            ],
            'contract' => [
                'status' => $shopContract->status,
                'visit_mission_count' => $shopContract->visit_mission_count,
                'place_mission_count' => $shopContract->place_mission_count,
                'visit_mission_reward' => $shopContract->visit_mission_reward,
                'place_mission_reward' => $shopContract->place_mission_reward,
                'visit_start_date' => $shopContract->visit_start_date,
                'visit_end_date' => $shopContract->visit_end_date,
                'place_start_date' => $shopContract->place_start_date,
                'place_end_date' => $shopContract->place_end_date
            ],
            'daily_record' => $dailyRecord ? [
                'visit_mission_count' => $dailyRecord->visit_mission_count,
                'place_mission_count' => $dailyRecord->place_mission_count
            ] : [
                'visit_mission_count' => 0,
                'place_mission_count' => 0
            ],
            'mission_stats' => [
                'visit' => [
                    'total' => $visitMissionCount,
                    'completed' => $completedVisitMissionCount,
                    'completion_rate' => $visitMissionCount > 0 ? round(($completedVisitMissionCount / $visitMissionCount) * 100, 2) : 0,
                    'remaining' => max(0, $shopContract->visit_mission_count - ($dailyRecord ? $dailyRecord->visit_mission_count : 0))
                ],
                'place' => [
                    'total' => $placeMissionCount,
                    'completed' => $completedPlaceMissionCount,
                    'completion_rate' => $placeMissionCount > 0 ? round(($completedPlaceMissionCount / $placeMissionCount) * 100, 2) : 0,
                    'remaining' => max(0, $shopContract->place_mission_count - ($dailyRecord ? $dailyRecord->place_mission_count : 0))
                ]
            ],
            'keyword_stats' => $keywordStats,
            'hourly_stats' => $hourlyStats,
            'recent_completed_missions' => $recentCompletedMissions
        ];
    }

    public function getCompletedMissionsToday(int $userId): array
    {
        $completedMissions = Mission::where('user_id', $userId)
            ->whereDate('completed_at', now()->format('Y-m-d'))
            ->pluck('user_ip') // 완료된 미션의 IP 주소를 가져옵니다.
            ->toArray();
        return $completedMissions;
    }

    public function getMissionReward(Mission $mission): int
    {
        $shopContract = ShopContract::where('shop_id', $mission->shop_id)->first();
        if ($mission->mission_type_id === 1 || $mission->mission_type_id === 2 || $mission->mission_type_id === 3) {
            return $shopContract->visit_mission_reward;
        } else {
            return $shopContract->place_mission_reward;
        }
    }

    public function updateMissionReport(Request $request): void
    {
        $mission = Mission::find($request->mission_id);
        $mission->is_report = true;
        $mission->report_at = now();
        $mission->save();
    }
}
