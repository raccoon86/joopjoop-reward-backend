<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use App\Models\Mission;
use App\Models\Shop;
use App\Models\User;
use App\Models\UserMissionLog;
use App\Repositories\Mission\MissionRepository;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class MissionStatisticsApiController extends Controller
{
    protected MissionRepository $missionRepository;
    protected const CACHE_TTL = 60;

    public function __construct(MissionRepository $missionRepository)
    {
        $this->missionRepository = $missionRepository;
        // 전역 설정으로 시간 제한 늘리기
        set_time_limit(300); // 5분으로 설정
    }

    /**
     * 미션 통계 대시보드 데이터 조회
     *
     * @OA\Get(
     *     path="/api/admin/mission-statistics",
     *     summary="미션 통계 대시보드 데이터 조회",
     *     tags={"Admin Mission Statistics"},
     *     security={{"bearerAuth":{}}},
     *     @OA\Response(
     *         response=200,
     *         description="미션 통계 데이터 조회 성공",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="success"),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="result", type="object",
     *                     @OA\Property(property="total_missions", type="integer", example=5000),
     *                     @OA\Property(property="today_completed_missions", type="integer", example=150),
     *                     @OA\Property(property="today_keyword_reports", type="integer", example=5),
     *                     @OA\Property(property="total_users", type="integer", example=1889),
     *                     @OA\Property(property="today_registered_users", type="integer", example=10),
     *                     @OA\Property(property="today_quiz_participations", type="integer", example=25),
     *                     @OA\Property(property="active_users", type="integer", example=120),
     *                     @OA\Property(property="inactive_users", type="integer", example=1769),
     *                     @OA\Property(property="mission_count_ranges", type="object"),
     *                     @OA\Property(property="daily_stats", type="object"),
     *                     @OA\Property(property="chart_ranges", type="object")
     *                 ),
     *                 @OA\Property(property="meta", type="object",
     *                     @OA\Property(property="timestamp", type="string", example="2024-01-01T00:00:00+00:00"),
     *                     @OA\Property(property="processing_time", type="integer", example=45.2)
     *                 )
     *             )
     *         )
     *     )
     * )
     */
    public function index(Request $request): JsonResponse
    {
        // 메모리 제한 늘리기 (1GB)
        ini_set('memory_limit', '1G');
        // 실행 시간 제한 늘리기 (5분)
        ini_set('max_execution_time', 300);
        set_time_limit(300);

        try {
            // 기본 통계 데이터 준비
            $today = Carbon::today();

            // 전체 미션 통계
            $todayCompletedMissions = Mission::where('is_completed', true)
                ->whereDate('completed_at', $today)
                ->count();

            // 오늘 키워드 신고 횟수
            $todayKeywordReports = UserMissionLog::where('status', 'report')
                ->whereDate('created_at', $today)
                ->count();

            // 사용자 통계
            $totalUsers = User::count();
            $todayRegisteredUsers = User::whereDate('created_at', $today)->count();

            // 미션 참여 횟수별 사용자 분포
            $userMissionCounts = Mission::select('user_id', DB::raw('COUNT(id) as mission_count'))
                ->where('is_completed', true)
                ->whereDate('completed_at', $today)
                ->groupBy('user_id')
                ->get();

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

            // 참여 사용자 ID 목록
            $participatedUserIds = [];
            foreach ($userMissionCounts as $userCount) {
                $participatedUserIds[] = $userCount->user_id;

                $count = $userCount->mission_count;
                $normalizedRange = $this->getNormalizedRange($count);
                if ($normalizedRange && isset($missionCountRanges[$normalizedRange])) {
                    $missionCountRanges[$normalizedRange]++;
                }
            }

            $activeUsers = count($participatedUserIds);

            // 일별 미션 완료 추이 (최근 7일)
            $dailyStats = Mission::where('is_completed', true)
                ->whereDate('completed_at', '>=', Carbon::now()->subDays(6))
                ->select(DB::raw('DATE(completed_at) as date'), DB::raw('COUNT(*) as count'))
                ->groupBy('date')
                ->orderBy('date')
                ->get();

            $dailyLabels = [];
            $dailyCounts = [];

            // 최근 5일 날짜 배열 생성
            for ($i = 4; $i >= 0; $i--) {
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

            // 도넛 차트 데이터 생성
            $chartRanges = [];
            foreach (['1회', '2회 ~ 11회', '12회 ~ 22회', '23회 ~ 33회', '34회 ~ 44회', '45회 ~ 55회', '56회 ~ 65회', '66회 이상'] as $range) {
                $chartRanges[$range] = 0;
            }

            $todayUserCompletedCounts = Mission::where('is_completed', true)
                ->whereDate('completed_at', $today)
                ->select('user_id', DB::raw('COUNT(id) as mission_count'))
                ->groupBy('user_id')
                ->get();

            foreach ($todayUserCompletedCounts as $userCount) {
                $missionCount = (int)$userCount->mission_count;
                $normalizedRange = $this->getNormalizedRange($missionCount);

                if ($normalizedRange && isset($chartRanges[$normalizedRange])) {
                    $chartRanges[$normalizedRange]++;
                }
            }

            $data = [
                'today_completed_missions' => $todayCompletedMissions,
                'today_keyword_reports' => $todayKeywordReports,
                'total_users' => $totalUsers,
                'today_registered_users' => $todayRegisteredUsers,
                'active_users' => $activeUsers,
                'mission_count_ranges' => $missionCountRanges,
                'daily_stats' => [
                    'labels' => $dailyLabels,
                    'counts' => $dailyCounts
                ],
                'chart_ranges' => $chartRanges,
                'today_formatted' => $today->format('Y년 m월 d일')
            ];

            return ApiResponse::success($data);

        } catch (\Exception $e) {
            Log::error('미션 통계 조회 오류: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString()
            ]);

            return ApiResponse::error(null, '미션 통계를 가져오는 중 오류가 발생했습니다.');
        }
    }

    /**
     * 특정 매장의 미션 통계 조회
     *
     * @OA\Get(
     *     path="/api/admin/mission-statistics/shop/{shopId}",
     *     summary="특정 매장의 미션 통계 조회",
     *     tags={"Admin Mission Statistics"},
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="shopId",
     *         in="path",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="매장 미션 통계 조회 성공",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="success"),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="result", type="object",
     *                     @OA\Property(property="shop", type="object",
     *                         @OA\Property(property="id", type="integer", example=1),
     *                         @OA\Property(property="name", type="string", example="매장 이름")
     *                     ),
     *                     @OA\Property(property="statistics", type="object",
     *                         @OA\Property(property="total_missions", type="integer", example=100),
     *                         @OA\Property(property="completed_missions", type="integer", example=80),
     *                         @OA\Property(property="completion_rate", type="number", example=80.00),
     *                         @OA\Property(property="today_completed_missions", type="integer", example=10)
     *                     ),
     *                     @OA\Property(property="daily_stats", type="object",
     *                         @OA\Property(property="labels", type="array", @OA\Items(type="string", example="01/01")),
     *                         @OA\Property(property="counts", type="array", @OA\Items(type="integer", example=10))
     *                     ),
     *                     @OA\Property(property="keyword_stats", type="object",
     *                         @OA\Property(property="labels", type="array", @OA\Items(type="string", example="키워드1")),
     *                         @OA\Property(property="counts", type="array", @OA\Items(type="integer", example=10))
     *                     ),
     *                     @OA\Property(property="hourly_stats", type="object",
     *                         @OA\Property(property="labels", type="array", @OA\Items(type="string", example="00:00")),
     *                         @OA\Property(property="counts", type="array", @OA\Items(type="integer", example=10))
     *                     )
     *                 ),
     *                 @OA\Property(property="meta", type="object",
     *                     @OA\Property(property="timestamp", type="string", example="2024-01-01T00:00:00+00:00"),
     *                     @OA\Property(property="processing_time", type="number", example=45.2)
     *                 )
     *             )
     *         )
     *     )
     * )
     */
    public function getShopStatistics(Request $request, int $shopId): JsonResponse
    {
        // 메모리 제한 늘리기 (1GB)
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

            $data = [
                'shop' => [
                    'id' => $shop->id,
                    'name' => $shop->name
                ],
                'statistics' => [
                    'total_missions' => $totalMissions,
                    'completed_missions' => $completedMissions,
                    'completion_rate' => $completionRate,
                    'today_completed_missions' => $todayCompletedMissions
                ],
                'daily_stats' => [
                    'labels' => $dailyLabels,
                    'counts' => $dailyCounts
                ],
                'keyword_stats' => [
                    'labels' => $keywordLabels,
                    'counts' => $keywordCounts
                ],
                'hourly_stats' => [
                    'labels' => $hourlyLabels,
                    'counts' => $hourlyCounts
                ]
            ];

            return ApiResponse::success($data);

        } catch (\Exception $e) {
            Log::error('매장 미션 통계 조회 오류: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString()
            ]);

            return ApiResponse::error(null, '매장 미션 통계를 가져오는 중 오류가 발생했습니다.');
        }
    }

    /**
     * 미션 로그 조회 API
     *
     * @OA\Get(
     *     path="/api/admin/mission-statistics/logs",
     *     summary="미션 로그 조회",
     *     description="미션 수행 로그를 조회합니다. 다양한 필터링과 정렬 옵션을 제공합니다.",
     *     tags={"Admin Mission Statistics"},
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="user_ip",
     *         in="query",
     *         description="사용자 IP 주소",
     *         @OA\Schema(type="string")
     *     ),
     *     @OA\Parameter(
     *         name="name",
     *         in="query",
     *         description="사용자 이름",
     *         @OA\Schema(type="string")
     *     ),
     *     @OA\Parameter(
     *         name="shop_id",
     *         in="query",
     *         description="매장 ID",
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Parameter(
     *         name="status",
     *         in="query",
     *         description="미션 상태 (success, fail, report 등)",
     *         @OA\Schema(type="string")
     *     ),
     *     @OA\Parameter(
     *         name="date_from",
     *         in="query",
     *         description="조회 시작일",
     *         @OA\Schema(type="string", format="date")
     *     ),
     *     @OA\Parameter(
     *         name="date_to",
     *         in="query",
     *         description="조회 종료일",
     *         @OA\Schema(type="string", format="date")
     *     ),
     *     @OA\Parameter(
     *         name="sort_by",
     *         in="query",
     *         description="정렬 기준 필드",
     *         @OA\Schema(type="string", default="created_at")
     *     ),
     *     @OA\Parameter(
     *         name="sort_order",
     *         in="query",
     *         description="정렬 방향 (asc/desc)",
     *         @OA\Schema(type="string", default="desc")
     *     ),
     *     @OA\Parameter(
     *         name="per_page",
     *         in="query",
     *         description="페이지당 결과 수",
     *         @OA\Schema(type="integer", default=10)
     *     ),
     *     @OA\Parameter(
     *         name="page",
     *         in="query",
     *         description="페이지 번호",
     *         @OA\Schema(type="integer", default=1)
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="미션 로그 조회 성공",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="success"),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="result", type="array", @OA\Items(type="object",
     *                     @OA\Property(property="id", type="integer", example=1),
     *                     @OA\Property(property="user_ip", type="string", example="192.168.1.1"),
     *                     @OA\Property(property="user", type="object",
     *                         @OA\Property(property="id", type="integer", example=1),
     *                         @OA\Property(property="name", type="string", example="홍길동"),
     *                         @OA\Property(property="nickname", type="string", example="길동이")
     *                     ),
     *                     @OA\Property(property="shop", type="object",
     *                         @OA\Property(property="id", type="integer", example=1),
     *                         @OA\Property(property="name", type="string", example="스타벅스 강남점")
     *                     ),
     *                     @OA\Property(property="mission", type="object",
     *                         @OA\Property(property="id", type="integer", example=1),
     *                         @OA\Property(property="type", type="string", example="키워드 찾기")
     *                     ),
     *                     @OA\Property(property="keyword", type="string", example="아메리카노"),
     *                     @OA\Property(property="status", type="string", example="success"),
     *                     @OA\Property(property="user_answer", type="string", example="아메리카노"),
     *                     @OA\Property(property="created_at", type="string", example="2024-01-01 00:00:00"),
     *                     @OA\Property(property="duration_seconds", type="integer", example=10),
     *                     @OA\Property(property="duration_formatted", type="string", example="00:00:10")
     *                 )),
     *                 @OA\Property(property="meta", type="object",
     *                     @OA\Property(property="timestamp", type="string", example="2024-01-01T00:00:00+00:00"),
     *                     @OA\Property(property="processing_time", type="number", example=45.2),
     *                     @OA\Property(property="pagination", type="object",
     *                         @OA\Property(property="current_page", type="integer", example=1),
     *                         @OA\Property(property="last_page", type="integer", example=10),
     *                         @OA\Property(property="per_page", type="integer", example=10),
     *                         @OA\Property(property="total", type="integer", example=100)
     *                     )
     *                 )
     *             )
     *         )
     *     )
     * )
     */
    public function getMissionLogs(Request $request): JsonResponse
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

            $page = $request->input('page', 1);
            $perPage = $request->input('per_page', 10);

            // 일반 정렬
            $query->orderBy($sortBy, $sortOrder);

            // 페이지네이션
            $logs = $query->paginate($perPage, ['*'], 'page', $page);

            // 시작 로그 정보를 미리 가져오기
            $startLogs = $this->getStartLogs($logs, $request);

            // 데이터 변환
            $formattedLogs = [];
            foreach ($logs as $log) {
                // 소요 시간 계산
                $duration = null;
                if ($log->status == 'success' || $log->status == 'fail') {
                    $key = $log->user_id . '_' . $log->mission_id . '_' . $log->keyword;
                    if (isset($startLogs[$key])) {
                        $startTime = $startLogs[$key]['created_at'];
                        $endTime = $log->created_at;
                        $duration = $endTime->diffInSeconds($startTime);
                    }
                }

                $formattedLogs[] = [
                    'id' => $log->id,
                    'user_ip' => $log->user_ip,
                    'user' => $log->user ? [
                        'id' => $log->user->id,
                        'name' => $log->user->name,
                        'nickname' => $log->user->nickname ?? '',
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

            $meta = ApiResponse::getPaginationMeta($logs);

            return ApiResponse::success($formattedLogs, $meta);

        } catch (\Exception $e) {
            Log::error('미션 로그 조회 오류: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString()
            ]);

            return ApiResponse::error(null, '미션 로그를 가져오는 중 오류가 발생했습니다.');
        }
    }

    /**
     * 미션 통계 데이터를 JSON 형식으로 반환
     */
    public function getStatisticsData(Request $request): JsonResponse
    {
        // 메모리 제한 늘리기 (512MB)
        ini_set('memory_limit', '512M');
        // 실행 시간 제한 늘리기 (2분)
        ini_set('max_execution_time', 120);

        try {
            $date = $request->input('date', now()->format('Y-m-d'));
            $shopId = $request->input('shop_id');

            $statistics = $this->missionRepository->getMissionStatistics($date, $shopId);

            return ApiResponse::success($statistics);

        } catch (\Exception $e) {
            Log::error('미션 통계 데이터 조회 오류: ' . $e->getMessage());
            return ApiResponse::error(null, '미션 통계 데이터 조회 중 오류가 발생했습니다.');
        }
    }

    /**
     * 특정 가맹점의 미션 통계 데이터를 JSON 형식으로 반환
     */
    public function getShopStatisticsData(Request $request, int $shopId): JsonResponse
    {
        // 메모리 제한 늘리기 (512MB)
        ini_set('memory_limit', '512M');
        // 실행 시간 제한 늘리기 (2분)
        ini_set('max_execution_time', 120);

        try {
            $date = $request->input('date', now()->format('Y-m-d'));

            $shopStatistics = $this->missionRepository->getShopMissionStatus($shopId, $date);

            return ApiResponse::success($shopStatistics);

        } catch (\Exception $e) {
            Log::error('매장별 미션 통계 데이터 조회 오류: ' . $e->getMessage());
            return ApiResponse::error(null, '매장별 미션 통계 데이터 조회 중 오류가 발생했습니다.');
        }
    }

    /**
     * 매장 목록 조회 API
     *
     * @OA\Get(
     *     path="/api/admin/mission-statistics/shops",
     *     summary="매장 목록 조회",
     *     description="오늘 완료된 미션 수를 기준으로 정렬된 매장 목록을 조회합니다.",
     *     tags={"Admin Mission Statistics"},
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="page",
     *         in="query",
     *         description="페이지 번호",
     *         required=false,
     *         @OA\Schema(type="integer", default=1)
     *     ),
     *     @OA\Parameter(
     *         name="per_page",
     *         in="query",
     *         description="페이지당 아이템 수",
     *         required=false,
     *         @OA\Schema(type="integer", default=10)
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="매장 목록 조회 성공",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="success"),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="result", type="array", @OA\Items(type="object",
     *                     @OA\Property(property="id", type="integer", example=1),
     *                     @OA\Property(property="name", type="string", example="매장 이름"),
     *                     @OA\Property(property="today_completed_missions", type="integer", example=10),
     *                     @OA\Property(property="total_missions", type="integer", example=100)
     *                 ))
     *             ),
     *             @OA\Property(property="meta", type="object",
     *                 @OA\Property(property="timestamp", type="string", example="2024-01-01T00:00:00+00:00"),
     *                 @OA\Property(property="processing_time", type="number", example=45.2),
     *                 @OA\Property(property="pagination", type="object",
     *                     @OA\Property(property="current_page", type="integer", example=1),
     *                     @OA\Property(property="last_page", type="integer", example=10),
     *                     @OA\Property(property="per_page", type="integer", example=10),
     *                     @OA\Property(property="total", type="integer", example=100)
     *                 )
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=500,
     *         description="서버 오류",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="error"),
     *             @OA\Property(property="message", type="string", example="매장 목록을 가져오는 중 오류가 발생했습니다.")
     *         )
     *     )
     * )
     */
    public function getShops(Request $request): JsonResponse
    {
        try {
            $today = Carbon::today();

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

            $page = $request->get('page', 1);
            $perPage = $request->get('per_page', 10);
            $offset = ($page - 1) * $perPage;

            $paginatedShops = new \Illuminate\Pagination\LengthAwarePaginator(
                $shops->slice($offset, $perPage),
                $shops->count(),
                $perPage,
                $page,
                ['path' => $request->url(), 'query' => $request->query()]
            );

            $formattedShops = [];
            foreach ($paginatedShops as $shop) {
                $formattedShops[] = [
                    'id' => $shop->id,
                    'name' => $shop->name,
                    'today_completed_missions' => $shop->today_completed_missions,
                ];
            }

            $meta = ApiResponse::getPaginationMeta($paginatedShops);

            return ApiResponse::success($formattedShops, $meta);

        } catch (\Exception $e) {
            Log::error('매장 목록 조회 오류: ' . $e->getMessage());
            return ApiResponse::error(null, '매장 목록을 가져오는 중 오류가 발생했습니다.');
        }
    }

    /**
     * 시작 로그 정보를 가져옵니다.
     */
    private function getStartLogs($logs, Request $request): array
    {
        $startTime = microtime(true);
        $startLogs = [];

        $completedLogs = $logs->filter(function($log) {
            return $log->status == 'success' || $log->status == 'fail';
        });

        if ($completedLogs->count() > 0) {
            $userIds = $completedLogs->pluck('user_id')->filter()->unique()->toArray();
            $missionIds = $completedLogs->pluck('mission_id')->filter()->unique()->toArray();
            $keywords = $completedLogs->pluck('keyword')->filter()->unique()->toArray();

            if (count($userIds) > 1000 || count($missionIds) > 1000 || count($keywords) > 1000) {
                $startLogsQuery = UserMissionLog::select('id', 'user_id', 'mission_id', 'keyword', 'created_at')
                    ->where('status', 'start')
                    ->whereIn('user_id', array_slice($userIds, 0, 1000))
                    ->whereIn('mission_id', array_slice($missionIds, 0, 1000))
                    ->whereIn('keyword', array_slice($keywords, 0, 1000));
            } else {
                $startLogsQuery = UserMissionLog::select('id', 'user_id', 'mission_id', 'keyword', 'created_at')
                    ->where('status', 'start')
                    ->whereIn('user_id', $userIds)
                    ->whereIn('mission_id', $missionIds)
                    ->whereIn('keyword', $keywords);
            }

            if ($request->has('date_from') && !empty($request->date_from)) {
                $startLogsQuery->whereDate('created_at', '>=', $request->date_from);
            }

            if ($request->has('date_to') && !empty($request->date_to)) {
                $startLogsQuery->whereDate('created_at', '<=', $request->date_to);
            }

            if ($request->has('shop_id') && !empty($request->shop_id)) {
                $startLogsQuery->where('shop_id', $request->shop_id);
            }

            $startLogsQuery->orderBy('created_at', 'desc');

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

        $executionTime = microtime(true) - $startTime;
        if ($executionTime > 5) {
            Log::warning("getStartLogs 실행 시간이 {$executionTime}초로 너무 깁니다.");
        }

        return $startLogs;
    }

    /**
     * 초 단위 시간을 시간:분:초 형식으로 변환합니다.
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
     */
    private function getNormalizedRange($range)
    {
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
            return null;
        }

        if (!is_string($range)) {
            return null;
        }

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
            return null;
        }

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
}
