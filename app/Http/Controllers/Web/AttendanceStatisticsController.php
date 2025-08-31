<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\AttendanceMission;
use App\Models\Mission;
use App\Models\User;
use App\Models\UserEventMissionStatus;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use function App\Http\Controllers\collect;
use function App\Http\Controllers\now;
use function App\Http\Controllers\response;
use function App\Http\Controllers\route;
use function App\Http\Controllers\view;

class AttendanceStatisticsController extends Controller
{
    /**
     * 출석체크 이벤트 현황 목록을 표시합니다.
     *
     * @return \Illuminate\View\View
     */
    public function index(Request $request): View
    {
        // 출석체크 이벤트 참여 사용자 통계
        $userStats = UserEventMissionStatus::where('event_mission_type', 'attendance')
            ->select('status', DB::raw('count(*) as count'))
            ->groupBy('status')
            ->get()
            ->pluck('count', 'status')
            ->toArray();

        // 전체 참여자 수
        $totalParticipants = array_sum($userStats);

        // 상태별 참여자 수
        $waiting = $userStats[UserEventMissionStatus::STATUS_WAITING] ?? 0;
        $started = $userStats[UserEventMissionStatus::STATUS_STARTED] ?? 0;
        $success = $userStats[UserEventMissionStatus::STATUS_SUCCESS] ?? 0;
        $failed = $userStats[UserEventMissionStatus::STATUS_FAILED] ?? 0;
        $completed = $userStats[UserEventMissionStatus::STATUS_COMPLETED] ?? 0;

        // 레벨별 성공률 계산
        $levelStats = AttendanceMission::select(
                'level',
                DB::raw('count(*) as total'),
                DB::raw('SUM(CASE WHEN status = "success" THEN 1 ELSE 0 END) as success_count')
            )
            ->groupBy('level')
            ->orderBy('level')
            ->get()
            ->map(function ($item) {
                $successRate = $item->total > 0 ? round(($item->success_count / $item->total) * 100, 1) : 0;
                return [
                    'level' => $item->level,
                    'total' => $item->total,
                    'success_count' => $item->success_count,
                    'success_rate' => $successRate
                ];
            });

        // 일별 참여자 통계 (최근 7일)
        $dailyStats = UserEventMissionStatus::where('event_mission_type', 'attendance')
            ->select(DB::raw('DATE(created_at) as date'), DB::raw('count(*) as count'))
            ->where('created_at', '>=', now()->subDays(7))
            ->groupBy('date')
            ->orderBy('date')
            ->get();

        return view('attendance.statistics.index', compact(
            'totalParticipants',
            'waiting',
            'started',
            'success',
            'failed',
            'completed',
            'levelStats',
            'dailyStats'
        ));
    }

    /**
     * 최근 참여자 목록을 표시합니다.
     *
     * @param Request $request
     * @return \Illuminate\View\View
     */
    public function recentParticipants(Request $request): View
    {
        // 출석체크 이벤트 참여 사용자 통계
        $userStats = UserEventMissionStatus::where('event_mission_type', 'attendance')
            ->select('status', DB::raw('count(*) as count'))
            ->groupBy('status')
            ->get()
            ->pluck('count', 'status')
            ->toArray();

        // 전체 참여자 수
        $totalParticipants = array_sum($userStats);

        // 상태별 참여자 수
        $waiting = $userStats[UserEventMissionStatus::STATUS_WAITING] ?? 0;
        $started = $userStats[UserEventMissionStatus::STATUS_STARTED] ?? 0;
        $success = $userStats[UserEventMissionStatus::STATUS_SUCCESS] ?? 0;
        $failed = $userStats[UserEventMissionStatus::STATUS_FAILED] ?? 0;
        $completed = $userStats[UserEventMissionStatus::STATUS_COMPLETED] ?? 0;

        // 최근 참여 사용자 쿼리 빌더
        $recentUsersQuery = UserEventMissionStatus::where('event_mission_type', 'attendance')
            ->with('user');

        // 상태 필터 적용
        if ($request->has('status') && $request->status !== 'all') {
            $recentUsersQuery->where('status', $request->status);
        }

        // 검색어 필터 적용
        if ($request->has('search') && !empty($request->search)) {
            $recentUsersQuery->whereHas('user', function($query) use ($request) {
                $query->where('name', 'like', '%' . $request->search . '%')
                      ->orWhere('nickname', 'like', '%' . $request->search . '%');
            });
        }

        // 정렬 및 페이지네이션
        $recentUsers = $recentUsersQuery->orderBy('created_at', 'desc')
            ->paginate(10)
            ->withQueryString();

        // 각 사용자의 미션 수행 횟수와 최근 수행일을 조회
        $userMissionStats = [];
        foreach ($recentUsers as $eventStatus) {
            if ($eventStatus->user_id) {
                $missionStats = Mission::where('user_id', $eventStatus->user_id)
                    ->select(
                        DB::raw('COUNT(*) as mission_count'),
                        DB::raw('MAX(completed_at) as last_mission_date')
                    )
                    ->where('is_completed', true)
                    ->first();

                $latestAttendanceMission = AttendanceMission::where('user_id', $eventStatus->user_id)
                    ->whereNotNull('date')
                    ->orderBy('date', 'desc')
                    ->first()->level ?? 1;

                $userMissionStats[$eventStatus->user_id] = [
                    'mission_count' => $missionStats->mission_count ?? 0,
                    'last_mission_date' => $missionStats->last_mission_date,
                    'latest_mission' => $latestAttendanceMission
                ];
            }
        }

        // 미션 참여 횟수 통계 계산 (실패자 제외)
        $userIds = UserEventMissionStatus::where('event_mission_type', 'attendance')
            ->whereNotIn('status', [UserEventMissionStatus::STATUS_FAILED])
            ->pluck('user_id')
            ->toArray();

        // 각 사용자의 미션 참여 횟수를 계산
        $missionParticipationCounts = [];
        foreach ($userIds as $userId) {
            $missionCount = Mission::where('user_id', $userId)
                ->where('is_completed', true)
                ->count();

            $missionParticipationCounts[] = $missionCount;
        }

        // 미션 참여 횟수 분류에 따른 통계
        $missionStats = [
            'zero' => 0,              // 0회
            'low' => 0,               // 1~99회
            'medium' => 0,            // 100~499회
            'high' => 0,              // 500~999회
            'very_high' => 0          // 1000회 이상
        ];

        foreach ($missionParticipationCounts as $count) {
            if ($count == 0) {
                $missionStats['zero']++;
            } elseif ($count < 100) {
                $missionStats['low']++;
            } elseif ($count < 500) {
                $missionStats['medium']++;
            } elseif ($count < 1000) {
                $missionStats['high']++;
            } else {
                $missionStats['very_high']++;
            }
        }

        // 전체 참여자 수 (실패자 제외)
        $totalNonFailedParticipants = count($userIds);

        // 각 그룹의 비율 계산
        $missionStatsPercentage = [
            'zero' => $totalNonFailedParticipants > 0 ? round(($missionStats['zero'] / $totalNonFailedParticipants) * 100, 1) : 0,
            'low' => $totalNonFailedParticipants > 0 ? round(($missionStats['low'] / $totalNonFailedParticipants) * 100, 1) : 0,
            'medium' => $totalNonFailedParticipants > 0 ? round(($missionStats['medium'] / $totalNonFailedParticipants) * 100, 1) : 0,
            'high' => $totalNonFailedParticipants > 0 ? round(($missionStats['high'] / $totalNonFailedParticipants) * 100, 1) : 0,
            'very_high' => $totalNonFailedParticipants > 0 ? round(($missionStats['very_high'] / $totalNonFailedParticipants) * 100, 1) : 0
        ];

        return view('attendance.statistics.recent-participants', compact(
            'totalParticipants',
            'waiting',
            'started',
            'success',
            'failed',
            'completed',
            'recentUsers',
            'userMissionStats',
            'missionStats',
            'missionStatsPercentage',
            'totalNonFailedParticipants'
        ));
    }

    /**
     * 차트 데이터를 JSON 형식으로 반환합니다.
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function getChartData()
    {
        // 상태별 참여자 통계
        $statusStats = UserEventMissionStatus::where('event_mission_type', 'attendance')
            ->select('status', DB::raw('count(*) as count'))
            ->groupBy('status')
            ->get();

        // 레벨별 성공률 데이터
        $levelStats = AttendanceMission::select(
                'level',
                DB::raw('count(*) as total'),
                DB::raw('SUM(CASE WHEN status = "success" THEN 1 ELSE 0 END) as success_count')
            )
            ->groupBy('level')
            ->orderBy('level')
            ->get()
            ->map(function ($item) {
                $successRate = $item->total > 0 ? round(($item->success_count / $item->total) * 100, 1) : 0;
                return [
                    'level' => $item->level,
                    'total' => $item->total,
                    'success_count' => $item->success_count,
                    'success_rate' => $successRate
                ];
            });

        // 일별 참여자 통계 (최근 14일)
        $dailyStats = UserEventMissionStatus::where('event_mission_type', 'attendance')
            ->select(DB::raw('DATE(created_at) as date'), DB::raw('count(*) as count'))
            ->where('created_at', '>=', now()->subDays(14))
            ->groupBy('date')
            ->orderBy('date')
            ->get();

        return response()->json([
            'statusStats' => $statusStats,
            'levelStats' => $levelStats,
            'dailyStats' => $dailyStats
        ]);
    }

    /**
     * 특정 사용자의 출석체크 이벤트 현황을 표시합니다.
     *
     * @param int $userId
     * @return \Illuminate\View\View
     */
    public function userDetails(int $userId): View
    {
        $user = User::findOrFail($userId);

        // 사용자의 출석체크 이벤트 상태
        $eventStatus = UserEventMissionStatus::where('user_id', $userId)
            ->where('event_mission_type', 'attendance')
            ->orderBy('created_at', 'desc')
            ->first();

        // 사용자의 미션 현황
        $missions = AttendanceMission::where('user_id', $userId)
            ->orderBy('level')
            ->paginate(6);

        // 사용자의 타임라인에 표시할 미션 목록
        $timelineMissions = AttendanceMission::where('user_id', $userId)
            ->whereNotNull('date')
            ->orderBy('date', 'desc')
            ->paginate(5, ['*'], 'timeline_page');

        $participants = AttendanceMission::where('user_id', $userId)
            ->whereNotNull('date')
            ->get();

        $latestMission = AttendanceMission::where('user_id', $userId)
            ->whereNotNull('date')
            ->orderBy('date', 'desc')
            ->first()->level ?? 1;

        // 사용자의 전체 미션 수행 통계
        $missionStats = Mission::where('user_id', $userId)
            ->select(
                DB::raw('COUNT(*) as total_missions'),
                DB::raw('SUM(CASE WHEN is_completed = 1 THEN 1 ELSE 0 END) as completed_missions'),
                DB::raw('MAX(completed_at) as last_mission_date')
            )
            ->first();

        // 총 획득 포인트
        $totalPoints = $missions->where('status', 'success')->sum('points');

        return view('attendance.statistics.user-details', compact(
            'user',
            'eventStatus',
            'participants',
            'missions',
            'timelineMissions',
            'totalPoints',
            'latestMission',
            'missionStats'
        ));
    }

    /**
     * 출석체크 이벤트의 상세 통계를 표시합니다.
     *
     * @param int $eventId
     * @return \Illuminate\View\View
     */
    public function eventDetails(Request $request, int $eventId = 1): View
    {
        // 이벤트 정보 (실제로는 DB에서 가져오겠지만, 현재는 목업 데이터 사용)
        $event = (object)[
            'id' => $eventId,
            'title' => '출석체크 이벤트 #' . $eventId,
            'start_date' => now()->subDays(30)->format('Y-m-d'),
            'end_date' => now()->addDays(30)->format('Y-m-d'),
            'is_active' => true
        ];

        // 이벤트 참여자 통계
        $statusCounts = UserEventMissionStatus::where('event_mission_type', 'attendance')
            ->select('status', DB::raw('count(*) as count'))
            ->groupBy('status')
            ->get()
            ->pluck('count', 'status')
            ->toArray();

        // 전체 참여자 수
        $totalParticipants = array_sum($statusCounts);

        // 완료율 계산 (성공 + 완료 상태)
        $successCount = ($statusCounts[UserEventMissionStatus::STATUS_SUCCESS] ?? 0);
        $completedCount = ($statusCounts[UserEventMissionStatus::STATUS_COMPLETED] ?? 0);
        $completionRate = $totalParticipants > 0 ? (($successCount + $completedCount) / $totalParticipants) * 100 : 0;

        // 평균 참여 기간 (일)
        $averageDuration = 7.5; // 실제로는 계산해야 함

        // 총 지급 포인트
        $totalPoints = AttendanceMission::where('status', 'success')->sum('points');

        // 레벨별 완료율
        $levelCompletionRates = [
            1 => ['total' => 100, 'completed' => 85, 'rate' => 85.0],
            2 => ['total' => 80, 'completed' => 60, 'rate' => 75.0],
            3 => ['total' => 60, 'completed' => 40, 'rate' => 66.7],
            4 => ['total' => 40, 'completed' => 20, 'rate' => 50.0],
            5 => ['total' => 20, 'completed' => 5, 'rate' => 25.0]
        ];

        // 일별 참여자 통계
        $dailyStats = collect([
            ['date' => '08/01', 'count' => 15],
            ['date' => '08/02', 'count' => 22],
            ['date' => '08/03', 'count' => 18],
            ['date' => '08/04', 'count' => 25],
            ['date' => '08/05', 'count' => 30],
            ['date' => '08/06', 'count' => 28],
            ['date' => '08/07', 'count' => 35]
        ]);

        // 참여자 목록 데이터 생성
        $participantsCollection = collect();
        for ($i = 1; $i <= 20; $i++) {
            $participantsCollection->push((object)[
                'id' => $i,
                'user' => (object)[
                    'id' => $i,
                    'name' => '사용자 ' . $i
                ],
                'user_id' => $i,
                'status' => collect(['waiting', 'started', 'success', 'failed', 'completed'])->random(),
                'start_date' => now()->subDays(rand(5, 25))->format('Y-m-d'),
                'end_date' => rand(0, 1) ? now()->subDays(rand(1, 5))->format('Y-m-d') : null,
                'points' => rand(100, 5000) * 10
            ]);
        }

        // 필터링 적용
        if ($request->has('status') && !empty($request->status)) {
            $participantsCollection = $participantsCollection->filter(function ($item) use ($request) {
                return $item->status === $request->status;
            });
        }

        if ($request->has('search') && !empty($request->search)) {
            $search = strtolower($request->search);
            $participantsCollection = $participantsCollection->filter(function ($item) use ($search) {
                return str_contains(strtolower($item->user->name), $search);
            });
        }

        // 각 사용자의 미션 수행 횟수와 최근 수행일 (데모 데이터)
        $userMissionStats = [];
        foreach ($participantsCollection as $participant) {
            $userMissionStats[$participant->user_id] = [
                'mission_count' => rand(1, 50),
                'last_mission_date' => now()->subDays(rand(0, 30))->format('Y-m-d H:i:s')
            ];
        }

        // 페이지네이션 생성
        $participants = new \Illuminate\Pagination\LengthAwarePaginator(
            $participantsCollection,
            $participantsCollection->count(), // 전체 아이템 수는 필터링 후 컬렉션 크기
            20, // 페이지당 아이템 수
            $request->input('page', 1), // 현재 페이지
            [
                'path' => route('attendance-statistics.event-details', $eventId),
                'query' => $request->query()
            ]
        );

        return view('attendance.statistics.event-details', compact(
            'event',
            'totalParticipants',
            'completionRate',
            'averageDuration',
            'totalPoints',
            'statusCounts',
            'levelCompletionRates',
            'dailyStats',
            'participants',
            'userMissionStats'
        ));
    }

    /**
     * 실패한 참여자 목록을 표시합니다.
     *
     * @param Request $request
     * @return \Illuminate\View\View
     */
    public function failedUsers(Request $request): View
    {
        // 상태별 참여자 수 통계
        $userStats = UserEventMissionStatus::where('event_mission_type', 'attendance')
            ->select('status', DB::raw('count(*) as count'))
            ->groupBy('status')
            ->get()
            ->pluck('count', 'status')
            ->toArray();

        // 전체 참여자 수
        $totalParticipants = array_sum($userStats);

        // 상태별 참여자 수
        $failed = $userStats[UserEventMissionStatus::STATUS_FAILED] ?? 0;
        $failRate = $totalParticipants > 0 ? round(($failed / $totalParticipants) * 100, 1) : 0;

        // 실패한 참여자 쿼리 빌더
        $failedUsersQuery = UserEventMissionStatus::where('event_mission_type', 'attendance')
            ->where('status', UserEventMissionStatus::STATUS_FAILED)
            ->with('user');

        // 필터링 - 미션 참여 횟수 필터
        $missionCount = $request->input('mission_count', 'all');
        $missionCountQuery = null;

        if ($missionCount !== 'all') {
            switch ($missionCount) {
                case '0':
                    $missionCountQuery = ['count_min' => 0, 'count_max' => 0];
                    break;
                case '1-99':
                    $missionCountQuery = ['count_min' => 1, 'count_max' => 99];
                    break;
                case '100-499':
                    $missionCountQuery = ['count_min' => 100, 'count_max' => 499];
                    break;
                case '500-999':
                    $missionCountQuery = ['count_min' => 500, 'count_max' => 999];
                    break;
                case '1000+':
                    $missionCountQuery = ['count_min' => 1000, 'count_max' => null];
                    break;
            }
        }

        // 검색어 필터 적용
        if ($request->has('search') && !empty($request->search)) {
            $failedUsersQuery->whereHas('user', function($query) use ($request) {
                $query->where('name', 'like', '%' . $request->search . '%')
                      ->orWhere('nickname', 'like', '%' . $request->search . '%');
            });
        }

        // 정렬 및 페이지네이션
        $failedUsers = $failedUsersQuery->orderBy('created_at', 'desc')
            ->paginate(15)
            ->withQueryString();

        // 페이지네이션된 결과에 대한 미션 통계
        $userMissionStats = [];
        foreach ($failedUsers as $eventStatus) {
            if ($eventStatus->user_id) {
                $missionStats = Mission::where('user_id', $eventStatus->user_id)
                    ->where('is_completed', 1)
                    ->select(
                        DB::raw('COUNT(*) as mission_count'),
                        DB::raw('SUM(CASE WHEN is_completed = 1 THEN 1 ELSE 0 END) as completed_missions'),
                        DB::raw('MAX(completed_at) as last_mission_date')
                    )
                    ->first();

                $latestAttendanceMission = AttendanceMission::where('user_id', $eventStatus->user_id)
                    ->whereNotNull('date')
                    ->orderBy('date', 'desc')
                    ->first()->level ?? 1;

                $missionCount = $missionStats->mission_count ?? 0;

                // 미션 참여 횟수에 따라 분류
                if ($missionCount == 0) {
                    $missionCountGroup = '0';
                } elseif ($missionCount < 100) {
                    $missionCountGroup = '1-99';
                } elseif ($missionCount < 500) {
                    $missionCountGroup = '100-499';
                } elseif ($missionCount < 1000) {
                    $missionCountGroup = '500-999';
                } else {
                    $missionCountGroup = '1000+';
                }

                $userMissionStats[$eventStatus->user_id] = [
                    'mission_count' => $missionCount,
                    'completed_missions' => $missionStats->completed_missions ?? 0,
                    'last_mission_date' => $missionStats->last_mission_date,
                    'latest_mission' => $latestAttendanceMission,
                    'mission_count_group' => $missionCountGroup
                ];
            }
        }

        // ==================================================================================
        // 전체 실패 사용자에 대한 미션 참여 횟수 통계 계산 (페이지네이션 무관)
        // ==================================================================================
        $allFailedUsersQuery = UserEventMissionStatus::where('event_mission_type', 'attendance')
            ->where('status', UserEventMissionStatus::STATUS_FAILED)
            ->select('user_id')
            ->get();

        $missionCountGroups = [
            '0' => 0,
            '1-99' => 0,
            '100-499' => 0,
            '500-999' => 0,
            '1000+' => 0
        ];

        // 모든 실패 사용자에 대한 미션 통계 계산
        foreach ($allFailedUsersQuery as $failedUser) {
            if ($failedUser->user_id) {
                $userMissionCount = Mission::where('user_id', $failedUser->user_id)
                    ->where('is_completed', 1)
                    ->count();

                // 미션 참여 횟수에 따라 분류
                if ($userMissionCount == 0) {
                    $missionCountGroups['0']++;
                } elseif ($userMissionCount < 100) {
                    $missionCountGroups['1-99']++;
                } elseif ($userMissionCount < 500) {
                    $missionCountGroups['100-499']++;
                } elseif ($userMissionCount < 1000) {
                    $missionCountGroups['500-999']++;
                } else {
                    $missionCountGroups['1000+']++;
                }
            }
        }

        // 미션 참여 횟수별 비율 계산
        $totalFailedUsers = array_sum($missionCountGroups);
        $missionCountPercentages = [];
        foreach ($missionCountGroups as $group => $count) {
            $missionCountPercentages[$group] = $totalFailedUsers > 0 ? round(($count / $totalFailedUsers) * 100, 1) : 0;
        }

        // 필터링된 사용자가 있는 경우에만 새 페이지네이션 생성
        $filteredUsers = [];
        if ($missionCountQuery) {
            foreach ($allFailedUsersQuery as $failedUser) {
                if ($failedUser->user_id) {
                    $userMissionCount = Mission::where('user_id', $failedUser->user_id)
                        ->where('is_completed', 1)
                        ->count();

                    $countMin = $missionCountQuery['count_min'];
                    $countMax = $missionCountQuery['count_max'];

                    if ($countMax === null) {
                        // 1000+ 케이스
                        if ($userMissionCount >= $countMin) {
                            $filteredUsers[] = $failedUser->user_id;
                        }
                    } else {
                        // 그 외 케이스
                        if ($userMissionCount >= $countMin && $userMissionCount <= $countMax) {
                            $filteredUsers[] = $failedUser->user_id;
                        }
                    }
                }
            }

            // 필터링된 사용자 ID 목록으로 쿼리 재구성
            if (!empty($filteredUsers)) {
                $failedUsersQuery = UserEventMissionStatus::where('event_mission_type', 'attendance')
                    ->where('status', UserEventMissionStatus::STATUS_FAILED)
                    ->whereIn('user_id', $filteredUsers)
                    ->with('user');

                if ($request->has('search') && !empty($request->search)) {
                    $failedUsersQuery->whereHas('user', function($query) use ($request) {
                        $query->where('name', 'like', '%' . $request->search . '%')
                              ->orWhere('nickname', 'like', '%' . $request->search . '%');
                    });
                }

                $failedUsers = $failedUsersQuery->orderBy('created_at', 'desc')
                    ->paginate(15)
                    ->withQueryString();

                // 페이지네이션된 결과에 대한 미션 통계 다시 계산
                $userMissionStats = [];
                foreach ($failedUsers as $eventStatus) {
                    if ($eventStatus->user_id) {
                        $missionStats = Mission::where('user_id', $eventStatus->user_id)
                            ->where('is_completed', 1)
                            ->select(
                                DB::raw('COUNT(*) as mission_count'),
                                DB::raw('SUM(CASE WHEN is_completed = 1 THEN 1 ELSE 0 END) as completed_missions'),
                                DB::raw('MAX(completed_at) as last_mission_date')
                            )
                            ->first();

                        $latestAttendanceMission = AttendanceMission::where('user_id', $eventStatus->user_id)
                            ->whereNotNull('date')
                            ->orderBy('date', 'desc')
                            ->first()->level ?? 1;

                        $missionCount = $missionStats->mission_count ?? 0;

                        // 미션 참여 횟수에 따라 분류
                        if ($missionCount == 0) {
                            $missionCountGroup = '0';
                        } elseif ($missionCount < 100) {
                            $missionCountGroup = '1-99';
                        } elseif ($missionCount < 500) {
                            $missionCountGroup = '100-499';
                        } elseif ($missionCount < 1000) {
                            $missionCountGroup = '500-999';
                        } else {
                            $missionCountGroup = '1000+';
                        }

                        $userMissionStats[$eventStatus->user_id] = [
                            'mission_count' => $missionCount,
                            'completed_missions' => $missionStats->completed_missions ?? 0,
                            'last_mission_date' => $missionStats->last_mission_date,
                            'latest_mission' => $latestAttendanceMission,
                            'mission_count_group' => $missionCountGroup
                        ];
                    }
                }
            }
        }

        return view('attendance.statistics.failed-users', compact(
            'totalParticipants',
            'failed',
            'failRate',
            'failedUsers',
            'userMissionStats',
            'missionCountGroups',
            'missionCountPercentages',
            'missionCount'
        ));
    }

    /**
     * 실패한 참여자 중 미션 참여 횟수가 0회인 사용자 목록을 표시합니다.
     *
     * @param Request $request
     * @return \Illuminate\View\View
     */
    public function failedUsersWithZeroMissions(Request $request): View
    {
        $request->merge(['mission_count' => '0']);
        return $this->failedUsers($request);
    }

    /**
     * 실패한 참여자 중 미션 참여 횟수가 1-99회인 사용자 목록을 표시합니다.
     *
     * @param Request $request
     * @return \Illuminate\View\View
     */
    public function failedUsersWithLowMissions(Request $request): View
    {
        $request->merge(['mission_count' => '1-99']);
        return $this->failedUsers($request);
    }

    /**
     * 실패한 참여자 중 미션 참여 횟수가 100-499회인 사용자 목록을 표시합니다.
     *
     * @param Request $request
     * @return \Illuminate\View\View
     */
    public function failedUsersWithMediumMissions(Request $request): View
    {
        $request->merge(['mission_count' => '100-499']);
        return $this->failedUsers($request);
    }

    /**
     * 실패한 참여자 중 미션 참여 횟수가 500-999회인 사용자 목록을 표시합니다.
     *
     * @param Request $request
     * @return \Illuminate\View\View
     */
    public function failedUsersWithHighMissions(Request $request): View
    {
        $request->merge(['mission_count' => '500-999']);
        return $this->failedUsers($request);
    }

    /**
     * 실패한 참여자 중 미션 참여 횟수가 1000회 이상인 사용자 목록을 표시합니다.
     *
     * @param Request $request
     * @return \Illuminate\View\View
     */
    public function failedUsersWithVeryHighMissions(Request $request): View
    {
        $request->merge(['mission_count' => '1000+']);
        return $this->failedUsers($request);
    }
}

