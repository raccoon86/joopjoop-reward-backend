@extends('layouts.app')

@section('content')
<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-12">
            <div class="card">
                <div class="card-header">
                    <div class="d-flex justify-content-between align-items-center">
                        <h3>미션 통계 대시보드</h3>
                        <div class="d-flex">
                            <form method="GET" action="{{ route('mission-statistics.index') }}" class="d-flex me-2">
                                <input type="date" name="date" value="{{ $date }}" class="form-control me-2">
                                <button type="submit" class="btn btn-primary">조회</button>
                            </form>
                            <a href="{{ route('mission-statistics.data') }}?date={{ $date }}" class="btn btn-secondary" target="_blank">JSON 데이터 보기</a>
                        </div>
                    </div>
                </div>

                <div class="card-body">
                    <div class="row mb-4">
                        <div class="col-md-4">
                            <div class="card bg-light">
                                <div class="card-body text-center">
                                    <h5 class="card-title">총 미션 수</h5>
                                    <h2 class="card-text">{{ number_format($statistics['summary']['total_missions']) }}</h2>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="card bg-light">
                                <div class="card-body text-center">
                                    <h5 class="card-title">완료된 미션 수</h5>
                                    <h2 class="card-text">{{ number_format($statistics['summary']['completed_missions']) }}</h2>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="card bg-light">
                                <div class="card-body text-center">
                                    <h5 class="card-title">완료율</h5>
                                    <h2 class="card-text">{{ $statistics['summary']['completion_rate'] }}%</h2>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- 미션 타입별 통계 -->
                    <div class="row mb-4">
                        <div class="col-md-12">
                            <div class="card">
                                <div class="card-header">
                                    <h5>미션 타입별 통계</h5>
                                </div>
                                <div class="card-body">
                                    <div class="table-responsive">
                                        <table class="table table-striped">
                                            <thead>
                                                <tr>
                                                    <th>미션 타입</th>
                                                    <th>총 미션 수</th>
                                                    <th>완료된 미션 수</th>
                                                    <th>완료율</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @foreach($statistics['mission_type_stats'] as $missionTypeStat)
                                                <tr>
                                                    <td>{{ $missionTypeStat['mission_type_name'] }}</td>
                                                    <td>{{ number_format($missionTypeStat['total_count']) }}</td>
                                                    <td>{{ number_format($missionTypeStat['completed_count']) }}</td>
                                                    <td>{{ $missionTypeStat['completion_rate'] }}%</td>
                                                </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- 사용자별 통계 및 IP별 통계 -->
                    <div class="row mb-4">
                        <div class="col-md-6">
                            <div class="card">
                                <div class="card-header">
                                    <h5>사용자별 미션 수행 통계</h5>
                                </div>
                                <div class="card-body">
                                    <div class="table-responsive" style="max-height: 300px; overflow-y: auto;">
                                        <table class="table table-striped">
                                            <thead>
                                                <tr>
                                                    <th>사용자 ID</th>
                                                    <th>사용자 이름</th>
                                                    <th>완료한 미션 수</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @foreach($statistics['user_stats'] as $userStat)
                                                <tr>
                                                    <td>{{ $userStat['user_id'] }}</td>
                                                    <td>{{ $userStat['user_name'] }}</td>
                                                    <td>{{ number_format($userStat['completed_count']) }}</td>
                                                </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="card">
                                <div class="card-header">
                                    <h5>IP별 미션 수행 통계</h5>
                                </div>
                                <div class="card-body">
                                    <div class="table-responsive" style="max-height: 300px; overflow-y: auto;">
                                        <table class="table table-striped">
                                            <thead>
                                                <tr>
                                                    <th>IP 주소</th>
                                                    <th>완료한 미션 수</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @foreach($statistics['ip_stats'] as $ipStat)
                                                <tr>
                                                    <td>{{ $ipStat['user_ip'] }}</td>
                                                    <td>{{ number_format($ipStat['completed_count']) }}</td>
                                                </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- 가맹점별 통계 -->
                    <div class="row mb-4">
                        <div class="col-md-12">
                            <div class="card">
                                <div class="card-header">
                                    <h5>가맹점별 미션 수행 통계</h5>
                                </div>
                                <div class="card-body">
                                    <div class="table-responsive" style="max-height: 400px; overflow-y: auto;">
                                        <table class="table table-striped">
                                            <thead>
                                                <tr>
                                                    <th>가맹점 ID</th>
                                                    <th>가맹점 이름</th>
                                                    <th>총 미션 수</th>
                                                    <th>완료된 미션 수</th>
                                                    <th>완료율</th>
                                                    <th>상세 보기</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @foreach($statistics['shop_stats'] as $shopStat)
                                                <tr>
                                                    <td>{{ $shopStat['shop_id'] }}</td>
                                                    <td>{{ $shopStat['shop_name'] }}</td>
                                                    <td>{{ number_format($shopStat['total_count']) }}</td>
                                                    <td>{{ number_format($shopStat['completed_count']) }}</td>
                                                    <td>{{ $shopStat['completion_rate'] }}%</td>
                                                    <td>
                                                        <a href="{{ route('mission-statistics.shop', ['shopId' => $shopStat['shop_id'], 'date' => $date]) }}" class="btn btn-sm btn-primary">상세 보기</a>
                                                    </td>
                                                </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- 키워드별 통계 -->
                    <div class="row mb-4">
                        <div class="col-md-12">
                            <div class="card">
                                <div class="card-header">
                                    <h5>키워드별 미션 수행 통계</h5>
                                </div>
                                <div class="card-body">
                                    <div class="table-responsive">
                                        <table class="table table-striped">
                                            <thead>
                                                <tr>
                                                    <th>키워드</th>
                                                    <th>총 미션 수</th>
                                                    <th>완료된 미션 수</th>
                                                    <th>완료율</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @foreach($statistics['keyword_stats'] as $keywordStat)
                                                <tr>
                                                    <td>{{ $keywordStat['keyword'] }}</td>
                                                    <td>{{ number_format($keywordStat['total_count']) }}</td>
                                                    <td>{{ number_format($keywordStat['completed_count']) }}</td>
                                                    <td>{{ $keywordStat['completion_rate'] }}%</td>
                                                </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- 시간대별 통계 -->
                    <div class="row mb-4">
                        <div class="col-md-12">
                            <div class="card">
                                <div class="card-header">
                                    <h5>시간대별 미션 완료 통계</h5>
                                </div>
                                <div class="card-body">
                                    <div class="table-responsive">
                                        <table class="table table-striped">
                                            <thead>
                                                <tr>
                                                    <th>시간대</th>
                                                    <th>완료된 미션 수</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @foreach($statistics['hourly_stats'] as $hourlyStat)
                                                <tr>
                                                    <td>{{ $hourlyStat['time_range'] }}</td>
                                                    <td>{{ number_format($hourlyStat['completed_count']) }}</td>
                                                </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- 최근 완료된 미션 목록 -->
                    <div class="row mb-4">
                        <div class="col-md-12">
                            <div class="card">
                                <div class="card-header">
                                    <h5>최근 완료된 미션 목록</h5>
                                </div>
                                <div class="card-body">
                                    <div class="table-responsive">
                                        <table class="table table-striped">
                                            <thead>
                                                <tr>
                                                    <th>미션 ID</th>
                                                    <th>사용자</th>
                                                    <th>IP 주소</th>
                                                    <th>가맹점</th>
                                                    <th>미션 타입</th>
                                                    <th>키워드</th>
                                                    <th>완료 시간</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @foreach($statistics['recent_completed_missions'] as $mission)
                                                <tr>
                                                    <td>{{ $mission['mission_id'] }}</td>
                                                    <td>{{ $mission['user_name'] }} ({{ $mission['user_id'] }})</td>
                                                    <td>{{ $mission['user_ip'] }}</td>
                                                    <td>{{ $mission['shop_name'] }} ({{ $mission['shop_id'] }})</td>
                                                    <td>{{ $mission['mission_type'] }}</td>
                                                    <td>{{ $mission['keyword'] }}</td>
                                                    <td>{{ $mission['completed_at'] }}</td>
                                                </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- 일별 미션 수행 추이 -->
                    <div class="row mb-4">
                        <div class="col-md-12">
                            <div class="card">
                                <div class="card-header">
                                    <h5>일별 미션 수행 추이 (최근 7일)</h5>
                                </div>
                                <div class="card-body">
                                    <div class="table-responsive">
                                        <table class="table table-striped">
                                            <thead>
                                                <tr>
                                                    <th>날짜</th>
                                                    <th>총 미션 수</th>
                                                    <th>완료된 미션 수</th>
                                                    <th>완료율</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @foreach($statistics['daily_stats'] as $dailyStat)
                                                <tr>
                                                    <td>{{ $dailyStat['date'] }}</td>
                                                    <td>{{ number_format($dailyStat['total_count']) }}</td>
                                                    <td>{{ number_format($dailyStat['completed_count']) }}</td>
                                                    <td>{{ $dailyStat['completion_rate'] }}%</td>
                                                </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection 