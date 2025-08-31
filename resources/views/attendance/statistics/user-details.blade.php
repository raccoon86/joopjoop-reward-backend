@extends('layouts.app')

@section('content')
<div class="container">
    <div class="row justify-content-center mb-4">
        <div class="col-md-12">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h3 class="mb-0" style="font-weight: 600; font-size: 22px;">사용자별 출석체크 통계</h3>
                    <a href="{{ route('attendance-statistics.index') }}" class="btn btn-sm btn-outline-secondary">
                        <span class="sidebar-icon" style="margin-right: 4px; font-size: 18px;">arrow_back_ios</span>
                        목록으로
                    </a>
                </div>
                <div class="card-body">
                    <!-- 사용자 프로필 카드 -->
                    <div class="row mb-4">
                        <div class="col-md-12">
                            <div style="background-color: var(--ios-gray6); padding: 24px; border-radius: 16px;">
                                <div class="d-flex align-items-center mb-4">
                                    <div style="width: 70px; height: 70px; background-color: {{ $user->profile_photo_url ? 'transparent' : 'var(--ios-blue)' }}; border-radius: 50%; display: flex; justify-content: center; align-items: center; margin-right: 20px; overflow: hidden; border: 2px solid var(--ios-gray5);">
                                        @if($user->profile_photo_url)
                                            <img src="{{ $user->profile_photo_url }}" alt="{{ $user->name }}" style="width: 100%; height: 100%; object-fit: cover;"/>
                                        @else
                                            <span style="color: white; font-size: 24px; font-weight: bold;">{{ strtoupper(substr($user->name, 0, 1)) }}</span>
                                        @endif
                                    </div>
                                    <div>
                                        <h4 style="font-weight: 600; font-size: 22px; margin-bottom: 4px;">{{ $user->nickname }}</h4>
                                        <p style="color: var(--ios-gray); font-size: 15px; margin-bottom: 0;">{{ $user->name }}</p>
                                    </div>
                                </div>
                                
                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <p style="color: var(--ios-gray); font-size: 14px; margin-bottom: 4px;">가입일</p>
                                        <p style="font-size: 16px; font-weight: 500;">{{ $user->created_at->format('Y년 m월 d일') }}</p>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <p style="color: var(--ios-gray); font-size: 14px; margin-bottom: 4px;">참여 횟수</p>
                                        <p style="font-size: 16px; font-weight: 500;">{{ count($participants) }}회</p>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <p style="color: var(--ios-gray); font-size: 14px; margin-bottom: 4px;">현재 미션 레벨</p>
                                        <p style="font-size: 16px; font-weight: 500;">레벨 {{ $latestMission }}</p>
                                    </div>
                                </div>
                                
                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <p style="color: var(--ios-gray); font-size: 14px; margin-bottom: 4px;">릴레이 미션 완료한 미션</p>
                                        <p style="font-size: 16px; font-weight: 500;">{{ number_format($missionStats->completed_missions ?? 0) }}회</p>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <p style="color: var(--ios-gray); font-size: 14px; margin-bottom: 4px;">릴레이 미션 수행일</p>
                                        <p style="font-size: 16px; font-weight: 500;">
                                            @if($missionStats && $missionStats->last_mission_date)
                                                {{ date('Y년 m월 d일', strtotime($missionStats->last_mission_date)) }}
                                            @else
                                                -
                                            @endif
                                        </p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- 출석체크 이벤트 요약 -->
                    <div class="row mb-4">
                        <div class="col-md-12">
                            <h5 style="font-weight: 600; margin-bottom: 16px; font-size: 18px;">출석체크 참여 현황</h5>
                        </div>
                        
                        <div class="col-md-4 mb-3">
                            <div style="background-color: var(--ios-gray6); padding: 20px; border-radius: 12px; height: 100%;">
                                <p style="color: var(--ios-gray); font-size: 14px; margin-bottom: 4px;">현재 상태</p>
                                <div style="display: flex; align-items: center;">
                                    @if($eventStatus)
                                        @if($eventStatus->status == 'waiting')
                                            <div style="width: 12px; height: 12px; border-radius: 50%; background-color: var(--ios-gray); margin-right: 8px;"></div>
                                            <h3 style="font-size: 20px; font-weight: 600; margin: 0;">대기중</h3>
                                        @elseif($eventStatus->status == 'started')
                                            <div style="width: 12px; height: 12px; border-radius: 50%; background-color: var(--ios-orange); margin-right: 8px;"></div>
                                            <h3 style="font-size: 20px; font-weight: 600; margin: 0;">진행중</h3>
                                        @elseif($eventStatus->status == 'success')
                                            <div style="width: 12px; height: 12px; border-radius: 50%; background-color: var(--ios-green); margin-right: 8px;"></div>
                                            <h3 style="font-size: 20px; font-weight: 600; margin: 0;">성공</h3>
                                        @elseif($eventStatus->status == 'failed')
                                            <div style="width: 12px; height: 12px; border-radius: 50%; background-color: var(--ios-red); margin-right: 8px;"></div>
                                            <h3 style="font-size: 20px; font-weight: 600; margin: 0;">실패</h3>
                                        @elseif($eventStatus->status == 'completed')
                                            <div style="width: 12px; height: 12px; border-radius: 50%; background-color: var(--ios-purple); margin-right: 8px;"></div>
                                            <h3 style="font-size: 20px; font-weight: 600; margin: 0;">완료</h3>
                                        @endif
                                    @else
                                        <div style="width: 12px; height: 12px; border-radius: 50%; background-color: var(--ios-gray); margin-right: 8px;"></div>
                                        <h3 style="font-size: 20px; font-weight: 600; margin: 0;">미참여</h3>
                                    @endif
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4 mb-3">
                            <div style="background-color: var(--ios-gray6); padding: 20px; border-radius: 12px; height: 100%;">
                                <p style="color: var(--ios-gray); font-size: 14px; margin-bottom: 4px;">진행 기간</p>
                                @if($eventStatus)
                                    <p style="font-size: 16px; margin-bottom: 5px;">
                                        <strong>시작일:</strong> {{ $eventStatus->start_date ? date('Y-m-d', strtotime($eventStatus->start_date)) : '미정' }}
                                    </p>
                                    @if($eventStatus->end_date)
                                        <p style="font-size: 16px; margin-bottom: 0;">
                                            <strong>종료일:</strong> {{ date('Y-m-d', strtotime($eventStatus->end_date)) }}
                                        </p>
                                        <p style="font-size: 16px; margin-bottom: 0; color: var(--ios-blue); font-weight: 500; margin-top: 8px;">
                                            총 {{ date_diff(date_create($eventStatus->start_date), date_create($eventStatus->end_date))->days + 1 }}일
                                        </p>
                                    @else
                                        <p style="font-size: 16px; margin-bottom: 0; color: var(--ios-orange); font-weight: 500; margin-top: 8px;">
                                            진행중 ({{ date_diff(date_create($eventStatus->start_date), date_create())->days + 1 }}일째)
                                        </p>
                                    @endif
                                @else
                                    <p style="font-size: 16px;">미참여</p>
                                @endif
                            </div>
                        </div>
                        <div class="col-md-4 mb-3">
                            <div style="background-color: var(--ios-gray6); padding: 20px; border-radius: 12px; height: 100%;">
                                <p style="color: var(--ios-gray); font-size: 14px; margin-bottom: 4px;">획득 포인트</p>
                                <h3 style="font-size: 20px; font-weight: 600; color: var(--ios-blue); margin: 0;">{{ number_format($totalPoints) }} 포인트</h3>
                                
                                @if($missions->count() > 0)
                                    <div style="margin-top: 12px;">
                                        <p style="font-size: 14px; color: var(--ios-gray); margin-bottom: 4px;">성공률</p>
                                        <div class="d-flex align-items-center">
                                            <div class="progress" style="width: 70%; height: 8px; border-radius: 10px; margin-right: 10px;">
                                                @php
                                                    $successCount = $missions->where('status', 'success')->count();
                                                    $successRate = $missions->count() > 0 ? ($successCount / $missions->count()) * 100 : 0;
                                                @endphp
                                                <div class="progress-bar" role="progressbar" 
                                                    style="width: {{ $successRate }}%; background-color: 
                                                    {{ $successRate >= 70 ? 'var(--ios-green)' : ($successRate >= 40 ? 'var(--ios-orange)' : 'var(--ios-red)') }};" 
                                                    aria-valuenow="{{ $successRate }}" aria-valuemin="0" aria-valuemax="100">
                                                </div>
                                            </div>
                                            <span style="font-weight: 500;">{{ number_format($successRate, 1) }}%</span>
                                        </div>
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>
                    
                    <!-- 미션 완료 현황 차트 -->
                    <div class="row mb-4">
                        <div class="col-md-12">
                            <div class="card">
                                <div class="card-header" style="background-color: var(--ios-white); border-bottom: 1px solid var(--ios-gray5);">
                                    <h5 class="mb-0" style="font-weight: 600; font-size: 16px;">미션 완료 현황</h5>
                                </div>
                                <div class="card-body">
                                    <div style="height: 300px;">
                                        <canvas id="missionChart"></canvas>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- 출석 미션 상세 현황 -->
                    <div class="row mb-4">
                        <div class="col-md-12">
                            <div class="card">
                                <div class="card-header" style="background-color: var(--ios-white); border-bottom: 1px solid var(--ios-gray5);">
                                    <h5 class="mb-0" style="font-weight: 600; font-size: 16px;">미션 상세 현황</h5>
                                </div>
                                <div class="card-body">
                                    <div class="d-flex flex-wrap" style="gap: 15px;">
                                        @foreach($missions as $mission)
                                            <div style="flex: 1; min-width: 220px; max-width: 320px; background-color: var(--ios-gray6); padding: 16px; border-radius: 12px;">
                                                <div class="d-flex justify-content-between align-items-start mb-2">
                                                    <h6 style="font-weight: 600; margin: 0;">레벨 {{ $mission->level }} 미션</h6>
                                                    @if($mission->status == 'waiting')
                                                        <span class="badge" style="background-color: var(--ios-gray);">대기중</span>
                                                    @elseif($mission->status == 'started')
                                                        <span class="badge" style="background-color: var(--ios-orange);">진행중</span>
                                                    @elseif($mission->status == 'success')
                                                        <span class="badge" style="background-color: var(--ios-green);">성공</span>
                                                    @elseif($mission->status == 'acquired')
                                                        <span class="badge" style="background-color: var(--ios-purple);">보상획득</span>
                                                    @elseif($mission->status == 'failed')
                                                        <span class="badge" style="background-color: var(--ios-red);">실패</span>
                                                    @endif
                                                </div>
                                                
                                                <div style="margin-bottom: 12px;">
                                                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 4px;">
                                                        <span style="font-size: 13px; color: var(--ios-gray);">진행률</span>
                                                        <span style="font-size: 13px; font-weight: 500;">
                                                            {{ $mission->complete_mission_count }}/{{ $mission->target_mission_count }}
                                                        </span>
                                                    </div>
                                                    <div class="progress" style="height: 8px; border-radius: 10px;">
                                                        <div class="progress-bar" role="progressbar" 
                                                            style="width: {{ $mission->target_mission_count > 0 ? ($mission->complete_mission_count / $mission->target_mission_count) * 100 : 0 }}%; 
                                                            background-color: var(--ios-blue);" 
                                                            aria-valuenow="{{ $mission->complete_mission_count }}" 
                                                            aria-valuemin="0" 
                                                            aria-valuemax="{{ $mission->target_mission_count }}">
                                                        </div>
                                                    </div>
                                                </div>
                                                
                                                <div style="font-size: 14px; margin-bottom: 4px;">
                                                    <span style="color: var(--ios-gray);">보상:</span>
                                                    <span style="font-weight: 500; color: var(--ios-blue);">{{ number_format($mission->points) }} 포인트</span>
                                                </div>
                                                
                                                @if($mission->date)
                                                <div style="font-size: 13px;">
                                                    <span style="color: var(--ios-gray);">달성일:</span>
                                                    <span>{{ date('Y-m-d', strtotime($mission->date)) }}</span>
                                                </div>
                                                @endif
                                                
                                                @if($mission->target_mission_description)
                                                <div style="margin-top: 10px; font-size: 13px; border-top: 1px solid var(--ios-gray5); padding-top: 10px;">
                                                    <p style="color: var(--ios-gray); margin-bottom: 4px;">미션 설명:</p>
                                                    <p style="margin-bottom: 0;">{{ $mission->target_mission_description }}</p>
                                                </div>
                                                @endif
                                            </div>
                                        @endforeach
                                    </div>
                                    
                                    <div class="d-flex justify-content-center mt-4">
                                        <div class="ios-pagination">
                                            {{ $missions->onEachSide(1)->links('vendor.pagination.ios-styled') }}
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- 활동 타임라인 -->
                    @if($missions->count() > 0)
                    <div class="row">
                        <div class="col-md-12">
                            <div class="card">
                                <div class="card-header" style="background-color: var(--ios-white); border-bottom: 1px solid var(--ios-gray5);">
                                    <h5 class="mb-0" style="font-weight: 600; font-size: 16px;">활동 타임라인</h5>
                                </div>
                                <div class="card-body">
                                    <div class="timeline">
                                        @foreach($timelineMissions as $mission)
                                            @if($mission->date)
                                            <div class="timeline-item" style="position: relative; padding-left: 30px; padding-bottom: 20px; border-left: 2px solid var(--ios-gray5);">
                                                <div style="position: absolute; left: -10px; width: 20px; height: 20px; border-radius: 50%; 
                                                    background-color: 
                                                    @if($mission->status == 'success' || $mission->status == 'acquired')
                                                        var(--ios-green)
                                                    @elseif($mission->status == 'failed')
                                                        var(--ios-red)
                                                    @elseif($mission->status == 'started')
                                                        var(--ios-orange)
                                                    @else
                                                        var(--ios-gray)
                                                    @endif
                                                ">
                                                </div>
                                                <div style="padding: 10px 15px; background-color: var(--ios-gray6); border-radius: 8px;">
                                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                                        <h6 style="font-weight: 600; margin: 0;">레벨 {{ $mission->level }} 미션 
                                                            @if($mission->status == 'success')
                                                                성공
                                                            @elseif($mission->status == 'acquired')
                                                                보상 획득
                                                            @elseif($mission->status == 'failed')
                                                                실패
                                                            @elseif($mission->status == 'started')
                                                                시작
                                                            @elseif($mission->status == 'waiting')
                                                                대기
                                                            @endif
                                                        </h6>
                                                        <span style="font-size: 13px; color: var(--ios-gray);">{{ date('Y-m-d H:i', strtotime($mission->date)) }}</span>
                                                    </div>
                                                    
                                                    @if($mission->status == 'success' || $mission->status == 'acquired')
                                                        <p style="margin-bottom: 0; font-size: 14px;">
                                                            <span style="color: var(--ios-green); font-weight: 500;">+{{ number_format($mission->points) }} 포인트</span> 획득했습니다.
                                                        </p>
                                                    @elseif($mission->status == 'failed')
                                                        <p style="margin-bottom: 0; font-size: 14px; color: var(--ios-red);">
                                                            미션 실패: {{ $mission->fail_reason ?? '시간 초과' }}
                                                        </p>
                                                    @else
                                                        <p style="margin-bottom: 0; font-size: 14px;">
                                                            {{ $mission->target_mission_description ?? '미션을 진행 중입니다.' }}
                                                        </p>
                                                    @endif
                                                </div>
                                            </div>
                                            @endif
                                        @endforeach
                                    </div>
                                    
                                    <div class="d-flex justify-content-center mt-4">
                                        <div class="ios-pagination">
                                            {{ $timelineMissions->onEachSide(1)->links('vendor.pagination.ios-styled') }}
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    @endif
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
            teal: '#5AC8FA',
            gray: '#8E8E93'
        };
        
        // 미션 상태별 통계
        const statusCounts = {
            waiting: {{ $missions->where('status', 'waiting')->count() }},
            started: {{ $missions->where('status', 'started')->count() }},
            success: {{ $missions->where('status', 'success')->count() }},
            acquired: {{ $missions->where('status', 'acquired')->count() }},
            failed: {{ $missions->where('status', 'failed')->count() }}
        };
        
        // 전체 미션 통계
        const missionTotal = {{ $missionStats->total_missions ?? 0 }};
        const missionCompleted = {{ $missionStats->completed_missions ?? 0 }};
        
        // 미션 차트
        const missionCtx = document.getElementById('missionChart').getContext('2d');
        new Chart(missionCtx, {
            type: 'bar',
            data: {
                labels: ['전체 미션', '완료한 미션', '대기중', '진행중', '성공', '보상획득', '실패'],
                datasets: [{
                    label: '미션 수',
                    data: [
                        missionTotal,
                        missionCompleted,
                        statusCounts.waiting,
                        statusCounts.started,
                        statusCounts.success,
                        statusCounts.acquired,
                        statusCounts.failed
                    ],
                    backgroundColor: [
                        iosColors.blue,
                        iosColors.teal,
                        iosColors.gray,
                        iosColors.orange,
                        iosColors.green,
                        iosColors.purple,
                        iosColors.red
                    ],
                    borderColor: [
                        iosColors.blue,
                        iosColors.teal,
                        iosColors.gray,
                        iosColors.orange,
                        iosColors.green,
                        iosColors.purple,
                        iosColors.red
                    ],
                    borderWidth: 1,
                    borderRadius: 6,
                    maxBarThickness: 50
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: false
                    },
                    tooltip: {
                        backgroundColor: 'rgba(0, 0, 0, 0.7)',
                        titleFont: {
                            size: 14,
                            weight: 'bold'
                        },
                        bodyFont: {
                            size: 13
                        },
                        cornerRadius: 8,
                        padding: 10
                    }
                },
                scales: {
                    x: {
                        grid: {
                            display: false
                        }
                    },
                    y: {
                        beginAtZero: true,
                        ticks: {
                            precision: 0
                        },
                        grid: {
                            color: 'rgba(0, 0, 0, 0.05)'
                        }
                    }
                }
            }
        });
    });
</script>
@endsection 