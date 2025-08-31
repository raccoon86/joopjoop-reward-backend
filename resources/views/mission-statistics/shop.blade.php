@extends('layouts.app')

@section('content')
<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-12">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span>{{ __('매장 미션 통계') }}: {{ $shop->name }}</span>
                    <a href="{{ route('mission-statistics.index') }}" class="btn btn-sm btn-secondary">{{ __('목록으로 돌아가기') }}</a>
                </div>

                <div class="card-body">
                    <div class="row mb-4">
                        <div class="col-md-3">
                            <div class="card bg-primary text-white">
                                <div class="card-body">
                                    <h5 class="card-title">{{ __('총 미션 수') }}</h5>
                                    <h2 class="card-text">{{ $totalMissions }}</h2>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="card bg-success text-white">
                                <div class="card-body">
                                    <h5 class="card-title">{{ __('완료된 미션') }}</h5>
                                    <h2 class="card-text">{{ $completedMissions }}</h2>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="card bg-info text-white">
                                <div class="card-body">
                                    <h5 class="card-title">{{ __('완료율') }}</h5>
                                    <h2 class="card-text">{{ $completionRate }}%</h2>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="card bg-warning text-white">
                                <div class="card-body">
                                    <h5 class="card-title">{{ __('오늘 완료된 미션') }}</h5>
                                    <h2 class="card-text">{{ $todayCompletedMissions }}</h2>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="row mb-4">
                        <div class="col-md-12">
                            <div class="card">
                                <div class="card-header">{{ __('일별 미션 완료 추이') }}</div>
                                <div class="card-body">
                                    <canvas id="shopDailyCompletionChart"></canvas>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-12">
                            <div class="card">
                                <div class="card-header d-flex justify-content-between align-items-center">
                                    <h5 class="mb-0">{{ __('최근 완료된 미션 목록') }}</h5>
                                    <div class="d-flex align-items-center">
                                        <span class="text-secondary me-3">
                                            {{ __('전체') }} {{ number_format($recentLogs->total()) }}개 중 
                                            {{ number_format($recentLogs->firstItem() ?? 0) }}-{{ number_format($recentLogs->lastItem() ?? 0) }}개
                                        </span>
                                        <select class="form-select form-select-sm" style="width: 70px;" onchange="window.location.href = this.value">
                                            @foreach([10, 25, 50, 100] as $size)
                                                <option value="{{ request()->fullUrlWithQuery(['per_page' => $size]) }}" 
                                                        {{ request('per_page', 10) == $size ? 'selected' : '' }}>
                                                    {{ $size }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                                <div class="card-body px-0 pb-0">
                                    <div class="table-responsive">
                                        <table class="table mb-0">
                                            <thead>
                                                <tr>
                                                    <th class="ps-4">{{ __('미션 ID') }}</th>
                                                    <th>{{ __('사용자') }}</th>
                                                    <th>{{ __('IP 주소') }}</th>
                                                    <th>{{ __('미션 타입') }}</th>
                                                    <th>{{ __('키워드') }}</th>
                                                    <th>{{ __('상태') }}</th>
                                                    <th>{{ __('정답') }}</th>
                                                    <th>{{ __('사용자 답변') }}</th>
                                                    <th class="pe-4">{{ __('완료 시간') }}</th>
                                                </tr>
                                            </thead>
                                            <tbody class="border-top-0">
                                                @foreach($recentLogs as $log)
                                                <tr>
                                                    <td class="ps-4">{{ $log->mission_id }}</td>
                                                    <td>{{ $log->user->name }} ({{ $log->user_id }})</td>
                                                    <td>{{ $log->user_ip }}</td>
                                                    <td>{{ $log->mission->missionType->name }}</td>
                                                    <td>{{ $log->keyword }}</td>
                                                    <td>
                                                        @if($log->status == 'start')
                                                            <span class="badge bg-primary">시작</span>
                                                        @elseif($log->status == 'success')
                                                            <span class="badge bg-success">완료</span>
                                                        @else
                                                            <span class="badge bg-warning">실패</span>
                                                        @endif
                                                    </td>
                                                    <td>{{ $log->mission->correct_answer ?? '-' }}</td>
                                                    <td>{{ $log->user_answer ?? '-' }}</td>
                                                    <td class="pe-4">{{ $log->created_at->format('Y-m-d H:i:s') }}</td>
                                                </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                    
                                    @if($recentLogs->hasPages())
                                    <div class="px-4 py-3 border-top d-flex justify-content-center">
                                        <nav>
                                            <ul class="pagination pagination-sm mb-0">
                                                {{-- 이전 페이지 링크 --}}
                                                @if($recentLogs->onFirstPage())
                                                    <li class="page-item disabled">
                                                        <span class="page-link border-0 bg-transparent">
                                                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M15 18l-6-6 6-6"/></svg>
                                                        </span>
                                                    </li>
                                                @else
                                                    <li class="page-item">
                                                        <a class="page-link border-0" href="{{ $recentLogs->previousPageUrl() }}" rel="prev">
                                                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M15 18l-6-6 6-6"/></svg>
                                                        </a>
                                                    </li>
                                                @endif

                                                {{-- 페이지 번호 --}}
                                                @foreach($recentLogs->getUrlRange(max($recentLogs->currentPage() - 2, 1), min($recentLogs->currentPage() + 2, $recentLogs->lastPage())) as $page => $url)
                                                    <li class="page-item {{ $recentLogs->currentPage() == $page ? 'active' : '' }}">
                                                        <a class="page-link border-0" href="{{ $url }}">{{ $page }}</a>
                                                    </li>
                                                @endforeach

                                                {{-- 다음 페이지 링크 --}}
                                                @if($recentLogs->hasMorePages())
                                                    <li class="page-item">
                                                        <a class="page-link border-0" href="{{ $recentLogs->nextPageUrl() }}" rel="next">
                                                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 18l6-6-6-6"/></svg>
                                                        </a>
                                                    </li>
                                                @else
                                                    <li class="page-item disabled">
                                                        <span class="page-link border-0 bg-transparent">
                                                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 18l6-6-6-6"/></svg>
                                                        </span>
                                                    </li>
                                                @endif
                                            </ul>
                                        </nav>
                                    </div>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="row mt-4">
                        <div class="col-md-6">
                            <div class="card">
                                <div class="card-header">{{ __('키워드별 미션 통계') }}</div>
                                <div class="card-body">
                                    <canvas id="keywordChart"></canvas>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="card">
                                <div class="card-header">{{ __('시간대별 미션 완료 통계') }}</div>
                                <div class="card-body">
                                    <canvas id="hourlyChart"></canvas>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
    document.addEventListener('DOMContentLoaded', function() {
        // 일별 미션 완료 추이 차트
        const shopDailyCompletionCtx = document.getElementById('shopDailyCompletionChart').getContext('2d');
        const shopDailyCompletionChart = new Chart(shopDailyCompletionCtx, {
            type: 'line',
            data: {
                labels: {!! json_encode($dailyLabels) !!},
                datasets: [{
                    label: '{{ __("완료된 미션") }}',
                    data: {!! json_encode($dailyCounts) !!},
                    backgroundColor: 'rgba(54, 162, 235, 0.2)',
                    borderColor: 'rgba(54, 162, 235, 1)',
                    borderWidth: 2,
                    tension: 0.1
                }]
            },
            options: {
                responsive: true,
                scales: {
                    y: {
                        beginAtZero: true
                    }
                },
                plugins: {
                    title: {
                        display: true,
                        text: '{{ __("최근 7일간 미션 완료 추이") }}'
                    }
                }
            }
        });

        // 키워드별 미션 통계 차트
        const keywordCtx = document.getElementById('keywordChart').getContext('2d');
        const keywordChart = new Chart(keywordCtx, {
            type: 'bar',
            data: {
                labels: {!! json_encode($keywordLabels) !!},
                datasets: [{
                    label: '{{ __("미션 수") }}',
                    data: {!! json_encode($keywordCounts) !!},
                    backgroundColor: 'rgba(75, 192, 192, 0.7)',
                    borderColor: 'rgba(75, 192, 192, 1)',
                    borderWidth: 1
                }]
            },
            options: {
                responsive: true,
                scales: {
                    y: {
                        beginAtZero: true
                    }
                },
                plugins: {
                    title: {
                        display: true,
                        text: '{{ __("키워드별 미션 분포") }}'
                    }
                }
            }
        });

        // 시간대별 미션 완료 통계 차트
        const hourlyCtx = document.getElementById('hourlyChart').getContext('2d');
        const hourlyChart = new Chart(hourlyCtx, {
            type: 'bar',
            data: {
                labels: {!! json_encode($hourlyLabels) !!},
                datasets: [{
                    label: '{{ __("완료된 미션") }}',
                    data: {!! json_encode($hourlyCounts) !!},
                    backgroundColor: 'rgba(153, 102, 255, 0.7)',
                    borderColor: 'rgba(153, 102, 255, 1)',
                    borderWidth: 1
                }]
            },
            options: {
                responsive: true,
                scales: {
                    y: {
                        beginAtZero: true
                    }
                },
                plugins: {
                    title: {
                        display: true,
                        text: '{{ __("시간대별 미션 완료 통계") }}'
                    }
                }
            }
        });
    });
</script>
@endpush

<style>
.pagination {
    gap: 4px;
}

.page-link {
    padding: 4px 8px;
    color: var(--apple-text);
    border-radius: 6px;
    transition: all 0.2s ease;
}

.page-link:hover {
    background-color: var(--apple-gray);
    color: var(--apple-text);
}

.page-item.active .page-link {
    background-color: var(--apple-primary);
    color: white;
}

.page-item.disabled .page-link {
    color: var(--apple-text-secondary);
    background-color: transparent;
}

.form-select {
    border-color: var(--apple-border);
    border-radius: 6px;
    padding: 4px 24px 4px 12px;
    font-size: 14px;
    background-position: right 8px center;
    transition: all 0.2s ease;
}

.form-select:focus {
    border-color: var(--apple-primary);
    box-shadow: none;
}

.table > :not(caption) > * > * {
    padding: 12px;
}

.table > thead > tr > th {
    background-color: var(--apple-gray);
    font-weight: 500;
    color: var(--apple-text-secondary);
    border-bottom: none;
}

.table > tbody > tr > td {
    color: var(--apple-text);
    border-bottom-color: var(--apple-border);
}
</style>
@endsection
