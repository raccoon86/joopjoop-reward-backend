@extends('layouts.app')

@section('content')
<div class="container">
    <div class="row justify-content-center mb-3">
        <div class="col-md-12">
            <div class="card ios-card shadow-sm">
                <div class="card-header ios-card-header d-flex justify-content-between align-items-center py-2">
                    <h3 class="mb-0" style="font-weight: 600; font-size: 18px;">출석체크 이벤트 현황</h3>
                </div>
                <div class="card-body p-3">
                    <!-- 전체 통계 요약 카드 -->
                    <div class="row mb-3">
                        <div class="col-md-4 mb-2">
                            <div class="ios-stat-card" style="background-color: var(--ios-gray6); padding: 15px; border-radius: 12px; height: 100%;">
                                <p style="color: var(--ios-gray); font-size: 13px; margin-bottom: 4px;">전체 참여자 수</p>
                                <h2 style="font-size: 24px; font-weight: 600; color: var(--ios-black); margin-bottom: 0;">{{ number_format($totalParticipants) }}명</h2>
                            </div>
                        </div>
                        <div class="col-md-8 mb-2">
                            <div class="ios-stat-card" style="background-color: var(--ios-gray6); padding: 15px; border-radius: 12px; height: 100%;">
                                <div class="row">
                                    <div class="col-md-2 col-4 text-center mb-1">
                                        <div style="font-size: 12px; color: var(--ios-gray);">대기중</div>
                                        <div style="font-size: 16px; font-weight: 600; color: var(--ios-blue);">{{ number_format($waiting) }}</div>
                                    </div>
                                    <div class="col-md-2 col-4 text-center mb-1">
                                        <div style="font-size: 12px; color: var(--ios-gray);">진행중</div>
                                        <div style="font-size: 16px; font-weight: 600; color: var(--ios-orange);">{{ number_format($started) }}</div>
                                    </div>
                                    <div class="col-md-2 col-4 text-center mb-1">
                                        <div style="font-size: 12px; color: var(--ios-gray);">성공</div>
                                        <div style="font-size: 16px; font-weight: 600; color: var(--ios-green);">{{ number_format($success) }}</div>
                                    </div>
                                    <div class="col-md-2 col-4 text-center mb-1">
                                        <div style="font-size: 12px; color: var(--ios-gray);">실패</div>
                                        <div style="font-size: 16px; font-weight: 600; color: var(--ios-red);">{{ number_format($failed) }}</div>
                                    </div>
                                    <div class="col-md-4 col-8 text-center mb-1">
                                        <div style="font-size: 12px; color: var(--ios-gray);">완료율</div>
                                        <div style="font-size: 16px; font-weight: 600; color: var(--ios-purple);">
                                            {{ $totalParticipants > 0 ? number_format(($success + $completed) / $totalParticipants * 100, 1) : 0 }}%
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- 차트 영역 -->
                    <div class="row">
                        <div class="col-md-6 mb-4">
                            <div class="card ios-card shadow-sm">
                                <div class="card-body p-3">
                                    <h5 class="card-title ios-card-title mb-2">참여 상태 분포</h5>
                                    <div class="chart-container" style="position: relative; height: 150px;">
                                        <canvas id="statusChart" height="150"></canvas>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6 mb-4">
                            <div class="card ios-card shadow-sm">
                                <div class="card-body p-3">
                                    <h5 class="card-title ios-card-title mb-2">일별 참여자 추이</h5>
                                    <div class="chart-container" style="position: relative; height: 150px;">
                                        <canvas id="dailyChart" height="150"></canvas>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- 레벨별 성공률 -->
                    <div class="row mb-4">
                        <div class="col-md-12">
                            <div class="card">
                                <div class="card-header" style="background-color: var(--ios-white); border-bottom: 1px solid var(--ios-gray5);">
                                    <h5 class="mb-0" style="font-weight: 600; font-size: 16px;">레벨별 성공률</h5>
                                </div>
                                <div class="card-body">
                                    <div class="table-responsive">
                                        <table class="table">
                                            <thead>
                                                <tr>
                                                    <th style="width: 10%;">레벨</th>
                                                    <th style="width: 20%;">총 참여자</th>
                                                    <th style="width: 20%;">성공자</th>
                                                    <th style="width: 50%;">성공률</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @foreach($levelStats as $stat)
                                                <tr>
                                                    <td style="font-weight: 500;">{{ $stat['level'] }}</td>
                                                    <td>{{ number_format($stat['total']) }}명</td>
                                                    <td>{{ number_format($stat['success_count']) }}명</td>
                                                    <td>
                                                        <div class="d-flex align-items-center">
                                                            <div class="progress" style="width: 70%; height: 8px; border-radius: 10px;">
                                                                <div class="progress-bar" role="progressbar"
                                                                    style="width: {{ $stat['success_rate'] }}%; background-color:
                                                                    {{ $stat['success_rate'] >= 70 ? 'var(--ios-green)' : ($stat['success_rate'] >= 40 ? 'var(--ios-orange)' : 'var(--ios-red)') }};"
                                                                    aria-valuenow="{{ $stat['success_rate'] }}" aria-valuemin="0" aria-valuemax="100">
                                                                </div>
                                                            </div>
                                                            <span class="ms-2" style="font-weight: 500;">{{ $stat['success_rate'] }}%</span>
                                                        </div>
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

                    <!-- 참여자 현황 링크 카드 -->
                    <div class="row mt-4">
                        <div class="col-md-6 mb-4">
                            <div class="card">
                                <div class="card-header d-flex justify-content-between align-items-center">
                                    <h5 class="mb-0" style="font-weight: 600; font-size: 18px;">
                                        <span class="sidebar-icon" style="color: var(--ios-blue); margin-right: 8px;">people</span>
                                        최근 참여자
                                    </h5>
                                    <a href="{{ route('attendance-statistics.recent-participants') }}" class="btn btn-sm btn-outline-primary">
                                        전체보기
                                        <span class="sidebar-icon" style="font-size: 14px; margin-left: 2px;">arrow_forward_ios</span>
                                    </a>
                                </div>
                                <div class="card-body">
                                    <div class="d-flex flex-column align-items-center justify-content-center py-3">
                                        <div class="mb-3 text-center">
                                            <div style="font-size: 48px; color: var(--ios-blue);" class="mb-2">{{ $totalParticipants }}</div>
                                            <p style="font-size: 16px; color: var(--ios-gray); margin-bottom: 0;">전체 참여자</p>
                                        </div>
                                        <div class="d-flex justify-content-center mt-2 gap-2">
                                            <div class="text-center px-3">
                                                <div style="font-size: 24px; font-weight: 600; color: var(--ios-gray);">{{ $waiting }}</div>
                                                <p style="font-size: 13px; color: var(--ios-gray); margin-bottom: 0;">대기중</p>
                                            </div>
                                            <div class="text-center px-3">
                                                <div style="font-size: 24px; font-weight: 600; color: var(--ios-orange);">{{ $started }}</div>
                                                <p style="font-size: 13px; color: var(--ios-gray); margin-bottom: 0;">진행중</p>
                                            </div>
                                            <div class="text-center px-3">
                                                <div style="font-size: 24px; font-weight: 600; color: var(--ios-green);">{{ $success }}</div>
                                                <p style="font-size: 13px; color: var(--ios-gray); margin-bottom: 0;">성공</p>
                                            </div>
                                            <div class="text-center px-3">
                                                <div style="font-size: 24px; font-weight: 600; color: var(--ios-purple);">{{ $completed }}</div>
                                                <p style="font-size: 13px; color: var(--ios-gray); margin-bottom: 0;">완료</p>
                                            </div>
                                        </div>
                                        <a href="{{ route('attendance-statistics.recent-participants') }}" class="btn btn-primary mt-4">
                                            <span class="sidebar-icon" style="margin-right: 4px; font-size: 18px;">visibility</span>
                                            최근 참여자 목록 보기
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="col-md-6 mb-4">
                            <div class="card">
                                <div class="card-header d-flex justify-content-between align-items-center">
                                    <h5 class="mb-0" style="font-weight: 600; font-size: 18px;">
                                        <span class="sidebar-icon" style="color: var(--ios-red); margin-right: 8px;">error</span>
                                        실패 참여자
                                    </h5>
                                    <a href="{{ route('attendance-statistics.failed-users') }}" class="btn btn-sm btn-outline-danger">
                                        전체보기
                                        <span class="sidebar-icon" style="font-size: 14px; margin-left: 2px;">arrow_forward_ios</span>
                                    </a>
                                </div>
                                <div class="card-body">
                                    <div class="d-flex flex-column align-items-center justify-content-center py-3">
                                        <div class="mb-3 text-center">
                                            <div style="font-size: 48px; color: var(--ios-red);" class="mb-2">{{ $failed }}</div>
                                            <p style="font-size: 16px; color: var(--ios-gray); margin-bottom: 0;">실패 참여자</p>
                                        </div>
                                        <div class="d-flex justify-content-center mt-2">
                                            <div class="text-center px-4">
                                                <div style="font-size: 18px; font-weight: 600; color: var(--ios-black);">
                                                    {{ $totalParticipants > 0 ? round(($failed / $totalParticipants) * 100, 1) : 0 }}%
                                                </div>
                                                <p style="font-size: 13px; color: var(--ios-gray); margin-bottom: 0;">실패율</p>
                                            </div>
                                        </div>
                                        <a href="{{ route('attendance-statistics.failed-users') }}" class="btn btn-danger mt-4">
                                            <span class="sidebar-icon" style="margin-right: 4px; font-size: 18px;">visibility</span>
                                            실패 참여자 목록 보기
                                        </a>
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
        
        // 상태별 참여자 차트
        const statusCtx = document.getElementById('statusChart')?.getContext('2d');
        if (statusCtx) {
            new Chart(statusCtx, {
                type: 'doughnut',
                data: {
                    labels: ['대기중', '진행중', '성공', '실패', '완료'],
                    datasets: [{
                        data: [{{ $waiting }}, {{ $started }}, {{ $success }}, {{ $failed }}, {{ $completed }}],
                        backgroundColor: [
                            'var(--ios-gray)',
                            'var(--ios-orange)',
                            'var(--ios-green)',
                            'var(--ios-red)',
                            'var(--ios-purple)'
                        ],
                        borderColor: '#FFFFFF',
                        borderWidth: 2,
                        hoverOffset: 15
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    cutout: '65%',
                    plugins: {
                        legend: {
                            position: 'bottom',
                            labels: {
                                padding: 20,
                                usePointStyle: true,
                                pointStyle: 'circle'
                            }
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
                        animateRotate: true
                    }
                }
            });
        }
        
        // 일별 참여자 차트
        const dailyCtx = document.getElementById('dailyChart')?.getContext('2d');
        if (dailyCtx) {
            new Chart(dailyCtx, {
                type: 'line',
                data: {
                    labels: [
                        @foreach($dailyStats as $stat)
                        '{{ date("m/d", strtotime($stat->date)) }}',
                        @endforeach
                    ],
                    datasets: [{
                        label: '참여자 수',
                        data: [
                            @foreach($dailyStats as $stat)
                            {{ $stat->count }},
                            @endforeach
                        ],
                        backgroundColor: 'rgba(90, 200, 250, 0.3)',
                        borderColor: 'rgba(90, 200, 250, 1)',
                        borderWidth: 2,
                        tension: 0.4,
                        fill: true,
                        pointBackgroundColor: 'white',
                        pointBorderColor: 'rgba(90, 200, 250, 1)',
                        pointBorderWidth: 2,
                        pointRadius: 4,
                        pointHoverRadius: 6
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            display: false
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
        }
    });
</script>
@endsection
