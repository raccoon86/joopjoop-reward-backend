@extends('layouts.app')

@section('content')
<div class="container">
    <div class="row justify-content-center mb-3">
        <div class="col-md-12">
            <div class="card ios-card shadow-sm">
                <div class="card-header ios-card-header d-flex justify-content-between align-items-center py-2">
                    <h3 class="mb-0" style="font-weight: 600; font-size: 18px;">출석체크 이벤트 상세 통계</h3>
                    <a href="{{ route('attendance-statistics.index') }}" class="btn btn-sm btn-outline-secondary py-1 px-2" style="border-radius: 15px; font-size: 12px;">
                        <span class="sidebar-icon" style="margin-right: 2px; font-size: 12px;">arrow_back_ios</span>
                        목록으로
                    </a>
                </div>
                <div class="card-body p-3">
                    <!-- 이벤트 기본 정보 -->
                    <div class="row mb-3">
                        <div class="col-md-12">
                            <div class="ios-stat-card" style="background-color: var(--ios-gray6); padding: 15px; border-radius: 12px;">
                                <div class="row">
                                    <div class="col-md-4 mb-2">
                                        <p style="color: var(--ios-gray); font-size: 13px; margin-bottom: 3px;">이벤트명</p>
                                        <p style="font-size: 15px; font-weight: 600; margin-bottom: 0;">{{ $event->title }}</p>
                                    </div>
                                    <div class="col-md-4 mb-2">
                                        <p style="color: var(--ios-gray); font-size: 13px; margin-bottom: 3px;">기간</p>
                                        <p style="font-size: 15px; margin-bottom: 0;">
                                            {{ $event->start_date ? date('Y-m-d', strtotime($event->start_date)) : '미정' }}
                                            ~
                                            {{ $event->end_date ? date('Y-m-d', strtotime($event->end_date)) : '미정' }}
                                        </p>
                                    </div>
                                    <div class="col-md-4 mb-2">
                                        <p style="color: var(--ios-gray); font-size: 13px; margin-bottom: 3px;">상태</p>
                                        <div style="display: flex; align-items: center;">
                                            @if($event->is_active)
                                                <div style="width: 10px; height: 10px; border-radius: 50%; background-color: var(--ios-green); margin-right: 6px;"></div>
                                                <p style="font-size: 15px; font-weight: 500; margin: 0;">활성</p>
                                            @else
                                                <div style="width: 10px; height: 10px; border-radius: 50%; background-color: var(--ios-gray); margin-right: 6px;"></div>
                                                <p style="font-size: 15px; font-weight: 500; margin: 0;">비활성</p>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- 통계 요약 -->
                    <div class="row mb-3">
                        <div class="col-md-3 mb-2">
                            <div class="ios-stat-card" style="background-color: var(--ios-gray6); padding: 15px; border-radius: 12px; height: 100%;">
                                <p style="color: var(--ios-gray); font-size: 13px; margin-bottom: 3px;">총 참여자 수</p>
                                <h3 style="font-size: 20px; font-weight: 600; color: var(--ios-blue); margin: 0;">{{ number_format($totalParticipants) }}명</h3>
                            </div>
                        </div>
                        <div class="col-md-3 mb-2">
                            <div class="ios-stat-card" style="background-color: var(--ios-gray6); padding: 15px; border-radius: 12px; height: 100%;">
                                <p style="color: var(--ios-gray); font-size: 13px; margin-bottom: 3px;">완료율</p>
                                <h3 style="font-size: 20px; font-weight: 600; color: var(--ios-green); margin: 0;">{{ number_format($completionRate, 1) }}%</h3>
                            </div>
                        </div>
                        <div class="col-md-3 mb-2">
                            <div class="ios-stat-card" style="background-color: var(--ios-gray6); padding: 15px; border-radius: 12px; height: 100%;">
                                <p style="color: var(--ios-gray); font-size: 13px; margin-bottom: 3px;">평균 참여 기간</p>
                                <h3 style="font-size: 20px; font-weight: 600; color: var(--ios-orange); margin: 0;">{{ number_format($averageDuration, 1) }}일</h3>
                            </div>
                        </div>
                        <div class="col-md-3 mb-2">
                            <div class="ios-stat-card" style="background-color: var(--ios-gray6); padding: 15px; border-radius: 12px; height: 100%;">
                                <p style="color: var(--ios-gray); font-size: 13px; margin-bottom: 3px;">총 지급 포인트</p>
                                <h3 style="font-size: 20px; font-weight: 600; color: var(--ios-purple); margin: 0;">{{ number_format($totalPoints) }}P</h3>
                            </div>
                        </div>
                    </div>
                    
                    <!-- 상태별 참여자 차트 -->
                    <div class="row mb-3">
                        <div class="col-md-6 mb-3">
                            <div class="card ios-card shadow-sm">
                                <div class="card-body p-3">
                                    <h5 class="card-title ios-card-title mb-2">참여자 상태별 분포</h5>
                                    <div class="chart-container" style="position: relative; height: 150px;">
                                        <canvas id="statusChart" height="150"></canvas>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6 mb-3">
                            <div class="card ios-card shadow-sm">
                                <div class="card-body p-3">
                                    <h5 class="card-title ios-card-title mb-2">일별 이벤트 참여 추이</h5>
                                    <div class="chart-container" style="position: relative; height: 150px;">
                                        <canvas id="dailyChart" height="150"></canvas>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- 레벨별 완료율 -->
                    <div class="row mb-3">
                        <div class="col-md-12">
                            <div class="card ios-card shadow-sm">
                                <div class="card-header ios-card-header py-2">
                                    <h5 class="mb-0" style="font-weight: 600; font-size: 16px;">레벨별 완료율</h5>
                                </div>
                                <div class="card-body p-3">
                                    <div class="table-responsive">
                                        <table class="table table-sm">
                                            <thead>
                                                <tr>
                                                    <th style="width: 10%; font-size: 13px; font-weight: 600;">레벨</th>
                                                    <th style="width: 20%; font-size: 13px; font-weight: 600;">참여자 수</th>
                                                    <th style="width: 20%; font-size: 13px; font-weight: 600;">완료자 수</th>
                                                    <th style="width: 50%; font-size: 13px; font-weight: 600;">완료율</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @foreach($levelCompletionRates as $level => $data)
                                                <tr>
                                                    <td style="font-weight: 500; font-size: 13px;">레벨 {{ $level }}</td>
                                                    <td style="font-size: 13px;">{{ number_format($data['total']) }}명</td>
                                                    <td style="font-size: 13px;">{{ number_format($data['completed']) }}명</td>
                                                    <td>
                                                        <div class="d-flex align-items-center">
                                                            <div class="progress" style="width: 70%; height: 6px; border-radius: 8px;">
                                                                <div class="progress-bar" role="progressbar" 
                                                                    style="width: {{ $data['rate'] }}%; background-color: 
                                                                    {{ $data['rate'] >= 70 ? 'var(--ios-green)' : ($data['rate'] >= 40 ? 'var(--ios-orange)' : 'var(--ios-red)') }};" 
                                                                    aria-valuenow="{{ $data['rate'] }}" aria-valuemin="0" aria-valuemax="100">
                                                                </div>
                                                            </div>
                                                            <span class="ms-2" style="font-weight: 500; font-size: 13px;">{{ number_format($data['rate'], 1) }}%</span>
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
                    
                    <!-- 참여자 목록 -->
                    <div class="row mb-3">
                        <div class="col-md-12">
                            <div class="card ios-card shadow-sm">
                                <div class="card-header ios-card-header d-flex justify-content-between align-items-center py-2">
                                    <h5 class="mb-0" style="font-weight: 600; font-size: 16px;">참여자 목록</h5>
                                    <div class="d-flex">
                                        <input type="text" id="userSearch" class="form-control me-2" placeholder="사용자 검색..." style="border-radius: 15px; padding: 5px 12px; border: 1px solid var(--ios-gray5); font-size: 13px;">
                                        <select id="statusFilter" class="form-select" style="border-radius: 15px; padding: 5px 12px; border: 1px solid var(--ios-gray5); width: auto; font-size: 13px;">
                                            <option value="">전체 상태</option>
                                            <option value="waiting">대기중</option>
                                            <option value="started">진행중</option>
                                            <option value="success">성공</option>
                                            <option value="failed">실패</option>
                                            <option value="completed">완료</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="card-body p-3">
                                    <div class="table-responsive">
                                        <table class="table table-hover table-sm" id="participantsTable">
                                            <thead>
                                                <tr>
                                                    <th style="font-size: 13px; font-weight: 600;">사용자</th>
                                                    <th style="font-size: 13px; font-weight: 600;">상태</th>
                                                    <th style="font-size: 13px; font-weight: 600;">시작일</th>
                                                    <th style="font-size: 13px; font-weight: 600;">종료일</th>
                                                    <th style="font-size: 13px; font-weight: 600;">참여 기간</th>
                                                    <th style="font-size: 13px; font-weight: 600;">미션 수행</th>
                                                    <th style="font-size: 13px; font-weight: 600;">최근 수행일</th>
                                                    <th style="font-size: 13px; font-weight: 600;">획득 포인트</th>
                                                    <th style="font-size: 13px; font-weight: 600;">상세보기</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @foreach($participants as $participant)
                                                <tr data-status="{{ $participant->status }}">
                                                    <td style="font-size: 13px; vertical-align: middle;">
                                                        @if($participant->user)
                                                            <div class="d-flex align-items-center">
                                                                <div style="width: 28px; height: 28px; border-radius: 50%; background-color: var(--ios-blue); display: flex; align-items: center; justify-content: center; margin-right: 8px; box-shadow: 0 1px 3px rgba(0,0,0,0.1);" class="user-avatar-sm" data-username="{{ $participant->user->name }}">
                                                                    <span style="color: white; font-weight: 600; font-size: 12px; text-transform: uppercase;">{{ substr($participant->user->name, 0, 1) }}</span>
                                                                </div>
                                                                <span>{{ $participant->user->name }}</span>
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
                                                        @if($participant->status == 'waiting')
                                                            <span class="badge" style="background-color: var(--ios-gray); font-size: 11px;">대기중</span>
                                                        @elseif($participant->status == 'started')
                                                            <span class="badge" style="background-color: var(--ios-orange); font-size: 11px;">진행중</span>
                                                        @elseif($participant->status == 'success')
                                                            <span class="badge" style="background-color: var(--ios-green); font-size: 11px;">성공</span>
                                                        @elseif($participant->status == 'failed')
                                                            <span class="badge" style="background-color: var(--ios-red); font-size: 11px;">실패</span>
                                                        @elseif($participant->status == 'acquired')
                                                            <span class="badge" style="background-color: var(--ios-purple); font-size: 11px;">획득</span>
                                                        @endif
                                                    </td>
                                                    <td style="font-size: 13px; vertical-align: middle;">{{ $participant->start_date ? date('Y-m-d', strtotime($participant->start_date)) : '-' }}</td>
                                                    <td style="font-size: 13px; vertical-align: middle;">{{ $participant->end_date ? date('Y-m-d', strtotime($participant->end_date)) : '-' }}</td>
                                                    <td style="font-size: 13px; vertical-align: middle;">
                                                        @if($participant->start_date && $participant->end_date)
                                                            {{ date_diff(date_create($participant->start_date), date_create($participant->end_date))->days + 1 }}일
                                                        @elseif($participant->start_date)
                                                            {{ date_diff(date_create($participant->start_date), date_create())->days + 1 }}일 (진행중)
                                                        @else
                                                            -
                                                        @endif
                                                    </td>
                                                    <td style="font-size: 13px; vertical-align: middle;">
                                                        @if(isset($userMissionStats[$participant->user_id]))
                                                            {{ number_format($userMissionStats[$participant->user_id]['mission_count']) }}회
                                                        @else
                                                            0회
                                                        @endif
                                                    </td>
                                                    <td style="font-size: 13px; vertical-align: middle;">
                                                        @if(isset($userMissionStats[$participant->user_id]) && $userMissionStats[$participant->user_id]['last_mission_date'])
                                                            {{ date('Y-m-d', strtotime($userMissionStats[$participant->user_id]['last_mission_date'])) }}
                                                        @else
                                                            -
                                                        @endif
                                                    </td>
                                                    <td style="font-size: 13px; vertical-align: middle;">{{ number_format($participant->points) }}P</td>
                                                    <td style="vertical-align: middle;">
                                                        @if($participant->user)
                                                        <a href="{{ route('attendance-statistics.user-details', $participant->user_id) }}" class="btn btn-sm btn-primary py-1 px-2" style="border-radius: 15px; font-size: 11px;">
                                                            <span class="sidebar-icon" style="margin-right: 2px; font-size: 12px;">visibility</span>
                                                            상세
                                                        </a>
                                                        @endif
                                                    </td>
                                                </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                    
                                    <div id="no-results-message" class="alert alert-info d-none" style="margin-top: 15px; display: flex; align-items: center;">
                                        <span class="sidebar-icon" style="margin-right: 10px; font-size: 24px;">info</span>
                                        <div>검색 결과가 없습니다.</div>
                                    </div>
                                    
                                    <div class="d-flex justify-content-center mt-3">
                                        <div class="ios-pagination">
                                            {{ $participants->onEachSide(1)->appends(['status' => request('status'), 'search' => request('search')])->links('vendor.pagination.ios-styled') }}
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
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
    document.addEventListener('DOMContentLoaded', function() {
        // 참여자 필터링 기능
        const statusFilter = document.getElementById('statusFilter');
        const userSearch = document.getElementById('userSearch');
        const participantRows = document.querySelectorAll('#participantsTable tbody tr');
        
        // URL에서 파라미터 가져오기
        const urlParams = new URLSearchParams(window.location.search);
        const urlStatus = urlParams.get('status');
        const urlSearch = urlParams.get('search');
        
        // URL 파라미터가 있으면 초기 상태 설정
        if (urlStatus) {
            statusFilter.value = urlStatus;
        }
        
        if (urlSearch) {
            userSearch.value = urlSearch;
        }
        
        // 초기 상태에서 필터 적용
        if (urlStatus || urlSearch) {
            filterParticipants();
        }
        
        // 상태 필터 변경 이벤트
        statusFilter.addEventListener('change', function() {
            filterParticipants();
            updateUrlParams();
        });
        
        // 사용자 검색 입력 이벤트
        userSearch.addEventListener('input', function() {
            filterParticipants();
            
            // URL 파라미터 업데이트 (타이핑 완료 후 500ms 후에 업데이트)
            clearTimeout(searchTimeout);
            searchTimeout = setTimeout(function() {
                updateUrlParams();
            }, 500);
        });
        
        let searchTimeout;
        
        // URL 파라미터 업데이트 함수
        function updateUrlParams() {
            const url = new URL(window.location);
            
            // 상태 파라미터 설정
            if (statusFilter.value) {
                url.searchParams.set('status', statusFilter.value);
            } else {
                url.searchParams.delete('status');
            }
            
            // 검색어 파라미터 설정
            if (userSearch.value) {
                url.searchParams.set('search', userSearch.value);
            } else {
                url.searchParams.delete('search');
            }
            
            // URL 업데이트 (페이지 새로고침 없이)
            window.history.pushState({}, '', url);
        }
        
        // 필터 적용 함수
        function filterParticipants() {
            const statusValue = statusFilter.value;
            const searchValue = userSearch.value.toLowerCase();
            const noResultsMessage = document.getElementById('no-results-message');
            let visibleCount = 0;
            
            participantRows.forEach(row => {
                const status = row.getAttribute('data-status');
                const userName = row.querySelector('td:first-child').textContent.toLowerCase();
                
                // 상태 필터링 (전체 상태인 경우 모든 행 표시)
                const statusMatch = !statusValue || status === statusValue;
                
                // 사용자 이름 검색
                const searchMatch = !searchValue || userName.includes(searchValue);
                
                // 두 필터 모두 만족하는 경우에만 행 표시
                if (statusMatch && searchMatch) {
                    row.style.display = '';
                    visibleCount++;
                } else {
                    row.style.display = 'none';
                }
            });
            
            // 결과가 없을 때 메시지 표시
            if (visibleCount === 0) {
                noResultsMessage.classList.remove('d-none');
            } else {
                noResultsMessage.classList.add('d-none');
            }
        }
        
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
        
        // 상태별 참여자 분포 차트
        const statusCtx = document.getElementById('statusChart').getContext('2d');
        const statusChart = new Chart(statusCtx, {
            type: 'doughnut',
            data: {
                labels: ['대기중', '진행중', '성공', '실패', '완료'],
                datasets: [{
                    data: [
                        {{ $statusCounts['waiting'] ?? 0 }}, 
                        {{ $statusCounts['started'] ?? 0 }}, 
                        {{ $statusCounts['success'] ?? 0 }}, 
                        {{ $statusCounts['failed'] ?? 0 }}, 
                        {{ $statusCounts['completed'] ?? 0 }}
                    ],
                    backgroundColor: [
                        iosColors.gray,
                        iosColors.orange,
                        iosColors.green,
                        iosColors.red,
                        iosColors.purple
                    ],
                    borderColor: '#FFFFFF',
                    borderWidth: 1,
                    borderRadius: 4,
                    hoverOffset: 4
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '60%',
                layout: {
                    padding: {
                        top: 5,
                        bottom: 0,
                        left: 5,
                        right: 5
                    }
                },
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: {
                            boxWidth: 12,
                            padding: 10,
                            font: {
                                size: 11
                            }
                        }
                    },
                    tooltip: {
                        backgroundColor: 'rgba(0, 0, 0, 0.7)',
                        titleFont: {
                            size: 12,
                            weight: 'bold'
                        },
                        bodyFont: {
                            size: 11
                        },
                        cornerRadius: 8,
                        padding: 8,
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
                    duration: 800,
                    easing: 'easeOutCubic'
                }
            }
        });
        
        // 일별 참여 추이 차트
        const dailyCtx = document.getElementById('dailyChart').getContext('2d');
        const dailyChart = new Chart(dailyCtx, {
            type: 'line',
            data: {
                labels: {!! json_encode($dailyStats->pluck('date')) !!},
                datasets: [{
                    label: '신규 참여자',
                    data: {!! json_encode($dailyStats->pluck('count')) !!},
                    backgroundColor: 'rgba(0, 122, 255, 0.1)',
                    borderColor: iosColors.blue,
                    borderWidth: 2,
                    pointBackgroundColor: iosColors.blue,
                    pointBorderColor: '#FFFFFF',
                    pointBorderWidth: 1,
                    pointRadius: 3,
                    pointHoverRadius: 5,
                    fill: true,
                    tension: 0.3
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                layout: {
                    padding: {
                        top: 5,
                        bottom: 0,
                        left: 5,
                        right: 5
                    }
                },
                scales: {
                    x: {
                        grid: {
                            color: 'rgba(0, 0, 0, 0.05)',
                            drawBorder: false
                        },
                        ticks: {
                            font: {
                                size: 10
                            },
                            maxRotation: 45,
                            minRotation: 45
                        }
                    },
                    y: {
                        beginAtZero: true,
                        grid: {
                            color: 'rgba(0, 0, 0, 0.05)',
                            drawBorder: false
                        },
                        ticks: {
                            precision: 0,
                            font: {
                                size: 10
                            }
                        }
                    }
                },
                plugins: {
                    legend: {
                        display: false
                    },
                    tooltip: {
                        backgroundColor: 'rgba(0, 0, 0, 0.7)',
                        titleFont: {
                            size: 12,
                            weight: 'bold'
                        },
                        bodyFont: {
                            size: 11
                        },
                        cornerRadius: 8,
                        padding: 8,
                        callbacks: {
                            label: function(context) {
                                return `참여자: ${context.raw}명`;
                            }
                        }
                    }
                }
            }
        });
        
        // 페이지네이션 스크롤 위치 유지 기능
        if (performance.navigation.type == 1) {
            // 페이지 새로고침 시 저장된 스크롤 위치 복원
            if (sessionStorage.getItem('scrollPosition')) {
                window.scrollTo(0, sessionStorage.getItem('scrollPosition'));
            }
        }
        
        // 페이지네이션 링크 클릭 시 현재 스크롤 위치 저장
        document.querySelectorAll('.pagination a').forEach(link => {
            link.addEventListener('click', function() {
                sessionStorage.setItem('scrollPosition', window.pageYOffset);
            });
        });
        
        // 필터 버튼 클릭 시 현재 스크롤 위치 저장
        document.querySelectorAll('.status-filter').forEach(button => {
            button.addEventListener('click', function() {
                sessionStorage.setItem('scrollPosition', window.pageYOffset);
            });
        });
        
        // 검색창 폼 제출 시 현재 스크롤 위치 저장
        document.querySelector('form').addEventListener('submit', function() {
            sessionStorage.setItem('scrollPosition', window.pageYOffset);
        });
    });
</script>
@endsection 