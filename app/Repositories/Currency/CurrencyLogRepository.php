<?php

namespace App\Repositories\Currency;

use App\Models\CurrencyLog;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class CurrencyLogRepository
{
    public function create(array $data): CurrencyLog
    {
        return CurrencyLog::create($data);
    }

    public function getUserCurrencyLogs(int $userId, int $perPage = 10, int $page = 1): Collection|LengthAwarePaginator
    {
        return CurrencyLog::where('user_id', $userId)
            ->select('id', 'status', 'points', 'total_points', 'description', 'created_at', DB::raw('DATE(created_at) as date'))
            ->orderBy('created_at', 'desc')
            ->paginate($perPage, ['*'], 'page', $page);
    }

    /**
     * 사용자의 통화 로그를 날짜별로 그룹화하여 페이지네이션된 결과를 반환합니다.
     *
     * @param int $userId 사용자 ID
     * @param int $perPage 페이지당 날짜 수
     * @param int $page 현재 페이지
     * @return array 페이지네이션 정보와 날짜별 그룹화된 로그
     */
    public function getUserCurrencyLogsByDate(int $userId, int $perPage = 10, int $page = 1): array
    {
        // 사용자의 통화 로그에 있는 고유 날짜 목록을 가져옴
        $dates = CurrencyLog::where('user_id', $userId)
            ->whereIn('type', [0, 2])
            ->select(DB::raw('DISTINCT DATE(created_at) as date'))
            ->orderBy('date', 'desc')
            ->get()
            ->pluck('date')
            ->toArray();

        // 전체 날짜 수
        $totalDates = count($dates);

        // 페이지네이션 계산
        $offset = ($page - 1) * $perPage;
        $currentPageDates = array_slice($dates, $offset, $perPage);

        // 현재 페이지에 표시할 날짜들에 대한 로그 데이터 가져오기
        $logs = [];
        foreach ($currentPageDates as $date) {
            $dailyLogs = CurrencyLog::where('user_id', $userId)
                ->whereIn('type', [0, 2])
                ->whereDate('created_at', $date)
                ->select('id', 'status', 'points', 'total_points', 'description', 'created_at')
                ->orderBy('created_at', 'desc')
                ->get()
                ->map(function ($item) {
                    $item->date = date('Y-m-d', strtotime($item->created_at));
                    return $item;
                });

            $logs[] = [
                'date' => $date,
                'history' => $dailyLogs
            ];
        }

        // 페이지네이션 정보 구성
        $pagination = [
            'current_page' => $page,
            'total_pages' => ceil($totalDates / $perPage),
            'total_items' => $totalDates,
            'per_page' => $perPage
        ];

        return [
            'pagination' => $pagination,
            'data' => $logs
        ];
    }
}
