@extends('layouts.app')

@section('content')
<div class="container">
    <div class="row justify-content-center mb-4">
        <div class="col-md-12">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h3 class="mb-0" style="font-weight: 600; font-size: 22px;">출석체크 최근 참여자 목록</h3>
                    <a href="{{ route('attendance-statistics.index') }}" class="btn btn-sm btn-outline-secondary">
                        <span class="sidebar-icon" style="margin-right: 4px; font-size: 18px;">arrow_back_ios</span>
                        돌아가기
                    </a>
                </div>
                <div class="card-body">
                    <!-- 참여자 통계 요약 -->
                    <div class="row mb-4">
                        <div class="col-md-12">
                            <div style="background-color: var(--ios-gray6); border-radius: 12px; padding: 20px;">
                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <p style="color: var(--ios-gray); font-size: 14px; margin-bottom: 4px;">전체 참여자</p>
                                        <h4 style="font-weight: 600; font-size: 24px; color: var(--ios-blue); margin-bottom: 0;">{{ number_format($totalParticipants) }}명</h4>
                                    </div>
                                    <div class="col-md-8">
                                        <p style="color: var(--ios-gray); font-size: 14px; margin-bottom: 8px;">상태별 현황</p>
                                        <div class="d-flex flex-wrap">
                                            <div class="me-4 mb-2">
                                                <div style="display: flex; align-items: center;">
                                                    <div style="width: 12px; height: 12px; border-radius: 50%; background-color: var(--ios-gray); margin-right: 8px;"></div>
                                                    <span style="font-size: 14px;">대기중: {{ number_format($waiting) }}명</span>
                                                </div>
                                            </div>
                                            <div class="me-4 mb-2">
                                                <div style="display: flex; align-items: center;">
                                                    <div style="width: 12px; height: 12px; border-radius: 50%; background-color: var(--ios-orange); margin-right: 8px;"></div>
                                                    <span style="font-size: 14px;">진행중: {{ number_format($started) }}명</span>
                                                </div>
                                            </div>
                                            <div class="me-4 mb-2">
                                                <div style="display: flex; align-items: center;">
                                                    <div style="width: 12px; height: 12px; border-radius: 50%; background-color: var(--ios-green); margin-right: 8px;"></div>
                                                    <span style="font-size: 14px;">성공: {{ number_format($success) }}명</span>
                                                </div>
                                            </div>
                                            <div class="me-4 mb-2">
                                                <div style="display: flex; align-items: center;">
                                                    <div style="width: 12px; height: 12px; border-radius: 50%; background-color: var(--ios-red); margin-right: 8px;"></div>
                                                    <span style="font-size: 14px;">실패: {{ number_format($failed) }}명</span>
                                                </div>
                                            </div>
                                            <div class="mb-2">
                                                <div style="display: flex; align-items: center;">
                                                    <div style="width: 12px; height: 12px; border-radius: 50%; background-color: var(--ios-purple); margin-right: 8px;"></div>
                                                    <span style="font-size: 14px;">완료: {{ number_format($completed) }}명</span>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- 미션 참여 횟수 통계 -->
                    <div class="row justify-content-center mb-4">
                        <div class="col-md-12">
                            <div class="card">
                                <div class="card-header">
                                    <h5 class="mb-0" style="font-weight: 600; font-size: 16px;">미션 참여 횟수 통계 (실패자 제외)</h5>
                                </div>
                                <div class="card-body">
                                    <div class="mb-3">
                                        <p style="font-size: 15px; color: var(--ios-gray);">전체 참여자 수: <strong>{{ number_format($totalNonFailedParticipants) }}명</strong> (실패자 제외)</p>
                                    </div>
                                    
                                    <!-- 미션 참여 횟수 차트 -->
                                    <div class="row mb-4">
                                        <div class="col-md-5">
                                            <div style="position: relative; height: 220px;">
                                                <canvas id="missionParticipationChart" height="220"></canvas>
                                            </div>
                                        </div>
                                        <div class="col-md-7">
                                            <div class="d-flex flex-column justify-content-center h-100">
                                                <div class="mb-2">
                                                    <div class="d-flex align-items-center mb-1">
                                                        <div style="width: 12px; height: 12px; border-radius: 50%; background-color: var(--ios-gray); margin-right: 8px;"></div>
                                                        <span style="font-size: 14px;">미션 참여 0회: {{ number_format($missionStats['zero']) }}명 ({{ $missionStatsPercentage['zero'] }}%)</span>
                                                    </div>
                                                    <div class="d-flex align-items-center mb-1">
                                                        <div style="width: 12px; height: 12px; border-radius: 50%; background-color: var(--ios-blue); margin-right: 8px;"></div>
                                                        <span style="font-size: 14px;">1~99회: {{ number_format($missionStats['low']) }}명 ({{ $missionStatsPercentage['low'] }}%)</span>
                                                    </div>
                                                    <div class="d-flex align-items-center mb-1">
                                                        <div style="width: 12px; height: 12px; border-radius: 50%; background-color: var(--ios-green); margin-right: 8px;"></div>
                                                        <span style="font-size: 14px;">100~499회: {{ number_format($missionStats['medium']) }}명 ({{ $missionStatsPercentage['medium'] }}%)</span>
                                                    </div>
                                                    <div class="d-flex align-items-center mb-1">
                                                        <div style="width: 12px; height: 12px; border-radius: 50%; background-color: var(--ios-orange); margin-right: 8px;"></div>
                                                        <span style="font-size: 14px;">500~999회: {{ number_format($missionStats['high']) }}명 ({{ $missionStatsPercentage['high'] }}%)</span>
                                                    </div>
                                                    <div class="d-flex align-items-center">
                                                        <div style="width: 12px; height: 12px; border-radius: 50%; background-color: var(--ios-purple); margin-right: 8px;"></div>
                                                        <span style="font-size: 14px;">1000회 이상: {{ number_format($missionStats['very_high']) }}명 ({{ $missionStatsPercentage['very_high'] }}%)</span>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="table-responsive">
                                        <table class="table">
                                            <thead>
                                                <tr>
                                                    <th style="width: 15%;">참여 범위</th>
                                                    <th style="width: 15%;">참여자 수</th>
                                                    <th style="width: 10%;">비율</th>
                                                    <th style="width: 60%;">분포</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <tr>
                                                    <td style="vertical-align: middle;">미션 참여 0회</td>
                                                    <td style="vertical-align: middle;">{{ number_format($missionStats['zero']) }}명</td>
                                                    <td style="vertical-align: middle;">{{ $missionStatsPercentage['zero'] }}%</td>
                                                    <td>
                                                        <div class="d-flex align-items-center">
                                                            <div class="progress" style="width: 70%; height: 8px; border-radius: 10px;">
                                                                <div class="progress-bar bg-secondary" role="progressbar" style="width: {{ $missionStatsPercentage['zero'] }}%;" aria-valuenow="{{ $missionStatsPercentage['zero'] }}" aria-valuemin="0" aria-valuemax="100"></div>
                                                            </div>
                                                        </div>
                                                    </td>
                                                </tr>
                                                <tr>
                                                    <td style="vertical-align: middle;">1~99회</td>
                                                    <td style="vertical-align: middle;">{{ number_format($missionStats['low']) }}명</td>
                                                    <td style="vertical-align: middle;">{{ $missionStatsPercentage['low'] }}%</td>
                                                    <td>
                                                        <div class="d-flex align-items-center">
                                                            <div class="progress" style="width: 70%; height: 8px; border-radius: 10px;">
                                                                <div class="progress-bar" role="progressbar" style="width: {{ $missionStatsPercentage['low'] }}%; background-color: var(--ios-blue);" aria-valuenow="{{ $missionStatsPercentage['low'] }}" aria-valuemin="0" aria-valuemax="100"></div>
                                                            </div>
                                                        </div>
                                                    </td>
                                                </tr>
                                                <tr>
                                                    <td style="vertical-align: middle;">100~499회</td>
                                                    <td style="vertical-align: middle;">{{ number_format($missionStats['medium']) }}명</td>
                                                    <td style="vertical-align: middle;">{{ $missionStatsPercentage['medium'] }}%</td>
                                                    <td>
                                                        <div class="d-flex align-items-center">
                                                            <div class="progress" style="width: 70%; height: 8px; border-radius: 10px;">
                                                                <div class="progress-bar" role="progressbar" style="width: {{ $missionStatsPercentage['medium'] }}%; background-color: var(--ios-green);" aria-valuenow="{{ $missionStatsPercentage['medium'] }}" aria-valuemin="0" aria-valuemax="100"></div>
                                                            </div>
                                                        </div>
                                                    </td>
                                                </tr>
                                                <tr>
                                                    <td style="vertical-align: middle;">500~999회</td>
                                                    <td style="vertical-align: middle;">{{ number_format($missionStats['high']) }}명</td>
                                                    <td style="vertical-align: middle;">{{ $missionStatsPercentage['high'] }}%</td>
                                                    <td>
                                                        <div class="d-flex align-items-center">
                                                            <div class="progress" style="width: 70%; height: 8px; border-radius: 10px;">
                                                                <div class="progress-bar" role="progressbar" style="width: {{ $missionStatsPercentage['high'] }}%; background-color: var(--ios-orange);" aria-valuenow="{{ $missionStatsPercentage['high'] }}" aria-valuemin="0" aria-valuemax="100"></div>
                                                            </div>
                                                        </div>
                                                    </td>
                                                </tr>
                                                <tr>
                                                    <td style="vertical-align: middle;">1000회 이상</td>
                                                    <td style="vertical-align: middle;">{{ number_format($missionStats['very_high']) }}명</td>
                                                    <td style="vertical-align: middle;">{{ $missionStatsPercentage['very_high'] }}%</td>
                                                    <td>
                                                        <div class="d-flex align-items-center">
                                                            <div class="progress" style="width: 70%; height: 8px; border-radius: 10px;">
                                                                <div class="progress-bar" role="progressbar" style="width: {{ $missionStatsPercentage['very_high'] }}%; background-color: var(--ios-purple);" aria-valuenow="{{ $missionStatsPercentage['very_high'] }}" aria-valuemin="0" aria-valuemax="100"></div>
                                                            </div>
                                                        </div>
                                                    </td>
                                                </tr>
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

    <!-- 최근 참여자 목록 -->
    <div class="row">
        <div class="col-md-12">
            <div class="card ios-card shadow-sm">
                <div class="card-header ios-card-header py-2">
                    <h5 class="mb-0" style="font-weight: 600; font-size: 16px;">참여자 목록</h5>
                </div>
                <div class="card-body p-3">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <div class="status-filter-buttons">
                            <a href="{{ route('attendance-statistics.recent-participants', ['status' => 'all']) }}" class="btn btn-sm status-filter {{ request('status', 'all') == 'all' ? 'active' : '' }}" style="border-radius: 15px; font-size: 12px; background-color: {{ request('status', 'all') == 'all' ? 'var(--ios-blue)' : 'var(--ios-gray6)' }}; color: {{ request('status', 'all') == 'all' ? 'white' : 'var(--ios-gray)' }}; margin-right: 5px;">
                                전체
                            </a>
                            <a href="{{ route('attendance-statistics.recent-participants', ['status' => 'waiting']) }}" class="btn btn-sm status-filter {{ request('status') == 'waiting' ? 'active' : '' }}" style="border-radius: 15px; font-size: 12px; background-color: {{ request('status') == 'waiting' ? 'var(--ios-gray)' : 'var(--ios-gray6)' }}; color: {{ request('status') == 'waiting' ? 'white' : 'var(--ios-gray)' }}; margin-right: 5px;">
                                대기중
                            </a>
                            <a href="{{ route('attendance-statistics.recent-participants', ['status' => 'started']) }}" class="btn btn-sm status-filter {{ request('status') == 'started' ? 'active' : '' }}" style="border-radius: 15px; font-size: 12px; background-color: {{ request('status') == 'started' ? 'var(--ios-orange)' : 'var(--ios-gray6)' }}; color: {{ request('status') == 'started' ? 'white' : 'var(--ios-orange)' }}; margin-right: 5px;">
                                진행중
                            </a>
                            <a href="{{ route('attendance-statistics.recent-participants', ['status' => 'success']) }}" class="btn btn-sm status-filter {{ request('status') == 'success' ? 'active' : '' }}" style="border-radius: 15px; font-size: 12px; background-color: {{ request('status') == 'success' ? 'var(--ios-green)' : 'var(--ios-gray6)' }}; color: {{ request('status') == 'success' ? 'white' : 'var(--ios-green)' }}; margin-right: 5px;">
                                성공
                            </a>
                            <a href="{{ route('attendance-statistics.recent-participants', ['status' => 'failed']) }}" class="btn btn-sm status-filter {{ request('status') == 'failed' ? 'active' : '' }}" style="border-radius: 15px; font-size: 12px; background-color: {{ request('status') == 'failed' ? 'var(--ios-red)' : 'var(--ios-gray6)' }}; color: {{ request('status') == 'failed' ? 'white' : 'var(--ios-red)' }}; margin-right: 5px;">
                                실패
                            </a>
                            <a href="{{ route('attendance-statistics.recent-participants', ['status' => 'completed']) }}" class="btn btn-sm status-filter {{ request('status') == 'completed' ? 'active' : '' }}" style="border-radius: 15px; font-size: 12px; background-color: {{ request('status') == 'completed' ? 'var(--ios-purple)' : 'var(--ios-gray6)' }}; color: {{ request('status') == 'completed' ? 'white' : 'var(--ios-purple)' }};">
                                완료
                            </a>
                        </div>
                        <div class="search-box">
                            <form action="{{ route('attendance-statistics.recent-participants') }}" method="get">
                                <input type="hidden" name="status" value="{{ request('status', 'all') }}">
                                <div class="input-group">
                                    <input type="text" name="search" id="participant-search" class="form-control form-control-sm" placeholder="이름 검색..." value="{{ request('search') }}" style="border-radius: 15px 0 0 15px; font-size: 12px; padding: 6px 12px; width: 150px;">
                                    <button type="submit" class="btn btn-sm btn-primary" style="border-radius: 0 15px 15px 0; font-size: 12px; padding: 6px 12px;">
                                        <span class="sidebar-icon" style="margin-right: 0; font-size: 12px;">search</span>
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-sm">
                            <thead>
                                <tr>
                                    <th style="font-size: 13px; font-weight: 600;">사용자</th>
                                    <th style="font-size: 13px; font-weight: 600;">상태</th>
                                    <th style="font-size: 13px; font-weight: 600;">최근 미션 레벨</th>
                                    <th style="font-size: 13px; font-weight: 600;">릴레이 미션 참여 수</th>
                                    <th style="font-size: 13px; font-weight: 600;">최근 릴레이 미션 참여일</th>
                                    <th style="font-size: 13px; font-weight: 600;">상세보기</th>
                                </tr>
                            </thead>
                            <tbody>
                                @if($recentUsers->count() > 0)
                                    @foreach($recentUsers as $eventStatus)
                                    <tr data-status="{{ $eventStatus->status }}" class="participant-row">
                                        <td style="font-size: 13px; vertical-align: middle;">
                                            @if($eventStatus->user)
                                                <div class="d-flex align-items-center">
                                                    <div style="width: 28px; height: 28px; border-radius: 50%; overflow: hidden; margin-right: 8px; box-shadow: 0 1px 3px rgba(0,0,0,0.1);" class="user-avatar-sm">
                                                        @if($eventStatus->user->profile_photo_url)
                                                            <img src="{{ $eventStatus->user->profile_photo_url }}" alt="{{ $eventStatus->user->name }}" style="width: 100%; height: 100%; object-fit: cover;">
                                                        @else
                                                            <div style="width: 100%; height: 100%; background-color: var(--ios-blue); display: flex; align-items: center; justify-content: center;">
                                                                <span style="color: white; font-weight: 600; font-size: 12px; text-transform: uppercase;">{{ substr($eventStatus->user->name, 0, 1) }}</span>
                                                            </div>
                                                        @endif
                                                    </div>
                                                    <span>{{ $eventStatus->user->nickname }} ({{ $eventStatus->user->name}})</span>
                                                </div>
                                            @else
                                                <div class="d-flex align-items-center">
                                                    <div style="width: 28px; height: 28px; border-radius: 50%; background-color: var(--ios-gray); display: flex; align-items: center; justify-content: center; margin-right: 8px;">
                                                        <span style="color: white; font-weight: 600; font-size: 12px; text-transform: uppercase;">?</span>
                                                    </div>
                                                    <span>삭제된 사용자</span>
                                                </div>
                                            @endif
                                        </td>
                                        <td style="vertical-align: middle;">
                                            @if($eventStatus->status == 'waiting')
                                                <span class="badge" style="background-color: var(--ios-gray); font-size: 11px;">대기중</span>
                                            @elseif($eventStatus->status == 'started')
                                                <span class="badge" style="background-color: var(--ios-orange); font-size: 11px;">진행중</span>
                                            @elseif($eventStatus->status == 'success')
                                                <span class="badge" style="background-color: var(--ios-green); font-size: 11px;">성공</span>
                                            @elseif($eventStatus->status == 'failed')
                                                <span class="badge" style="background-color: var(--ios-red); font-size: 11px;">실패</span>
                                            @elseif($eventStatus->status == 'completed')
                                                <span class="badge" style="background-color: var(--ios-purple); font-size: 11px;">완료</span>
                                            @endif
                                        </td>
                                        <td style="font-size: 13px; vertical-align: middle;">
                                            @if(isset($userMissionStats[$eventStatus->user_id]))
                                                {{ $userMissionStats[$eventStatus->user_id]['latest_mission'] }}
                                            @else
                                                -
                                            @endif
                                        </td>
                                        <td style="font-size: 13px; vertical-align: middle;">
                                            @if(isset($userMissionStats[$eventStatus->user_id]))
                                                {{ number_format($userMissionStats[$eventStatus->user_id]['mission_count']) }}회
                                            @else
                                                0회
                                            @endif
                                        </td>
                                        <td style="font-size: 13px; vertical-align: middle;">
                                            @if(isset($userMissionStats[$eventStatus->user_id]) && $userMissionStats[$eventStatus->user_id]['last_mission_date'])
                                                {{ date('Y-m-d', strtotime($userMissionStats[$eventStatus->user_id]['last_mission_date'])) }}
                                            @else
                                                -
                                            @endif
                                        </td>
                                        <td style="vertical-align: middle;">
                                            @if($eventStatus->user)
                                            <a href="{{ route('attendance-statistics.user-details', $eventStatus->user_id) }}" class="btn btn-sm btn-primary py-1 px-2" style="border-radius: 15px; font-size: 11px;">
                                                <span class="sidebar-icon" style="margin-right: 2px; font-size: 12px;">visibility</span>
                                                상세
                                            </a>
                                            @endif
                                        </td>
                                    </tr>
                                    @endforeach
                                @else
                                    <tr>
                                        <td colspan="6" class="text-center py-3">
                                            <div class="d-flex align-items-center justify-content-center" style="color: var(--ios-gray);">
                                                <span class="sidebar-icon" style="margin-right: 8px; font-size: 18px;">info</span>
                                                <span>표시할 참여자가 없습니다.</span>
                                            </div>
                                        </td>
                                    </tr>
                                @endif
                            </tbody>
                        </table>
                    </div>
                    
                    <div id="no-results-message" class="alert alert-info d-none" style="margin-top: 15px; display: flex; align-items: center;">
                        <span class="sidebar-icon" style="margin-right: 10px; font-size: 24px;">info</span>
                        <div>검색 결과가 없습니다.</div>
                    </div>
                    
                    <div class="d-flex justify-content-center mt-3">
                        <div class="ios-pagination">
                            {{ $recentUsers->onEachSide(1)->appends(['status' => request('status'), 'search' => request('search')])->links('vendor.pagination.ios-styled') }}
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
    document.addEventListener('DOMContentLoaded', function() {
        // iOS 스타일 차트 설정
        Chart.defaults.font.family = "'SF Pro Display', -apple-system, BlinkMacSystemFont, 'Inter', sans-serif";
        Chart.defaults.font.size = 13;
        Chart.defaults.color = '#8E8E93';
        
        // iOS 스타일 색상
        const iosColors = {
            blue: '#007AFF',
            green: '#34C759',
            orange: '#FF9500',
            red: '#FF3B30',
            purple: '#AF52DE',
            gray: '#8E8E93'
        };
        
        // 미션 참여 횟수 차트
        const missionParticipationCtx = document.getElementById('missionParticipationChart')?.getContext('2d');
        if (missionParticipationCtx) {
            new Chart(missionParticipationCtx, {
                type: 'doughnut',
                data: {
                    labels: ['미션 참여 0회', '1~99회', '100~499회', '500~999회', '1000회 이상'],
                    datasets: [{
                        data: [
                            {{ $missionStats['zero'] }}, 
                            {{ $missionStats['low'] }}, 
                            {{ $missionStats['medium'] }}, 
                            {{ $missionStats['high'] }}, 
                            {{ $missionStats['very_high'] }}
                        ],
                        backgroundColor: [
                            iosColors.gray,
                            iosColors.blue,
                            iosColors.green,
                            iosColors.orange,
                            iosColors.purple
                        ],
                        borderColor: '#FFFFFF',
                        borderWidth: 2,
                        hoverOffset: 15
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    cutout: '60%',
                    plugins: {
                        legend: {
                            display: false
                        },
                        tooltip: {
                            callbacks: {
                                label: function(context) {
                                    const label = context.label || '';
                                    const value = context.formattedValue;
                                    const dataset = context.dataset;
                                    const total = dataset.data.reduce((acc, data) => acc + data, 0);
                                    const percentage = Math.round((context.raw / total) * 100);
                                    return `${label}: ${value}명 (${percentage}%)`;
                                }
                            }
                        }
                    },
                    animation: {
                        animateScale: true,
                        animateRotate: true,
                        duration: 800
                    }
                }
            });
        }
        
        // 사용자 이름을 기반으로 일관된 색상 생성
        function generateColorFromName(name) {
            const iosColors = [
                '#007AFF', // 파랑
                '#5AC8FA', // 연한 파랑
                '#34C759', // 녹색
                '#FF9500', // 주황
                '#FF3B30', // 빨강
                '#AF52DE', // 보라
                '#FF2D55'  // 분홍
            ];

            // 간단한 해시 함수
            let hash = 0;
            for (let i = 0; i < name.length; i++) {
                hash = name.charCodeAt(i) + ((hash << 5) - hash);
            }

            // 색상 인덱스 선택
            const index = Math.abs(hash) % iosColors.length;
            return iosColors[index];
        }

        // 사용자 아바타 배경색 적용
        const userAvatars = document.querySelectorAll('.user-avatar-sm');
        userAvatars.forEach(avatar => {
            if (avatar.dataset.username) {
                avatar.style.backgroundColor = generateColorFromName(avatar.dataset.username);
            }
        });
        
        // 검색어가 있을 경우 결과 메시지 표시
        const searchParam = '{{ request("search") }}';
        const participantRows = document.querySelectorAll('.participant-row');
        
        if (searchParam && participantRows.length === 0) {
            document.getElementById('no-results-message').classList.remove('d-none');
        }
    });
</script>
@endsection 