@extends('layouts.app')

@section('content')
<div class="container">
    <div class="row justify-content-center mb-3">
        <div class="col-md-12">
            <div class="card ios-card shadow-sm">
                <div class="card-header ios-card-header d-flex justify-content-between align-items-center py-2">
                    <div class="d-flex align-items-center">
                        <h3 class="mb-0" style="font-weight: 600; font-size: 18px;">
                            <span class="sidebar-icon" style="color: var(--ios-red); margin-right: 8px;">error</span>
                            실패 참여자 목록
                        </h3>
                        <span class="badge bg-danger ms-2">{{ $failed }}</span>
                    </div>
                    <a href="{{ route('attendance-statistics.index') }}" class="btn btn-sm btn-outline-secondary py-1 px-2" style="border-radius: 15px; font-size: 12px;">
                        <span class="sidebar-icon" style="margin-right: 2px; font-size: 12px;">arrow_back_ios</span>
                        목록으로
                    </a>
                </div>
                <div class="card-body p-3">
                    <!-- 실패 참여자 통계 요약 -->
                    <div class="row mb-4">
                        <div class="col-md-4 mb-2">
                            <div class="ios-stat-card" style="background-color: var(--ios-gray6); padding: 15px; border-radius: 12px; height: 100%;">
                                <p style="color: var(--ios-gray); font-size: 13px; margin-bottom: 4px;">전체 참여자 수</p>
                                <h2 style="font-size: 24px; font-weight: 600; color: var(--ios-black); margin-bottom: 0;">{{ number_format($totalParticipants) }}명</h2>
                            </div>
                        </div>
                        <div class="col-md-4 mb-2">
                            <div class="ios-stat-card" style="background-color: var(--ios-gray6); padding: 15px; border-radius: 12px; height: 100%;">
                                <p style="color: var(--ios-gray); font-size: 13px; margin-bottom: 4px;">실패 참여자 수</p>
                                <h2 style="font-size: 24px; font-weight: 600; color: var(--ios-red); margin-bottom: 0;">{{ number_format($failed) }}명</h2>
                            </div>
                        </div>
                        <div class="col-md-4 mb-2">
                            <div class="ios-stat-card" style="background-color: var(--ios-gray6); padding: 15px; border-radius: 12px; height: 100%;">
                                <p style="color: var(--ios-gray); font-size: 13px; margin-bottom: 4px;">실패율</p>
                                <h2 style="font-size: 24px; font-weight: 600; color: var(--ios-red); margin-bottom: 0;">{{ number_format($failRate, 1) }}%</h2>
                            </div>
                        </div>
                    </div>

                    <!-- 미션 참여 횟수별 통계 -->
                    <div class="row mb-4">
                        <div class="col-md-12">
                            <div class="card ios-card shadow-sm">
                                <div class="card-header ios-card-header py-2 d-flex justify-content-between align-items-center">
                                    <h5 class="mb-0" style="font-weight: 600; font-size: 16px;">미션 참여 횟수별 분석 <small class="text-muted">(전체 실패 참여자 {{ number_format(array_sum($missionCountGroups)) }}명 기준)</small></h5>
                                </div>
                                <div class="card-body p-3">
                                    <!-- 현재 선택된 필터 정보 -->
                                    @if($missionCount != 'all')
                                    <div class="alert alert-info d-flex align-items-center mb-3" style="font-size: 13px; padding: 10px; border-radius: 8px;">
                                        <span class="sidebar-icon me-2" style="font-size: 18px;">info</span>
                                        <div>
                                            현재 <strong>{{ $missionCount }}</strong> 미션 참여 횟수 필터가 적용되어 있습니다. 
                                            표는 전체 실패 참여자 통계를 보여주며, 아래 목록은 필터가 적용된 참여자만 표시됩니다.
                                        </div>
                                    </div>
                                    @endif

                                    <!-- 미션 참여 횟수별 통계 테이블 (전체 기준) -->
                                    <div class="table-responsive">
                                        <table class="table table-bordered table-hover">
                                            <thead class="table-light">
                                                <tr class="text-center">
                                                    <th style="font-size: 13px; font-weight: 600;">미션 참여 횟수</th>
                                                    <th style="font-size: 13px; font-weight: 600;">인원수</th>
                                                    <th style="font-size: 13px; font-weight: 600;">비율</th>
                                                    <th style="font-size: 13px; font-weight: 600;">바로가기</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @php
                                                    $totalCount = array_sum($missionCountGroups);
                                                    $missionGroups = [
                                                        '0' => ['name' => '미션 참여 없음', 'color' => 'var(--ios-red)', 'bg' => 'bg-danger', 'route' => 'attendance-statistics.failed-users.zero'],
                                                        '1-99' => ['name' => '낮은 참여 (1-99회)', 'color' => 'var(--ios-orange)', 'bg' => 'bg-warning', 'route' => 'attendance-statistics.failed-users.low'],
                                                        '100-499' => ['name' => '중간 참여 (100-499회)', 'color' => 'var(--ios-yellow)', 'bg' => 'bg-info', 'route' => 'attendance-statistics.failed-users.medium'],
                                                        '500-999' => ['name' => '높은 참여 (500-999회)', 'color' => 'var(--ios-blue)', 'bg' => 'bg-primary', 'route' => 'attendance-statistics.failed-users.high'],
                                                        '1000+' => ['name' => '매우 높은 참여 (1000회+)', 'color' => 'var(--ios-green)', 'bg' => 'bg-success', 'route' => 'attendance-statistics.failed-users.very-high']
                                                    ];
                                                @endphp

                                                @foreach($missionCountGroups as $group => $count)
                                                    @php
                                                        $percentage = $totalCount > 0 ? round(($count / $totalCount) * 100, 1) : 0;
                                                        $groupInfo = $missionGroups[$group];
                                                    @endphp
                                                    <tr class="{{ $missionCount == $group ? 'table-active' : '' }}">
                                                        <td>
                                                            <div class="d-flex align-items-center">
                                                                <span style="display: inline-block; width: 12px; height: 12px; background-color: {{ $groupInfo['color'] }}; margin-right: 8px; border-radius: 2px;"></span>
                                                                <span style="font-weight: {{ $missionCount == $group ? '600' : '400' }}; font-size: 13px;">{{ $groupInfo['name'] }}</span>
                                                            </div>
                                                        </td>
                                                        <td class="text-end" style="font-size: 13px; font-weight: {{ $missionCount == $group ? '600' : '400' }};">
                                                            {{ number_format($count) }}명
                                                        </td>
                                                        <td class="text-end" style="font-size: 13px; font-weight: {{ $missionCount == $group ? '600' : '400' }};">
                                                            {{ $percentage }}%
                                                            <div class="progress" style="height: 4px; width: 60px; display: inline-block; margin-left: 8px; vertical-align: middle;">
                                                                <div class="progress-bar" style="width: {{ $percentage }}%; background-color: {{ $groupInfo['color'] }};"></div>
                                                            </div>
                                                        </td>
                                                        <td class="text-center">
                                                            <a href="{{ route($groupInfo['route']) }}" class="btn btn-sm {{ $missionCount == $group ? $groupInfo['bg'] : 'btn-outline-secondary' }}" style="border-radius: 15px; font-size: 11px; padding: 2px 10px;">
                                                                보기
                                                            </a>
                                                        </td>
                                                    </tr>
                                                @endforeach
                                                <tr class="table-light">
                                                    <td style="font-weight: 600; font-size: 13px;">총계</td>
                                                    <td class="text-end" style="font-weight: 600; font-size: 13px;">{{ number_format($totalCount) }}명</td>
                                                    <td class="text-end" style="font-weight: 600; font-size: 13px;">100%</td>
                                                    <td class="text-center">
                                                        <a href="{{ route('attendance-statistics.failed-users') }}" class="btn btn-sm {{ $missionCount == 'all' ? 'btn-primary' : 'btn-outline-primary' }}" style="border-radius: 15px; font-size: 11px; padding: 2px 10px;">
                                                            전체보기
                                                        </a>
                                                    </td>
                                                </tr>
                                            </tbody>
                                        </table>
                                    </div>

                                    <!-- 시각화 - 미션 참여 분포 (전체 기준) -->
                                    <div class="row mt-3">
                                        <div class="col-md-12">
                                            <h6 class="mb-2" style="font-size: 14px; font-weight: 500;">미션 참여 분포 시각화</h6>
                                            <div class="progress" style="height: 30px; border-radius: 8px; background-color: var(--ios-gray6);">
                                                @foreach($missionCountGroups as $group => $count)
                                                    @php
                                                        $percentage = $totalCount > 0 ? round(($count / $totalCount) * 100, 1) : 0;
                                                        $color = $missionGroups[$group]['color'];
                                                    @endphp
                                                    <div class="progress-bar" role="progressbar" 
                                                        style="width: {{ $percentage }}%; background-color: {{ $color }};" 
                                                        aria-valuenow="{{ $percentage }}" aria-valuemin="0" aria-valuemax="100">
                                                    </div>
                                                @endforeach
                                            </div>
                                            <div class="d-flex justify-content-between mt-2" style="font-size: 11px; color: var(--ios-gray);">
                                                @foreach($missionCountGroups as $group => $count)
                                                    <div class="text-center">
                                                        <div style="font-weight: 500; color: {{ $missionGroups[$group]['color'] }};">{{ $group }}</div>
                                                        <div>{{ $missionCountPercentages[$group] }}%</div>
                                                    </div>
                                                @endforeach
                                            </div>
                                        </div>
                                    </div>

                                    <!-- 미션 참여 횟수별 빠른 이동 버튼 -->
                                    <div class="row mt-3">
                                        <div class="col-12">
                                            <div class="d-flex flex-wrap justify-content-center mission-count-buttons gap-2">
                                                <a href="{{ route('attendance-statistics.failed-users') }}" class="btn btn-sm {{ $missionCount == 'all' ? 'btn-primary' : 'btn-outline-secondary' }}" style="border-radius: 20px; font-size: 12px; white-space: nowrap;">
                                                    전체 보기 <span class="badge bg-secondary">{{ number_format($totalCount) }}</span>
                                                </a>
                                                <a href="{{ route('attendance-statistics.failed-users.zero') }}" class="btn btn-sm {{ $missionCount == '0' ? 'btn-danger' : 'btn-outline-danger' }}" style="border-radius: 20px; font-size: 12px; white-space: nowrap;">
                                                    0회 참여 <span class="badge bg-white text-danger">{{ number_format($missionCountGroups['0']) }}</span>
                                                </a>
                                                <a href="{{ route('attendance-statistics.failed-users.low') }}" class="btn btn-sm {{ $missionCount == '1-99' ? 'btn-warning' : 'btn-outline-warning' }}" style="border-radius: 20px; font-size: 12px; white-space: nowrap;">
                                                    1-99회 <span class="badge bg-white text-warning">{{ number_format($missionCountGroups['1-99']) }}</span>
                                                </a>
                                                <a href="{{ route('attendance-statistics.failed-users.medium') }}" class="btn btn-sm {{ $missionCount == '100-499' ? 'btn-info' : 'btn-outline-info' }}" style="border-radius: 20px; font-size: 12px; white-space: nowrap;">
                                                    100-499회 <span class="badge bg-white text-info">{{ number_format($missionCountGroups['100-499']) }}</span>
                                                </a>
                                                <a href="{{ route('attendance-statistics.failed-users.high') }}" class="btn btn-sm {{ $missionCount == '500-999' ? 'btn-primary' : 'btn-outline-primary' }}" style="border-radius: 20px; font-size: 12px; white-space: nowrap;">
                                                    500-999회 <span class="badge bg-white text-primary">{{ number_format($missionCountGroups['500-999']) }}</span>
                                                </a>
                                                <a href="{{ route('attendance-statistics.failed-users.very-high') }}" class="btn btn-sm {{ $missionCount == '1000+' ? 'btn-success' : 'btn-outline-success' }}" style="border-radius: 20px; font-size: 12px; white-space: nowrap;">
                                                    1000회+ <span class="badge bg-white text-success">{{ number_format($missionCountGroups['1000+']) }}</span>
                                                </a>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- 실패 참여자 목록 -->
                    <div class="row">
                        <div class="col-md-12">
                            <div class="card ios-card shadow-sm">
                                <div class="card-header ios-card-header d-flex justify-content-between align-items-center py-2">
                                    <h5 class="mb-0" style="font-weight: 600; font-size: 16px;">
                                        참여자 목록
                                        @if($missionCount != 'all')
                                            <small class="text-muted">(미션 참여 {{ $missionCount }}회 필터 적용)</small>
                                        @endif
                                        <span class="badge bg-{{ $missionCount == 'all' ? 'secondary' : ($missionCount == '0' ? 'danger' : ($missionCount == '1-99' ? 'warning' : ($missionCount == '100-499' ? 'info' : ($missionCount == '500-999' ? 'primary' : 'success')))) }} ms-2">{{ $failedUsers->total() }}명</span>
                                    </h5>
                                    <div class="d-flex align-items-center">
                                        <div class="mission-count-filter me-2">
                                            <form action="{{ route('attendance-statistics.failed-users') }}" method="get" class="d-flex" id="filter-form">
                                                <select name="mission_count" class="form-select form-select-sm" 
                                                    style="border-radius: 15px; font-size: 12px; padding: 6px 30px 6px 12px; width: auto;">
                                                    <option value="all" {{ $missionCount == 'all' ? 'selected' : '' }}>모든 횟수</option>
                                                    <option value="0" {{ $missionCount == '0' ? 'selected' : '' }}>0회 참여</option>
                                                    <option value="1-99" {{ $missionCount == '1-99' ? 'selected' : '' }}>1-99회 참여</option>
                                                    <option value="100-499" {{ $missionCount == '100-499' ? 'selected' : '' }}>100-499회 참여</option>
                                                    <option value="500-999" {{ $missionCount == '500-999' ? 'selected' : '' }}>500-999회 참여</option>
                                                    <option value="1000+" {{ $missionCount == '1000+' ? 'selected' : '' }}>1000회 이상 참여</option>
                                                </select>
                                                <input type="hidden" name="search" value="{{ request('search') }}">
                                            </form>
                                        </div>
                                        <div class="search-box">
                                            <form action="{{ route('attendance-statistics.failed-users') }}" method="get" class="d-flex">
                                                <input type="text" name="search" class="form-control form-control-sm me-2" 
                                                    placeholder="이름 검색..." value="{{ request('search') }}"
                                                    style="border-radius: 15px; font-size: 12px; padding: 6px 12px; width: 200px;">
                                                <input type="hidden" name="mission_count" value="{{ $missionCount }}">
                                                <button type="submit" class="btn btn-sm btn-primary" style="border-radius: 15px; font-size: 12px;">
                                                    <span class="sidebar-icon" style="margin-right: 2px; font-size: 12px;">search</span>
                                                    검색
                                                </button>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                                <div class="card-body p-3">
                                    <div class="table-responsive">
                                        <table class="table table-hover">
                                            <thead>
                                                <tr>
                                                    <th style="font-size: 13px; font-weight: 600;">사용자</th>
                                                    <th style="font-size: 13px; font-weight: 600;">상태</th>
                                                    <th style="font-size: 13px; font-weight: 600;">최근 미션 레벨</th>
                                                    <th style="font-size: 13px; font-weight: 600; width: 140px;">릴레이 미션 참여 수</th>
                                                    <th style="font-size: 13px; font-weight: 600;">최근 릴레이 미션 참여일</th>
                                                    <th style="font-size: 13px; font-weight: 600;">상세보기</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @if($failedUsers->count() > 0)
                                                    @foreach($failedUsers as $eventStatus)
                                                    <tr>
                                                        <td style="font-size: 13px; vertical-align: middle;">
                                                            @if($eventStatus->user)
                                                                <div class="d-flex align-items-center">
                                                                    <div style="width: 28px; height: 28px; border-radius: 50%; overflow: hidden; margin-right: 8px; box-shadow: 0 1px 3px rgba(0,0,0,0.1);" class="user-avatar-sm" data-username="{{ $eventStatus->user->name }}">
                                                                        @if($eventStatus->user->profile_photo_url)
                                                                            <img src="{{ $eventStatus->user->profile_photo_url }}" alt="{{ $eventStatus->user->name }}" style="width: 100%; height: 100%; object-fit: cover;">
                                                                        @else
                                                                            <div style="width: 100%; height: 100%; background-color: var(--ios-red); display: flex; align-items: center; justify-content: center;">
                                                                                <span style="color: white; font-weight: 600; font-size: 12px; text-transform: uppercase;">{{ substr($eventStatus->user->name, 0, 1) }}</span>
                                                                            </div>
                                                                        @endif
                                                                    </div>
                                                                    <span>{{ $eventStatus->user->nickname }} ({{ $eventStatus->user->name }})</span>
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
                                                        <td style="font-size: 13px; vertical-align: middle;">
                                                            <span class="badge" style="background-color: var(--ios-red); font-size: 11px;">실패</span>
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
                                                                <div class="d-flex align-items-center">
                                                                    <span class="me-2">{{ number_format($userMissionStats[$eventStatus->user_id]['mission_count']) }}회</span>
                                                                    
                                                                    @php
                                                                        $group = $userMissionStats[$eventStatus->user_id]['mission_count_group'];
                                                                        $badgeColor = match($group) {
                                                                            '0' => 'bg-danger',
                                                                            '1-99' => 'bg-warning',
                                                                            '100-499' => 'bg-info',
                                                                            '500-999' => 'bg-primary',
                                                                            '1000+' => 'bg-success',
                                                                            default => 'bg-secondary'
                                                                        };
                                                                    @endphp
                                                                    
                                                                    <span class="badge {{ $badgeColor }}" style="font-size: 10px;">{{ $group }}</span>
                                                                </div>
                                                            @else
                                                                <div class="d-flex align-items-center">
                                                                    <span class="me-2">0회</span>
                                                                    <span class="badge bg-danger" style="font-size: 10px;">0</span>
                                                                </div>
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
                                                            <a href="{{ route('attendance-statistics.user-details', $eventStatus->user_id) }}" class="btn btn-sm btn-danger py-1 px-2" style="border-radius: 15px; font-size: 11px;">
                                                                <span class="sidebar-icon" style="margin-right: 2px; font-size: 12px;">visibility</span>
                                                                상세
                                                            </a>
                                                            @endif
                                                        </td>
                                                    </tr>
                                                    @endforeach
                                                @else
                                                    <tr>
                                                        <td colspan="6" class="text-center py-4">
                                                            <div class="d-flex flex-column align-items-center justify-content-center" style="color: var(--ios-gray);">
                                                                <span class="sidebar-icon" style="font-size: 36px; margin-bottom: 10px;">info</span>
                                                                <span>실패한 참여자가 없습니다.</span>
                                                            </div>
                                                        </td>
                                                    </tr>
                                                @endif
                                            </tbody>
                                        </table>
                                    </div>

                                    <div class="d-flex justify-content-center mt-3">
                                        <div class="ios-pagination">
                                            {{ $failedUsers->onEachSide(1)->appends(['search' => request('search'), 'mission_count' => $missionCount])->links('vendor.pagination.ios-styled') }}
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
</div>
@endsection

@section('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function() {
        // iOS 스타일 차트 설정
        // Chart.js는 필요할 때만 로드 (성능 개선)
        let chartJsLoaded = false;
        let chartInstance = null;

        // iOS 스타일 색상
        const iosColors = {
            red: '#FF3B30',
            orange: '#FF9500',
            yellow: '#FFCC00',
            green: '#34C759',
            teal: '#5AC8FA',
            blue: '#007AFF',
            purple: '#AF52DE',
            pink: '#FF2D55',
            gray: '#8E8E93'
        };

        // 미션 참여 횟수 필터 폼 자동 제출
        document.querySelector('select[name="mission_count"]').addEventListener('change', function() {
            document.getElementById('filter-form').submit();
        });

        // 페이지네이션 링크 클릭 시 처리
        document.querySelectorAll('.pagination a').forEach(link => {
            link.addEventListener('click', function(e) {
                // 현재 URL에서 검색 파라미터 가져오기
                const currentParams = new URLSearchParams(window.location.search);
                const search = currentParams.get('search');
                const missionCount = currentParams.get('mission_count');
                
                // 링크의 URL 파싱
                const linkUrl = new URL(this.href);
                
                // 검색어 파라미터 유지
                if (search) {
                    linkUrl.searchParams.set('search', search);
                }
                
                // 미션 참여 횟수 필터 파라미터 유지
                if (missionCount) {
                    linkUrl.searchParams.set('mission_count', missionCount);
                }
                
                // 링크 URL 업데이트
                this.href = linkUrl.toString();
                
                // 스크롤 위치 저장 (실패한 사용자 섹션 식별자 추가)
                sessionStorage.setItem('scrollPosition_failedUsers', window.pageYOffset);
            });
        });
        
        // 검색폼 제출 시 현재 스크롤 위치 저장
        document.querySelector('form').addEventListener('submit', function() {
            sessionStorage.setItem('scrollPosition_failedUsers', window.pageYOffset);
        });
        
        // 사용자 아바타 색상 설정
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

        // 사용자 아바타에 색상 적용
        document.querySelectorAll('.user-avatar-sm').forEach(avatar => {
            const username = avatar.getAttribute('data-username');
            if (username) {
                avatar.style.backgroundColor = generateColorFromName(username);
            }
        });

        // 페이지 로드 시 스크롤 위치 복원
        if (performance.navigation.type === performance.navigation.TYPE_RELOAD || 
            document.referrer.includes(window.location.pathname)) {
            const savedPosition = sessionStorage.getItem('scrollPosition_failedUsers');
            if (savedPosition) {
                window.scrollTo(0, savedPosition);
                sessionStorage.removeItem('scrollPosition_failedUsers');
            }
        }
        
        // 차트 데이터
        const labels = ['0회', '1-99회', '100-499회', '500-999회', '1000회+'];
        const data = [
            {{ $missionCountGroups['0'] }},
            {{ $missionCountGroups['1-99'] }},
            {{ $missionCountGroups['100-499'] }},
            {{ $missionCountGroups['500-999'] }},
            {{ $missionCountGroups['1000+'] }}
        ];
        const colors = [
            iosColors.red,
            iosColors.orange,
            iosColors.yellow,
            iosColors.blue, 
            iosColors.green
        ];
        
        // 데이터 테이블 생성 (차트 없이도 데이터 확인 가능)
        const statsTable = document.createElement('div');
        statsTable.className = 'table-responsive mt-3';
        statsTable.innerHTML = `
            <table class="table table-sm">
                <thead>
                    <tr>
                        <th style="font-size: 12px;">미션 참여 횟수</th>
                        <th style="font-size: 12px; text-align: right;">인원수</th>
                        <th style="font-size: 12px; text-align: right;">비율</th>
                    </tr>
                </thead>
                <tbody>
                    ${labels.map((label, i) => {
                        const total = data.reduce((sum, val) => sum + val, 0);
                        const percentage = total > 0 ? ((data[i] / total) * 100).toFixed(1) : 0;
                        return `
                            <tr>
                                <td style="font-size: 12px;"><span style="display: inline-block; width: 10px; height: 10px; background-color: ${colors[i]}; margin-right: 5px; border-radius: 2px;"></span>${label}</td>
                                <td style="font-size: 12px; text-align: right;">${data[i].toLocaleString()}명</td>
                                <td style="font-size: 12px; text-align: right;">${percentage}%</td>
                            </tr>
                        `;
                    }).join('')}
                    <tr style="border-top: 2px solid #dee2e6; font-weight: bold;">
                        <td style="font-size: 12px;">합계</td>
                        <td style="font-size: 12px; text-align: right;">${data.reduce((sum, val) => sum + val, 0).toLocaleString()}명</td>
                        <td style="font-size: 12px; text-align: right;">100%</td>
                    </tr>
                </tbody>
            </table>
        `;
        
        // 초기에 통계 테이블 추가
        document.getElementById('toggle-chart-container').appendChild(statsTable);
        
        // Chart.js 라이브러리 동적 로드 함수
        function loadChartJs(callback) {
            if (chartJsLoaded) {
                callback();
                return;
            }
            
            const script = document.createElement('script');
            script.src = 'https://cdn.jsdelivr.net/npm/chart.js';
            script.onload = function() {
                chartJsLoaded = true;
                callback();
            };
            document.head.appendChild(script);
        }
        
        // 차트를 보여줄지 결정하는 버튼 설정
        const toggleChartContainer = document.getElementById('toggle-chart-container');
        const missionCountChartContainer = document.querySelector('.mission-count-chart');
        const showChartBtn = document.getElementById('show-chart-btn');
        
        if (showChartBtn) {
            showChartBtn.addEventListener('click', function() {
                if (toggleChartContainer.style.display === 'none') {
                    toggleChartContainer.style.display = 'block';
                    this.innerHTML = '<span class="sidebar-icon" style="margin-right: 4px; font-size: 14px;">visibility_off</span> 통계 숨기기';
                    
                    // Chart.js 로드
                    loadChartJs(function() {
                        // 차트가 아직 렌더링되지 않았다면 렌더링
                        if (!chartInstance) {
                            renderMissionCountChart();
                        }
                    });
                } else {
                    toggleChartContainer.style.display = 'none';
                    this.innerHTML = '<span class="sidebar-icon" style="margin-right: 4px; font-size: 14px;">visibility</span> 통계 보기';
                }
            });
        }
        
        // 페이지 종료 시 차트 인스턴스 제거 (메모리 관리)
        window.addEventListener('beforeunload', function() {
            if (chartInstance) {
                chartInstance.destroy();
                chartInstance = null;
            }
        });
        
        // 차트 렌더링 함수
        function renderMissionCountChart() {
            // 차트 컨테이너가 없으면 생성
            let chartContainer = document.getElementById('chart-container');
            if (!chartContainer) {
                chartContainer = document.createElement('div');
                chartContainer.id = 'chart-container';
                chartContainer.style.height = '180px';
                chartContainer.style.maxWidth = '450px';
                chartContainer.style.margin = '0 auto';
                toggleChartContainer.appendChild(chartContainer);
            }
            
            // 이전 차트 인스턴스 정리
            if (chartInstance) {
                chartInstance.destroy();
            }
            
            const ctx = document.createElement('canvas');
            ctx.id = 'missionCountChart';
            ctx.height = 180;
            chartContainer.appendChild(ctx);
            
            // 수평 막대 그래프로 변경 (더 가벼움)
            chartInstance = new Chart(ctx, {
                type: 'bar',
                data: {
                    labels: labels,
                    datasets: [{
                        label: '인원수',
                        data: data,
                        backgroundColor: colors,
                        borderColor: colors.map(color => color),
                        borderWidth: 1
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    indexAxis: 'y',  // 수평 막대 차트
                    plugins: {
                        legend: {
                            display: false // 레전드 숨김 (필요없음)
                        },
                        tooltip: {
                            backgroundColor: 'rgba(0, 0, 0, 0.7)',
                            titleFont: {
                                size: 13,
                                weight: 'bold'
                            },
                            bodyFont: {
                                size: 12
                            },
                            cornerRadius: 6,
                            padding: 8,
                            callbacks: {
                                label: function(context) {
                                    const value = context.raw;
                                    const total = data.reduce((acc, val) => acc + val, 0);
                                    const percentage = Math.round((value / total) * 100);
                                    return `${value}명 (${percentage}%)`;
                                }
                            }
                        }
                    },
                    scales: {
                        x: {
                            beginAtZero: true,
                            grid: {
                                display: false
                            },
                            ticks: {
                                callback: function(value) {
                                    if (value >= 1000) {
                                        return (value / 1000).toFixed(0) + 'k';
                                    }
                                    return value;
                                }
                            }
                        },
                        y: {
                            grid: {
                                display: false
                            }
                        }
                    },
                    animation: {
                        duration: 400 // 더 짧은 애니메이션
                    }
                }
            });
        }
    });
</script>
@endsection
