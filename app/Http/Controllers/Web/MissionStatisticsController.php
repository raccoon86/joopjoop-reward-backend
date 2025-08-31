<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Mission;
use App\Models\Shop;
use App\Models\User;
use App\Models\UserMissionLog;
use App\Repositories\Mission\MissionRepository;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use function App\Http\Controllers\abort;
use function App\Http\Controllers\info;
use function App\Http\Controllers\now;
use function App\Http\Controllers\request;
use function App\Http\Controllers\response;
use function App\Http\Controllers\view;

class MissionStatisticsController extends Controller
{
    protected $missionRepository;
    // 캐시 만료 시간 (분)
    protected const CACHE_TTL = 60;

    public function __construct(MissionRepository $missionRepository)
    {
        $this->missionRepository = $missionRepository;
        // 인증이 필요한 메소드에 미들웨어 적용
        $this->middleware('auth');

        // 전역 설정으로 시간 제한 늘리기
        set_time_limit(300); // 5분으로 설정
    }

    /**
     * 미션 통계 대시보드를 표시합니다.
     *
     * @param Request $request
     * @return \Illuminate\View\View
     */
    public function index(Request $request)
    {
        // 메모리 제한 늘리기 (1GB)
        ini_set('memory_limit', '1G');
        // 실행 시간 제한 늘리기 (5분)
        ini_set('max_execution_time', 300);
        set_time_limit(300);

        try {
            // 기본 통계 데이터 준비
            $cacheDate = Carbon::today()->format('Y-m-d');

            // 전체 미션 통계
            $totalMissions = Mission::count();
            $todayCompletedMissions = Mission::where('is_completed', true)
                ->whereDate('completed_at', Carbon::today())
                ->count();

            // 오늘 키워드 신고 횟수
            $todayKeywordReports = UserMissionLog::where('status', 'report')
                ->whereDate('created_at', Carbon::today())
                ->count();

            // 사용자 통계
            $totalUsers = User::count();
            $todayRegisteredUsers = User::whereDate('created_at', Carbon::today())->count();

            // 오늘의 퀴즈 통계
            $todayQuizParticipations = \App\Models\UserQuiz::whereDate('created_at', Carbon::today())->count();

            // 미션 참여 횟수별 사용자 분포 - 쿼리 최적화
            $userMissionCounts = Mission::select('user_id', DB::raw('COUNT(id) as mission_count'))
                ->where('is_completed', true)
                ->whereDate('completed_at', Carbon::today())
                ->groupBy('user_id')
                ->get();

            // 더 효율적인 메모리 사용을 위해 청크 처리
            $missionCountRanges = [
                '1회' => 0,
                '2회 ~ 11회' => 0,
                '12회 ~ 22회' => 0,
                '23회 ~ 33회' => 0,
                '34회 ~ 44회' => 0,
                '45회 ~ 55회' => 0,
                '56회 ~ 65회' => 0,
                '66회 이상' => 0
            ];

            // 메모리 효율적인 방식으로 사용자 ID 목록 추출
            $participatedUserIds = [];
            foreach ($userMissionCounts as $userCount) {
                $participatedUserIds[] = $userCount->user_id;

                $count = $userCount->mission_count;

                if ($count == 1) {
                    $missionCountRanges['1회']++;
                } elseif ($count >= 2 && $count <= 11) {
                    $missionCountRanges['2회 ~ 11회']++;
                } elseif ($count >= 12 && $count <= 22) {
                    $missionCountRanges['12회 ~ 22회']++;
                } elseif ($count >= 23 && $count <= 33) {
                    $missionCountRanges['23회 ~ 33회']++;
                } elseif ($count >= 34 && $count <= 44) {
                    $missionCountRanges['34회 ~ 44회']++;
                } elseif ($count >= 45 && $count <= 55) {
                    $missionCountRanges['45회 ~ 55회']++;
                } elseif ($count >= 56 && $count <= 65) {
                    $missionCountRanges['56회 ~ 65회']++;
                } elseif ($count >= 66) {
                    $missionCountRanges['66회 이상']++;
                }
            }

            // 메모리 최적화를 위해 참여 사용자 수를 미리 저장
            $activeUsers = count($participatedUserIds);

            // 청크 처리로 메모리 최적화 - 0회 참여자 수 계산
            if (!empty($participatedUserIds)) {
                $missionCountRanges['0회'] = User::whereNotIn('id', $participatedUserIds)->count();
            } else {
                $missionCountRanges['0회'] = User::count();
            }

            // 일별 미션 완료 추이 (최근 7일) - 쿼리 최적화
            $dailyStats = Mission::where('is_completed', true)
                ->whereDate('completed_at', '>=', Carbon::now()->subDays(6))
                ->select(DB::raw('DATE(completed_at) as date'), DB::raw('COUNT(*) as count'))
                ->groupBy('date')
                ->orderBy('date')
                ->get();

            $dailyLabels = [];
            $dailyCounts = [];

            // 최근 7일 날짜 배열 생성
            for ($i = 6; $i >= 0; $i--) {
                $date = Carbon::now()->subDays($i)->format('Y-m-d');
                $dailyLabels[] = Carbon::parse($date)->format('m/d');

                $count = 0;
                foreach ($dailyStats as $stat) {
                    if ($stat->date == $date) {
                        $count = $stat->count;
                        break;
                    }
                }

                $dailyCounts[] = $count;
            }

            // 오늘 날짜
            $today = Carbon::today();

            // 범위별 일자별 데이터 정리를 위한 초기화
            $dates = [];
            for ($i = 6; $i >= 0; $i--) {
                $date = Carbon::now()->subDays($i)->format('Y-m-d');
                $dates[] = Carbon::parse($date)->format('m/d');
            }

            // 범위별 일자별 데이터 정리를 위한 초기화
            $rangeDailyData = [];

            // 오늘 완료된 미션 수를 먼저 계산하여 정렬에 사용
            $shopMissionCounts = Mission::where('is_completed', true)
                ->whereDate('completed_at', $today)
                ->select('shop_id', DB::raw('COUNT(*) as today_completed_count'))
                ->groupBy('shop_id')
                ->pluck('today_completed_count', 'shop_id')
                ->toArray();

            // 전체 매장 정보 가져오기
            $shops = Shop::select('shops.*')
                ->withCount(['missions as total_missions' => function($query) {
                    $query->where('is_completed', true);
                }])
                ->get();

            // 각 매장에 오늘 완료된 미션 수 할당
            foreach ($shops as $shop) {
                $shop->today_completed_missions = $shopMissionCounts[$shop->id] ?? 0;
            }

            // 오늘 완료된 미션 수 기준으로 내림차순 정렬
            $shops = $shops->sortByDesc('today_completed_missions');

            // 미션을 수행하지 않은 매장 제외
            $shops = $shops->filter(function($shop) {
                return $shop->today_completed_missions > 0;
            });

            // 페이지네이션을 위해 컬렉션을 LengthAwarePaginator로 변환
            $page = request()->get('page', 1);
            $perPage = 10; // 페이지당 10개로 변경
            $offset = ($page - 1) * $perPage;
            $paginatedShops = new \Illuminate\Pagination\LengthAwarePaginator(
                $shops->slice($offset, $perPage),
                $shops->count(),
                $perPage,
                $page,
                ['path' => request()->url(), 'query' => request()->query()]
            );

            // 표시할 매장의 ID 목록
            $shopIds = $paginatedShops->pluck('id')->toArray();

            // 오늘 신고된 키워드 수
            $todayReportsByShop = UserMissionLog::whereIn('shop_id', $shopIds)
                ->where('status', 'report')
                ->whereDate('created_at', $today)
                ->select('shop_id', DB::raw('COUNT(*) as count'))
                ->groupBy('shop_id')
                ->pluck('count', 'shop_id')
                ->toArray();

            // 각 매장에 오늘의 키워드 신고 수 추가
            foreach ($paginatedShops as $shop) {
                $shop->today_reports = $todayReportsByShop[$shop->id] ?? 0;
            }

            // 미션 참여 횟수별 일자별 데이터 수집
            $rangeDailyData = [];

            // 기본 범위 초기화 - 반드시 '1회' 키 포함
            $defaultRanges = [
                '1회' => 0,
                '2회 ~ 11회' => 0,
                '12회 ~ 22회' => 0,
                '23회 ~ 33회' => 0,
                '34회 ~ 44회' => 0,
                '45회 ~ 55회' => 0,
                '56회 ~ 65회' => 0,
                '66회 이상' => 0
            ];

            // 모든 범위에 대해 배열 초기화
            foreach ($defaultRanges as $range => $value) {
                $rangeDailyData[$range] = array_fill(0, 7, 0);
            }

            // 최근 7일 날짜 배열
            $dates = [];
            for ($i = 6; $i >= 0; $i--) {
                $date = Carbon::now()->subDays($i)->format('Y-m-d');
                $dates[] = Carbon::parse($date)->format('m/d');
            }

            // 최근 7일간의 날짜 배열 생성 (데이터 쿼리용)
            $queryDates = [];
            for ($i = 6; $i >= 0; $i--) {
                $queryDates[] = Carbon::now()->subDays($i)->format('Y-m-d');
            }

            // 각 날짜별로 미션 참여 횟수 분포를 조회
            foreach ($queryDates as $index => $queryDate) {
                try {
                    info($queryDate);
                    // 해당 날짜의 사용자별 미션 완료 횟수 조회
                    $userCompletedCounts = Mission::where('is_completed', true)
                        ->whereDate('completed_at', $queryDate)
                        ->select('user_id', DB::raw('COUNT(id) as mission_count'))
                        ->groupBy('user_id')
                        ->get();

                    // 사용자별 미션 완료 횟수를 각 범위에 배분
                    foreach ($userCompletedCounts as $userCount) {
                        $missionCount = $userCount->mission_count;
                        // 숫자를 직접 전달하여 처리
                        $normalizedRange = $this->getNormalizedRange($missionCount);

                        if ($normalizedRange && isset($rangeDailyData[$normalizedRange])) {
                            $rangeDailyData[$normalizedRange][$index]++;
                        } else {
                            \Illuminate\Support\Facades\Log::warning("범위 매핑 오류: 횟수 {$missionCount}를 매핑할 수 없음");
                        }
                    }
                } catch (\Exception $e) {
                    \Illuminate\Support\Facades\Log::error('날짜별 미션 횟수 분포 조회 오류: ' . $e->getMessage());
                }
            }

            // 로깅
            \Illuminate\Support\Facades\Log::info('날짜별 미션 횟수 분포: ', $rangeDailyData);

            // 7일간의 미션 참여 횟수별 사용자 수 데이터 준비 (게시판 형태용)
            $missionCountByDay = [];

            // 각 날짜별 데이터 준비
            foreach ($queryDates as $index => $queryDate) {
                $formattedDate = Carbon::parse($queryDate)->format('m/d');
                $missionCountByDay[$formattedDate] = [];

                // 해당 날짜의 사용자별 미션 완료 횟수 조회
                $userCompletedCounts = Mission::where('is_completed', true)
                    ->whereDate('completed_at', $queryDate)
                    ->select('user_id', DB::raw('COUNT(id) as mission_count'))
                    ->groupBy('user_id')
                    ->get();

                // 각 참여 횟수별 사용자 수 계산
                $countData = [];
                foreach ($userCompletedCounts as $userCount) {
                    $count = (int)$userCount->mission_count;
                    if (!isset($countData[$count])) {
                        $countData[$count] = 0;
                    }
                    $countData[$count]++;
                }

                // 정렬을 위해 키를 숫자형으로 변환
                $sortedCountData = [];
                foreach ($countData as $count => $users) {
                    $sortedCountData[(int)$count] = $users;
                }

                // 미션 횟수 오름차순 정렬
                ksort($sortedCountData);

                $missionCountByDay[$formattedDate] = $sortedCountData;
            }

            // 모든 날짜에 걸쳐 나타난 미션 횟수의 최대값 찾기
            $maxMissionCount = 1;
            foreach ($missionCountByDay as $dateData) {
                if (!empty($dateData)) {
                    $maxCount = max(array_keys($dateData));
                    $maxMissionCount = max($maxMissionCount, $maxCount);
                }
            }

            // 총 유저 수에서 0회 참여자 수 계산 (안전하게 처리)
            $inactiveUsers = isset($missionCountRanges['0회']) ? $missionCountRanges['0회'] : 0;

            // 도넛 차트 데이터 생성 - 오늘 기준 사용자 분포
            $chartRanges = array_fill_keys(array_keys($defaultRanges), 0);

            // 범위가 올바르게 설정되었는지 확인
            \Illuminate\Support\Facades\Log::info('도넛 차트 데이터 범위: ', array_keys($chartRanges));

            // 오늘의 사용자별 미션 완료 횟수 조회
            $todayUserCompletedCounts = Mission::where('is_completed', true)
                ->whereDate('completed_at', Carbon::today())
                ->select('user_id', DB::raw('COUNT(id) as mission_count'))
                ->groupBy('user_id')
                ->get();

            // 디버깅용 로그
            \Illuminate\Support\Facades\Log::info('오늘의 사용자별 미션 횟수: ' . $todayUserCompletedCounts->count() . '명');

            // 횟수별 사용자 수 미리 계산
            $countDistribution = [];
            foreach ($todayUserCompletedCounts as $userCount) {
                $count = (int)$userCount->mission_count;
                if (!isset($countDistribution[$count])) {
                    $countDistribution[$count] = 0;
                }
                $countDistribution[$count]++;
            }

            // 디버깅용 로그
            \Illuminate\Support\Facades\Log::info('오늘의 미션 횟수별 분포: ', $countDistribution);

            // 사용자별 미션 완료 횟수를 도넛 차트 범위에 배분
            foreach ($todayUserCompletedCounts as $userCount) {
                $missionCount = (int)$userCount->mission_count;
                $normalizedRange = $this->getNormalizedRange($missionCount);

                if ($normalizedRange && isset($chartRanges[$normalizedRange])) {
                    $chartRanges[$normalizedRange]++;
                } else {
                    \Illuminate\Support\Facades\Log::warning("도넛 차트 범위 매핑 오류: 횟수 {$missionCount}를 매핑할 수 없음");
                }
            }

            // 각 범위별 사용자 수 합계 (활성 유저 수)
            $activeUsers = array_sum(array_values($chartRanges));

            // 최종 차트 데이터 로깅
            \Illuminate\Support\Facades\Log::info('오늘의 미션 참여 횟수별 사용자 분포: ', $chartRanges);

            // 오늘 날짜 포맷팅 - 차트 제목용
            $todayFormatted = Carbon::today()->format('Y년 m월 d일');

            return view('mission-statistics.index', compact(
                'totalMissions',
                'todayCompletedMissions',
                'todayKeywordReports',
                'totalUsers',
                'todayRegisteredUsers',
                'missionCountRanges',
                'dailyLabels',
                'dailyCounts',
                'paginatedShops',
                'dates',
                'rangeDailyData',
                'todayFormatted',
                'activeUsers',
                'inactiveUsers',
                'chartRanges',
                'missionCountByDay',
                'maxMissionCount'
            ));
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('미션 통계 생성 오류: ' . $e->getMessage());
            return abort(500, '미션 통계를 가져오는 중 오류가 발생했습니다.');
        }
    }

    /**
     * 특정 매장의 미션 통계를 표시합니다.
     *
     * @param Request $request
     * @param int $shopId
     * @return \Illuminate\View\View
     */
    public function shop(Request $request, int $shopId)
    {
        // 메모리 제한 늘리기 (512MB)
        ini_set('memory_limit', '1G');
        // 실행 시간 제한 늘리기 (5분)
        ini_set('max_execution_time', 300);
        set_time_limit(300);

        try {
            $shop = Shop::findOrFail($shopId);

            // 매장별 미션 통계
            $totalMissions = Mission::where('shop_id', $shopId)->count();

            $completedMissions = Mission::where('shop_id', $shopId)
                ->where('is_completed', true)
                ->count();

            $completionRate = $totalMissions > 0 ? round(($completedMissions / $totalMissions) * 100, 2) : 0;

            $todayCompletedMissions = Mission::where('shop_id', $shopId)
                ->where('is_completed', true)
                ->whereDate('completed_at', Carbon::today())
                ->count();

            // 일별 미션 완료 추이 (최근 7일)
            $dailyStats = Mission::where('shop_id', $shopId)
                ->where('is_completed', true)
                ->whereDate('completed_at', '>=', Carbon::now()->subDays(6))
                ->select(DB::raw('DATE(completed_at) as date'), DB::raw('COUNT(*) as count'))
                ->groupBy('date')
                ->orderBy('date')
                ->get();

            $dailyLabels = [];
            $dailyCounts = [];

            // 최근 7일 날짜 배열 생성
            for ($i = 6; $i >= 0; $i--) {
                $date = Carbon::now()->subDays($i)->format('Y-m-d');
                $dailyLabels[] = Carbon::parse($date)->format('m/d');

                $count = 0;
                foreach ($dailyStats as $stat) {
                    if ($stat->date == $date) {
                        $count = $stat->count;
                        break;
                    }
                }

                $dailyCounts[] = $count;
            }

            // 키워드별 미션 통계
            $keywordStats = Mission::where('shop_id', $shopId)
                ->whereNotNull('keyword')
                ->select('keyword', DB::raw('COUNT(*) as count'))
                ->groupBy('keyword')
                ->orderByDesc('count')
                ->get();

            $keywordLabels = [];
            $keywordCounts = [];

            foreach ($keywordStats as $stat) {
                $keywordLabels[] = $stat->keyword;
                $keywordCounts[] = $stat->count;
            }

            // 시간대별 미션 완료 통계
            $hourlyStats = Mission::where('shop_id', $shopId)
                ->where('is_completed', true)
                ->select(DB::raw('HOUR(completed_at) as hour'), DB::raw('COUNT(*) as count'))
                ->groupBy('hour')
                ->orderBy('hour')
                ->get();

            $hourlyLabels = [];
            $hourlyCounts = [];

            for ($i = 0; $i < 24; $i++) {
                $hourlyLabels[] = sprintf('%02d:00', $i);

                $count = 0;
                foreach ($hourlyStats as $stat) {
                    if ($stat->hour == $i) {
                        $count = $stat->count;
                        break;
                    }
                }

                $hourlyCounts[] = $count;
            }

            // 최근 미션 실행 로그 - 페이지네이션은 캐시하지 않음
            $recentLogs = UserMissionLog::where('shop_id', $shopId)
                ->with(['user:id,name,nickname'])
                ->orderByDesc('created_at')
                ->paginate(10);

            return view('mission-statistics.shop', compact(
                'shop',
                'totalMissions',
                'completedMissions',
                'completionRate',
                'todayCompletedMissions',
                'dailyLabels',
                'dailyCounts',
                'keywordLabels',
                'keywordCounts',
                'hourlyLabels',
                'hourlyCounts',
                'recentLogs'
            ));
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('매장 미션 통계 생성 오류: ' . $e->getMessage());
            return abort(500, '매장 미션 통계를 가져오는 중 오류가 발생했습니다.');
        }
    }

    /**
     * 미션 통계 데이터를 JSON 형식으로 반환합니다.
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function getStatisticsData(Request $request)
    {
        // 메모리 제한 늘리기 (512MB)
        ini_set('memory_limit', '512M');
        // 실행 시간 제한 늘리기 (2분)
        ini_set('max_execution_time', 120);

        $date = $request->input('date', now()->format('Y-m-d'));
        $shopId = $request->input('shop_id');

        $statistics = $this->missionRepository->getMissionStatistics($date, $shopId);

        return response()->json($statistics);
    }

    /**
     * 특정 가맹점의 미션 통계 데이터를 JSON 형식으로 반환합니다.
     *
     * @param Request $request
     * @param int $shopId
     * @return \Illuminate\Http\JsonResponse
     */
    public function getShopStatisticsData(Request $request, int $shopId)
    {
        // 메모리 제한 늘리기 (512MB)
        ini_set('memory_limit', '512M');
        // 실행 시간 제한 늘리기 (2분)
        ini_set('max_execution_time', 120);

        $date = $request->input('date', now()->format('Y-m-d'));

        $shopStatistics = $this->missionRepository->getShopMissionStatus($shopId, $date);

        return response()->json($shopStatistics);
    }

    /**
     * 미션 로그 정보를 표시합니다.
     *
     * @param Request $request
     * @return \Illuminate\View\View
     */
    public function missionLogs(Request $request)
    {
        // 메모리 제한 늘리기 (1GB)
        ini_set('memory_limit', '1G');
        // 실행 시간 제한 늘리기 (5분)
        ini_set('max_execution_time', 300);
        set_time_limit(300);

        try {
            // 쿼리 빌더 생성 - 필요한 관계만 로드하도록 최적화
            $query = UserMissionLog::with([
                'user:id,name,nickname',
                'shop:id,name',
                'mission:id,mission_type_id',
                'mission.missionType:id,name'
            ]);

            // 필터링 적용
            if ($request->has('user_ip') && !empty($request->user_ip)) {
                $query->where('user_ip', 'like', '%' . $request->user_ip . '%');
            }

            if ($request->has('name') && !empty($request->name)) {
                $query->whereHas('user', function ($query) use ($request) {
                    $query->where('name', 'like', '%' . $request->name . '%');
                });
            }

            if ($request->has('shop_id') && !empty($request->shop_id)) {
                $query->where('shop_id', $request->shop_id);
            }

            if ($request->has('status') && !empty($request->status)) {
                $query->where('status', $request->status);
            }

            if ($request->has('date_from') && !empty($request->date_from)) {
                $query->whereDate('created_at', '>=', $request->date_from);
            }

            if ($request->has('date_to') && !empty($request->date_to)) {
                $query->whereDate('created_at', '<=', $request->date_to);
            }

            // 정렬
            $sortBy = $request->input('sort_by', 'created_at');
            $sortOrder = $request->input('sort_order', 'desc');

            // 페이지네이션 개수 조정
            $perPage = $request->input('per_page', 10);

            // 소요 시간 기준 정렬인 경우 특별 처리
            if ($sortBy === 'duration') {
                // DB 부하를 줄이기 위해 최근 항목만 조회
                $query->orderBy('created_at', 'desc');
                $logs = $query->paginate($perPage);

                // 시작 로그 정보를 효율적으로 가져오기 위해 최적화된 함수 사용
                $startLogs = $this->getStartLogs($logs, $request);

                if ($logs->count() > 0) {
                    // 소요 시간 계산 최적화
                    $userMissionMap = [];
                    foreach ($logs as $log) {
                        if ($log->status == 'success' || $log->status == 'fail') {
                            $key = $log->user_id . '_' . $log->mission_id . '_' . $log->keyword;
                            $userMissionMap[$key] = $log;
                        }
                    }

                    // 필요한 로그에만 소요 시간 계산
                    $logsWithDuration = $logs->map(function($log) use ($startLogs) {
                        $duration = null;
                        if ($log->status == 'success' || $log->status == 'fail') {
                            $key = $log->user_id . '_' . $log->mission_id . '_' . $log->keyword;
                            if (isset($startLogs[$key])) {
                                $startTime = $startLogs[$key]['created_at'];
                                $endTime = $log->created_at;
                                $duration = $endTime->diffInSeconds($startTime);
                            }
                        }
                        $log->duration = $duration;
                        return $log;
                    });

                    // 소요 시간 기준 정렬
                    $sortedLogs = $logsWithDuration->sortBy('duration', SORT_REGULAR, $sortOrder === 'desc');

                    // 정렬된 결과를 LengthAwarePaginator로 변환
                    $currentPage = $logs->currentPage();
                    $total = $logs->total();

                    $sortedLogsArray = $sortedLogs->values()->all();
                    $itemsForCurrentPage = array_slice($sortedLogsArray, ($currentPage - 1) * $perPage, $perPage);

                    $logs = new \Illuminate\Pagination\LengthAwarePaginator(
                        $itemsForCurrentPage,
                        $total,
                        $perPage,
                        $currentPage,
                        ['path' => $request->url(), 'query' => $request->query()]
                    );
                }
            } else {
                // 일반 정렬 - 인덱스를 활용할 수 있는 정렬 방식 사용
                $query->orderBy($sortBy, $sortOrder);

                // 페이지네이션
                $logs = $query->paginate($perPage);

                // 시작 로그 정보를 미리 가져오기 (메모리 최적화)
                $startLogs = $this->getStartLogs($logs, $request);
            }

            // 상점 목록 (필터용)
            $shops = Shop::select('id', 'name')->orderBy('name')->get();

            return view('mission-statistics.logs', compact('logs', 'shops', 'startLogs'));
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('미션 로그 조회 오류: ' . $e->getMessage());
            return abort(500, '미션 로그를 가져오는 중 오류가 발생했습니다.');
        }
    }

    /**
     * 시작 로그 정보를 가져옵니다.
     *
     * @param \Illuminate\Pagination\LengthAwarePaginator $logs
     * @param Request $request
     * @return array
     */
    private function getStartLogs($logs, Request $request): array
    {
        // 메모리 최적화 및 실행 시간 모니터링을 위한 시작 시간 기록
        $startTime = microtime(true);

        $startLogs = [];

        // 현재 페이지의 로그 중 완료/실패 상태인 로그의 ID, user_id, mission_id, keyword 목록 추출
        $completedLogs = $logs->filter(function($log) {
            return $log->status == 'success' || $log->status == 'fail';
        });

        if ($completedLogs->count() > 0) {
            // 필요한 정보만 추출
            $userIds = $completedLogs->pluck('user_id')->filter()->unique()->toArray();
            $missionIds = $completedLogs->pluck('mission_id')->filter()->unique()->toArray();
            $keywords = $completedLogs->pluck('keyword')->filter()->unique()->toArray();

            // 조건이 너무 많은 경우 쿼리 최적화
            if (count($userIds) > 1000 || count($missionIds) > 1000 || count($keywords) > 1000) {
                // 대량 데이터인 경우 쿼리를 더 간단하게 구성
                $startLogsQuery = UserMissionLog::select('id', 'user_id', 'mission_id', 'keyword', 'created_at')
                    ->where('status', 'start')
                    ->whereIn('user_id', array_slice($userIds, 0, 1000))
                    ->whereIn('mission_id', array_slice($missionIds, 0, 1000))
                    ->whereIn('keyword', array_slice($keywords, 0, 1000));
            } else {
                // 일반적인 경우 정상 쿼리 사용
                $startLogsQuery = UserMissionLog::select('id', 'user_id', 'mission_id', 'keyword', 'created_at')
                    ->where('status', 'start')
                    ->whereIn('user_id', $userIds)
                    ->whereIn('mission_id', $missionIds)
                    ->whereIn('keyword', $keywords);
            }

            // 날짜 필터 적용
            if ($request->has('date_from') && !empty($request->date_from)) {
                $startLogsQuery->whereDate('created_at', '>=', $request->date_from);
            }

            if ($request->has('date_to') && !empty($request->date_to)) {
                $startLogsQuery->whereDate('created_at', '<=', $request->date_to);
            }

            // 상점 필터 적용
            if ($request->has('shop_id') && !empty($request->shop_id)) {
                $startLogsQuery->where('shop_id', $request->shop_id);
            }

            // 인덱스 최적화 - 생성일 기준 내림차순 정렬 추가
            $startLogsQuery->orderBy('created_at', 'desc');

            // 청크 단위로 시작 로그 데이터 가져오기 (메모리 최적화)
            $startLogsQuery->chunk(1000, function($logsChunk) use (&$startLogs) {
                foreach ($logsChunk as $startLog) {
                    $key = $startLog->user_id . '_' . $startLog->mission_id . '_' . $startLog->keyword;
                    if (!isset($startLogs[$key]) || $startLog->created_at > $startLogs[$key]['created_at']) {
                        $startLogs[$key] = [
                            'id' => $startLog->id,
                            'created_at' => $startLog->created_at
                        ];
                    }
                }
            });
        }

        // 실행 시간이 너무 길면 로그 남기기
        $executionTime = microtime(true) - $startTime;
        if ($executionTime > 5) {
            \Illuminate\Support\Facades\Log::warning("getStartLogs 실행 시간이 {$executionTime}초로 너무 깁니다.");
        }

        return $startLogs;
    }

    /**
     * 미션 로그 데이터를 JSON 형식으로 반환합니다.
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function getMissionLogsData(Request $request)
    {
        // 메모리 제한 늘리기 (512MB)
        ini_set('memory_limit', '512M');
        // 실행 시간 제한 늘리기 (3분)
        ini_set('max_execution_time', 180);

        // 쿼리 빌더 생성 - 필요한 관계만 로드하도록 최적화
        $query = UserMissionLog::with([
            'user:id,name,nickname',
            'shop:id,name',
            'mission:id,mission_type_id',
            'mission.missionType:id,name'
        ]);

        // 필터링 적용
        if ($request->has('user_ip') && !empty($request->user_ip)) {
            $query->where('user_ip', 'like', '%' . $request->user_ip . '%');
        }

        if ($request->has('name') && !empty($request->name)) {
            $query->whereHas('user', function ($query) use ($request) {
                $query->where('name', 'like', '%' . $request->name . '%');
            });
        }

        if ($request->has('shop_id') && !empty($request->shop_id)) {
            $query->where('shop_id', $request->shop_id);
        }

        if ($request->has('status') && !empty($request->status)) {
            $query->where('status', $request->status);
        }

        if ($request->has('date_from') && !empty($request->date_from)) {
            $query->whereDate('created_at', '>=', $request->date_from);
        }

        if ($request->has('date_to') && !empty($request->date_to)) {
            $query->whereDate('created_at', '<=', $request->date_to);
        }

        // 정렬
        $sortBy = $request->input('sort_by', 'created_at');
        $sortOrder = $request->input('sort_order', 'desc');

        // 페이지 크기 제한 (성능 개선)
        $perPage = min($request->input('per_page', 1000), 1000);

        // 소요 시간 기준 정렬인 경우 특별 처리
        if ($sortBy === 'duration') {
            // 너무 많은 데이터를 한 번에 처리하지 않도록 기본 정렬과 제한을 설정
            $query->orderBy('created_at', 'desc');
            $logs = $query->paginate($perPage);

            // 시작 로그 정보를 미리 가져오기 (최적화된 방식)
            $startLogs = $this->getStartLogs($logs, $request);

            if ($logs->count() > 0) {
                // 메모리 사용량 최적화를 위해 필요한 속성만 유지
                $logsWithDuration = $logs->map(function($log) use ($startLogs) {
                    $duration = null;
                    if ($log->status == 'success' || $log->status == 'fail') {
                        $key = $log->user_id . '_' . $log->mission_id . '_' . $log->keyword;
                        if (isset($startLogs[$key])) {
                            $startTime = $startLogs[$key]['created_at'];
                            $endTime = $log->created_at;
                            $duration = $endTime->diffInSeconds($startTime);
                        }
                    }
                    $log->duration = $duration;
                    return $log;
                });

                // 소요 시간 기준 정렬
                $sortedLogs = $logsWithDuration->sortBy('duration', SORT_REGULAR, $sortOrder === 'desc');

                // 정렬된 결과를 LengthAwarePaginator로 변환
                $currentPage = $logs->currentPage();
                $total = $logs->total();

                $sortedLogsArray = $sortedLogs->values()->all();
                $itemsForCurrentPage = array_slice($sortedLogsArray, ($currentPage - 1) * $perPage, $perPage);

                $logs = new \Illuminate\Pagination\LengthAwarePaginator(
                    $itemsForCurrentPage,
                    $total,
                    $perPage,
                    $currentPage,
                    ['path' => $request->url(), 'query' => $request->query()]
                );
            }
        } else {
            // 일반 정렬
            $query->orderBy($sortBy, $sortOrder);

            // 페이지네이션
            $logs = $query->paginate($perPage);

            // 시작 로그 정보를 미리 가져오기 (메모리 최적화)
            $startLogs = $this->getStartLogs($logs, $request);
        }

        // 데이터 변환 - 메모리 최적화를 위해 필요한 속성만 추출
        $formattedLogs = [];
        foreach ($logs as $log) {
            // 소요 시간 계산
            $duration = null;
            if ($log->status == 'success' || $log->status == 'fail') {
                // 최적화된 방식으로 시작 로그 찾기
                $key = $log->user_id . '_' . $log->mission_id . '_' . $log->keyword;
                if (isset($startLogs[$key])) {
                    $startTime = $startLogs[$key]['created_at'];
                    $endTime = $log->created_at;
                    $diffInSeconds = $endTime->diffInSeconds($startTime);
                    $duration = $diffInSeconds;
                }
            }

            // 필요한 데이터만 추출하여 반환 배열 구성
            $formattedLogs[] = [
                'id' => $log->id,
                'user_ip' => $log->user_ip,
                'user' => $log->user ? [
                    'id' => $log->user->id,
                    'name' => $log->user->name,
                    'nickname' => $log->user->nickname ?? '',
                    'points' => $log->user->currency->points ?? 0,
                ] : null,
                'shop' => $log->shop ? [
                    'id' => $log->shop->id,
                    'name' => $log->shop->name,
                ] : ['id' => 0, 'name' => '비행기'],
                'mission' => [
                    'id' => $log->mission_id,
                    'type' => $log->mission && $log->mission->missionType ? $log->mission->missionType->name : null,
                ],
                'keyword' => $log->keyword,
                'status' => $log->status,
                'user_answer' => $log->user_answer,
                'created_at' => $log->created_at->format('Y-m-d H:i:s'),
                'duration_seconds' => $duration,
                'duration_formatted' => $this->formatDuration($duration),
            ];
        }

        return response()->json([
            'data' => $formattedLogs,
            'meta' => [
                'current_page' => $logs->currentPage(),
                'last_page' => $logs->lastPage(),
                'per_page' => $logs->perPage(),
                'total' => $logs->total(),
            ],
        ]);
    }

    /**
     * 초 단위 시간을 시간:분:초 형식으로 변환합니다.
     *
     * @param int|null $seconds
     * @return string
     */
    private function formatDuration(?int $seconds): string
    {
        if ($seconds === null) {
            return '';
        }

        if ($seconds < 60) {
            return $seconds . '초';
        } else if ($seconds < 3600) {
            $minutes = floor($seconds / 60);
            $remainingSeconds = $seconds % 60;
            return $minutes . '분 ' . $remainingSeconds . '초';
        } else {
            $hours = floor($seconds / 3600);
            $minutes = floor(($seconds % 3600) / 60);
            $remainingSeconds = $seconds % 60;
            return $hours . '시간 ' . $minutes . '분 ' . $remainingSeconds . '초';
        }
    }

    /**
     * 기존 범위를 새로운 범위 체계에 맞게 정규화합니다.
     *
     * @param string|int $range 원본 범위 또는 횟수
     * @return string|null 정규화된 범위 (매핑이 없는 경우 null)
     */
    private function getNormalizedRange($range)
    {
        // 정수인 경우 (DB에서 바로 가져온 카운트 값)
        if (is_numeric($range)) {
            $num = (int)$range;

            if ($num === 1) {
                return '1회';
            } else if ($num >= 2 && $num <= 11) {
                return '2회 ~ 11회';
            } else if ($num >= 12 && $num <= 22) {
                return '12회 ~ 22회';
            } else if ($num >= 23 && $num <= 33) {
                return '23회 ~ 33회';
            } else if ($num >= 34 && $num <= 44) {
                return '34회 ~ 44회';
            } else if ($num >= 45 && $num <= 55) {
                return '45회 ~ 55회';
            } else if ($num >= 56 && $num <= 65) {
                return '56회 ~ 65회';
            } else if ($num >= 66) {
                return '66회 이상';
            }
            // 0이나 음수는 여기서 처리하지 않음
            return null;
        }

        // 문자열 처리 - 안전하게 처리
        if (!is_string($range)) {
            return null;
        }

        // 숫자만 있는 문자열인지 확인 (예: '5회')
        if (preg_match('/^(\d+)회$/', $range, $matches)) {
            $num = (int)$matches[1];

            if ($num === 1) {
                return '1회';
            } else if ($num >= 2 && $num <= 11) {
                return '2회 ~ 11회';
            } else if ($num >= 12 && $num <= 22) {
                return '12회 ~ 22회';
            } else if ($num >= 23 && $num <= 33) {
                return '23회 ~ 33회';
            } else if ($num >= 34 && $num <= 44) {
                return '34회 ~ 44회';
            } else if ($num >= 45 && $num <= 55) {
                return '45회 ~ 55회';
            } else if ($num >= 56 && $num <= 65) {
                return '56회 ~ 65회';
            } else if ($num >= 66) {
                return '66회 이상';
            }
            // 0이나 음수는 여기서 처리하지 않음
            return null;
        }

        // 범위 형식 문자열 (예: '1회 ~ 9회')
        switch ($range) {
            case '1회':
                return '1회';
            case '1회 ~ 9회':
                return '2회 ~ 11회';
            case '10회 ~ 19회':
                return '12회 ~ 22회';
            case '20회 ~ 29회':
                return '23회 ~ 33회';
            case '30회 ~ 39회':
                return '34회 ~ 44회';
            case '40회 ~ 49회':
                return '45회 ~ 55회';
            case '50회 ~ 59회':
                return '56회 ~ 65회';
            case '60회 이상':
                return '66회 이상';
            default:
                return null;
        }
    }

    /**
     * 데이터베이스 최적화를 위한 인덱스 정보
     *
     * 아래 인덱스들을 추가하면 쿼리 성능이 크게 향상됩니다:
     *
     * missions 테이블:
     * - is_completed, completed_at (미션 완료 여부 및 날짜별 조회)
     * - shop_id, is_completed (매장별 미션 완료 상태 조회)
     * - keyword (키워드 검색)
     *
     * user_mission_logs 테이블:
     * - status, created_at (상태별 날짜 조회)
     * - user_id, status (사용자별 미션 상태 조회)
     * - shop_id, status (매장별 미션 상태 조회)
     * - mission_id, keyword (미션별 키워드 조회)
     *
     * user_quizzes 테이블:
     * - user_id, created_at (사용자별 퀴즈 참여 조회)
     * - created_at (날짜별 퀴즈 참여 현황)
     */
}

