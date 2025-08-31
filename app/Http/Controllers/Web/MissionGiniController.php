<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use function App\Http\Controllers\view;

class MissionGiniController extends Controller
{
    /**
     * 미션 수행 지니계수 통계 페이지
     */
    public function index(Request $request)
    {
        // 날짜 설정 (기본값: 오늘)
        $selectedDate = $request->get('date', date('Y-m-d'));

        // 최소 미션 수행 횟수 설정 (10회 이상으로 고정)
        $minMissions = 10;

        // 해당 날짜의 미션 데이터 계산
        $giniData = $this->calculateGiniData($selectedDate, $minMissions);

        // 데이터가 있는 최근 날짜 목록 가져오기 (최대 7일)
        $availableDates = $this->getAvailableDates(7);

        return view('mission-gini.index', array_merge([
            'selectedDate' => $selectedDate,
            'minMissions' => $minMissions,
            'availableDates' => $availableDates,
        ], $giniData));
    }

    /**
     * 지니계수와 관련 데이터 계산
     *
     * @param string $date 날짜
     * @param int $minMissions 최소 미션 수행 횟수
     * @return array 지니계수 관련 데이터
     */
    protected function calculateGiniData($date, $minMissions = 10)
    {
        // 날짜별 유저 미션 수행 데이터 조회 (10회 이상 미션을 수행한 유저만 가져옴)
        $usersWithMissions = DB::table('users')
            ->leftJoin(DB::raw("(
                SELECT user_id, COUNT(*) as mission_count
                FROM missions
                WHERE DATE(completed_at) = '{$date}' AND is_completed = 1
                GROUP BY user_id
                HAVING COUNT(*) >= {$minMissions}
            ) as m"), 'users.id', '=', 'm.user_id')
            ->select('users.id', 'users.name', DB::raw('COALESCE(m.mission_count, 0) as mission_count'))
            ->whereNotNull('m.mission_count')
            ->get();

        // 기본 통계 데이터 계산
        $totalUsers = DB::table('users')->count();

        // 해당 날짜에 활동한 유저 수 (1회 이상 미션 수행)
        $activeUsers = DB::table('missions')
            ->where('is_completed', 1)
            ->whereRaw("DATE(completed_at) = '{$date}'")
            ->distinct('user_id')
            ->count('user_id');

        // 10회 이상 미션을 수행한 유저 수
        $activeHighUsers = $usersWithMissions->count();

        // 해당 날짜에 완료된 전체 미션 수
        $totalMissions = DB::table('missions')
            ->where('is_completed', 1)
            ->whereRaw("DATE(completed_at) = '{$date}'")
            ->count();

        // 10회 이상 유저들의 총 미션 수행 횟수
        $highUsersMissionTotal = $usersWithMissions->sum('mission_count');

        // 10회 이상 미션 수행 유저가 없는 경우 기본값 반환
        if ($activeHighUsers == 0) {
            return [
                'totalUsers' => $totalUsers,
                'activeUsers' => $activeUsers,
                'activeHighUsers' => 0,
                'totalMissions' => $totalMissions,
                'highUsersMissionTotal' => 0,
                'giniCoefficient' => 0,
                'lorenzCurveData' => [],
                'perfectEqualityData' => []
            ];
        }

        // 미션 수행 횟수 기준 내림차순 정렬 (미션 많이 한 순서대로)
        $sortedUsers = $usersWithMissions->sortByDesc('mission_count')->values();

        // 로렌츠 곡선 데이터 계산
        $lorenzData = $this->calculateLorenzCurve($sortedUsers);

        // 결과 데이터 반환
        return [
            'totalUsers' => $totalUsers,
            'activeUsers' => $activeUsers,
            'activeHighUsers' => $activeHighUsers,
            'totalMissions' => $totalMissions,
            'highUsersMissionTotal' => $highUsersMissionTotal,
            'giniCoefficient' => $lorenzData['giniCoefficient'],
            'lorenzCurveData' => $lorenzData['lorenzCurveData'],
            'perfectEqualityData' => $lorenzData['perfectEqualityData']
        ];
    }

    /**
     * 로렌츠 곡선 데이터와 지니계수 계산
     *
     * @param \Illuminate\Support\Collection $users 사용자 데이터 (mission_count 기준 내림차순 정렬)
     * @return array 로렌츠 곡선 데이터와 지니계수
     */
    protected function calculateLorenzCurve($users)
    {
        $totalUsers = $users->count();
        $totalMissions = $users->sum('mission_count');

        if ($totalUsers == 0 || $totalMissions == 0) {
            return [
                'giniCoefficient' => 0,
                'lorenzCurveData' => [],
                'perfectEqualityData' => []
            ];
        }

        // 로렌츠 곡선 데이터 초기화
        $lorenzCurveData = [];
        $perfectEqualityData = [];

        // 지니계수 계산을 위한 변수
        $areaBetweenCurves = 0;

        // 시작점 추가 (0,0)
        $lorenzCurveData[] = ['population_share' => 0, 'mission_share' => 0];
        $perfectEqualityData[] = ['population_share' => 0, 'mission_share' => 0];

        $cumulativeUsers = 0;
        $cumulativeMissions = 0;

        // 각 사용자별 데이터 포인트 계산 (내림차순 정렬됨 - 미션 많이 한 순)
        foreach ($users as $user) {
            $cumulativeUsers++;
            $cumulativeMissions += $user->mission_count;

            $populationShare = ($cumulativeUsers / $totalUsers) * 100;
            $missionShare = ($cumulativeMissions / $totalMissions) * 100;

            // 현재 지점에서의 로렌츠 곡선 데이터
            $lorenzCurveData[] = [
                'population_share' => $populationShare,
                'mission_share' => $missionShare
            ];

            // 완전 평등선 데이터
            $perfectEqualityData[] = [
                'population_share' => $populationShare,
                'mission_share' => $populationShare
            ];

            // 지니계수 계산을 위한 영역 계산
            $currentPopulationPct = $cumulativeUsers / $totalUsers;
            $currentMissionPct = $cumulativeMissions / $totalMissions;
            $areaBetweenCurves += ($currentPopulationPct - $currentMissionPct) * (1 / $totalUsers);
        }

        // 지니계수 계산
        $giniCoefficient = $areaBetweenCurves;

        // 소수점 4자리까지 표현
        $giniCoefficient = number_format($giniCoefficient, 4);

        return [
            'giniCoefficient' => $giniCoefficient,
            'lorenzCurveData' => $lorenzCurveData,
            'perfectEqualityData' => $perfectEqualityData
        ];
    }

    /**
     * 데이터가 있는 최근 날짜 목록 조회
     *
     * @param int $limit 최대 날짜 수
     * @return array 날짜 목록
     */
    protected function getAvailableDates($limit = 7)
    {
        return DB::table('missions')
            ->select(DB::raw('DATE(completed_at) as date'))
            ->where('is_completed', 1)
            ->groupBy(DB::raw('DATE(completed_at)'))
            ->orderBy('date', 'desc')
            ->limit($limit)
            ->pluck('date')
            ->all();
    }
}
