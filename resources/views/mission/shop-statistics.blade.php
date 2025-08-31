@extends('layouts.app')

@section('content')
<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-12">
            <div class="card">
                <div class="card-header">
                    <div class="d-flex justify-content-between align-items-center">
                        <h3>가맹점 미션 통계 - {{ $shopStatistics['shop']['name'] }}</h3>
                        <div class="d-flex">
                            <form method="GET" action="{{ route('mission-statistics.shop', ['shopId' => $shopId]) }}" class="d-flex me-2">
                                <input type="date" name="date" value="{{ $date }}" class="form-control me-2">
                                <button type="submit" class="btn btn-primary">조회</button>
                            </form>
                            <a href="{{ route('mission-statistics.shop.data', ['shopId' => $shopId]) }}?date={{ $date }}" class="btn btn-secondary me-2" target="_blank">JSON 데이터 보기</a>
                            <a href="{{ route('mission-statistics.index') }}?date={{ $date }}" class="btn btn-outline-primary">전체 통계로 돌아가기</a>
                        </div>
                    </div>
                </div>

                <div class="card-body">
                    <!-- 가맹점 정보 -->
                    <div class="row mb-4">
                        <div class="col-md-12">
                            <div class="card">
                                <div class="card-header">
                                    <h5>가맹점 정보</h5>
                                </div>
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-md-6">
                                            <p><strong>가맹점 ID:</strong> {{ $shopStatistics['shop']['id'] }}</p>
                                            <p><strong>가맹점 이름:</strong> {{ $shopStatistics['shop']['name'] }}</p>
                                            <p><strong>주소:</strong> {{ $shopStatistics['shop']['address'] }}</p>
                                            <p><strong>전화번호:</strong> {{ $shopStatistics['shop']['phone_number'] }}</p>
                                        </div>
                                        <div class="col-md-6">
                                            <p><strong>계약 상태:</strong> {{ $shopStatistics['contract']['status'] }}</p>
                                            <p><strong>방문 미션 시작일:</strong> {{ $shopStatistics['contract']['visit_start_date'] ?? '아직 시작되지 않음' }}</p>
                                            <p><strong>방문 미션 종료일:</strong> {{ $shopStatistics['contract']['visit_end_date'] ?? '아직 종료되지 않음' }}</p>
                                            <p><strong>장소 미션 시작일:</strong> {{ $shopStatistics['contract']['place_start_date'] ?? '아직 시작되지 않음' }}</p>
                                            <p><strong>장소 미션 종료일:</strong> {{ $shopStatistics['contract']['place_end_date'] ?? '아직 종료되지 않음' }}</p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- 미션 요약 -->
                    <div class="row mb-4">
                        <div class="col-md-6">
                            <div class="card">
                                <div class="card-header">
                                    <h5>방문 미션 현황</h5>
                                </div>
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="card bg-light mb-3">
                                                <div class="card-body text-center">
                                                    <h5 class="card-title">계약된 미션 수</h5>
                                                    <h2 class="card-text">{{ number_format($shopStatistics['contract']['visit_mission_count']) }}</h2>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="card bg-light mb-3">
                                                <div class="card-body text-center">
                                                    <h5 class="card-title">완료된 미션 수</h5>
                                                    <h2 class="card-text">{{ number_format($shopStatistics['daily_record']['visit_mission_count']) }}</h2>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="card bg-light mb-3">
                                                <div class="card-body text-center">
                                                    <h5 class="card-title">남은 미션 수</h5>
                                                    <h2 class="card-text">{{ number_format($shopStatistics['mission_stats']['visit']['remaining']) }}</h2>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="card bg-light mb-3">
                                                <div class="card-body text-center">
                                                    <h5 class="card-title">미션 보상</h5>
                                                    <h2 class="card-text">{{ number_format($shopStatistics['contract']['visit_mission_reward']) }}원</h2>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="progress mt-3">
                                        @php
                                            $visitCompletionRate = $shopStatistics['contract']['visit_mission_count'] > 0 
                                                ? min(100, round(($shopStatistics['daily_record']['visit_mission_count'] / $shopStatistics['contract']['visit_mission_count']) * 100)) 
                                                : 0;
                                        @endphp
                                        <div class="progress-bar" role="progressbar" style="width: {{ $visitCompletionRate }}%;" aria-valuenow="{{ $visitCompletionRate }}" aria-valuemin="0" aria-valuemax="100">{{ $visitCompletionRate }}%</div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="card">
                                <div class="card-header">
                                    <h5>장소 미션 현황</h5>
                                </div>
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="card bg-light mb-3">
                                                <div class="card-body text-center">
                                                    <h5 class="card-title">계약된 미션 수</h5>
                                                    <h2 class="card-text">{{ number_format($shopStatistics['contract']['place_mission_count']) }}</h2>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="card bg-light mb-3">
                                                <div class="card-body text-center">
                                                    <h5 class="card-title">완료된 미션 수</h5>
                                                    <h2 class="card-text">{{ number_format($shopStatistics['daily_record']['place_mission_count']) }}</h2>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="card bg-light mb-3">
                                                <div class="card-body text-center">
                                                    <h5 class="card-title">남은 미션 수</h5>
                                                    <h2 class="card-text">{{ number_format($shopStatistics['mission_stats']['place']['remaining']) }}</h2>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="card bg-light mb-3">
                                                <div class="card-body text-center">
                                                    <h5 class="card-title">미션 보상</h5>
                                                    <h2 class="card-text">{{ number_format($shopStatistics['contract']['place_mission_reward']) }}원</h2>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="progress mt-3">
                                        @php
                                            $placeCompletionRate = $shopStatistics['contract']['place_mission_count'] > 0 
                                                ? min(100, round(($shopStatistics['daily_record']['place_mission_count'] / $shopStatistics['contract']['place_mission_count']) * 100)) 
                                                : 0;
                                        @endphp
                                        <div class="progress-bar" role="progressbar" style="width: {{ $placeCompletionRate }}%;" aria-valuenow="{{ $placeCompletionRate }}" aria-valuemin="0" aria-valuemax="100">{{ $placeCompletionRate }}%</div>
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
                                                @foreach($shopStatistics['keyword_stats'] as $keywordStat)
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
                                                @foreach($shopStatistics['hourly_stats'] as $hourlyStat)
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
                                                    <th>미션 타입</th>
                                                    <th>키워드</th>
                                                    <th>완료 시간</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @foreach($shopStatistics['recent_completed_missions'] as $mission)
                                                <tr>
                                                    <td>{{ $mission['mission_id'] }}</td>
                                                    <td>{{ $mission['user_name'] }} ({{ $mission['user_id'] }})</td>
                                                    <td>{{ $mission['user_ip'] }}</td>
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
                </div>
            </div>
        </div>
    </div>
</div>
@endsection 