@extends('layouts.app')

@section('content')
<div class="container-fluid">
    <div class="row">
        <div class="col-md-12 offset-md-2">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h1 class="h4 mb-0">{{ __('미션 로그 정보') }}</h1>
                    <a href="{{ route('mission-statistics.index') }}" class="btn btn-outline-primary">
                        {{ __('통계 대시보드') }}
                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="ms-2">
                            <path d="M5 12h14M12 5l7 7-7 7"/>
                        </svg>
                    </a>
                </div>

                <div class="card-body">
                    <!-- 필터 섹션 -->
                    <div class="filter-section mb-4">
                        <form method="GET" action="{{ route('mission-statistics.logs') }}" class="row g-3">
                            <div class="col-md-3">
                                <label for="user_ip" class="form-label text-secondary">{{ __('사용자 IP') }}</label>
                                <div class="search-input">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="search-icon">
                                        <circle cx="11" cy="11" r="8"></circle>
                                        <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                                    </svg>
                                    <input type="text" class="form-control ps-4" id="user_ip" name="user_ip" value="{{ request('user_ip') }}" placeholder="IP 주소 입력">
                                </div>
                            </div>
                            <div class="col-md-3">
                                <label for="name" class="form-label text-secondary">{{ __('사용자 이름') }}</label>
                                <div class="search-input">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="search-icon">
                                        <circle cx="11" cy="11" r="8"></circle>
                                        <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                                    </svg>
                                    <input type="text" class="form-control ps-4" id="name" name="name" value="{{ request('name') }}" placeholder="사용자 이름 입력">
                                </div>
                            </div>
                            <div class="col-md-3">
                                <label for="shop_id" class="form-label text-secondary">{{ __('상점') }}</label>
                                <select class="form-select" id="shop_id" name="shop_id">
                                    <option value="">{{ __('모든 상점') }}</option>
                                    @foreach($shops as $shop)
                                        <option value="{{ $shop->id }}" {{ request('shop_id') == $shop->id ? 'selected' : '' }}>
                                            {{ $shop->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label for="status" class="form-label text-secondary">{{ __('상태') }}</label>
                                <select class="form-select" id="status" name="status">
                                    <option value="">{{ __('모든 상태') }}</option>
                                    <option value="start" {{ request('status') == 'start' ? 'selected' : '' }}>{{ __('시작') }}</option>
                                    <option value="success" {{ request('status') == 'success' ? 'selected' : '' }}>{{ __('완료') }}</option>
                                    <option value="fail" {{ request('status') == 'fail' ? 'selected' : '' }}>{{ __('실패') }}</option>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label for="date_from" class="form-label text-secondary">{{ __('시작일') }}</label>
                                <input type="date" class="form-control" id="date_from" name="date_from" value="{{ request('date_from') }}">
                            </div>
                            <div class="col-md-3">
                                <label for="date_to" class="form-label text-secondary">{{ __('종료일') }}</label>
                                <input type="date" class="form-control" id="date_to" name="date_to" value="{{ request('date_to') }}">
                            </div>

                            <div class="col-md-3 d-flex align-items-end">
                                <button type="submit" class="btn btn-primary w-100">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                        <circle cx="11" cy="11" r="8"></circle>
                                        <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                                    </svg>
                                </button>
                            </div>
                        </form>
                    </div>

                    <!-- 정렬 및 내보내기 옵션 -->
                    <div class="mb-4 d-flex justify-content-between align-items-center">
                        <form method="GET" action="{{ route('mission-statistics.logs') }}" class="d-flex gap-2">
                            @foreach(request()->except(['sort_by', 'sort_order']) as $key => $value)
                                <input type="hidden" name="{{ $key }}" value="{{ $value }}">
                            @endforeach
                            <select class="form-select form-select-sm" name="sort_by" style="width: auto;">
                                <option value="created_at" {{ request('sort_by', 'created_at') == 'created_at' ? 'selected' : '' }}>{{ __('생성일') }}</option>
                                <option value="user_ip" {{ request('sort_by') == 'user_ip' ? 'selected' : '' }}>{{ __('IP 주소') }}</option>
                                <option value="shop_id" {{ request('sort_by') == 'shop_id' ? 'selected' : '' }}>{{ __('상점') }}</option>
                                <option value="status" {{ request('sort_by') == 'status' ? 'selected' : '' }}>{{ __('상태') }}</option>
                                <option value="duration" {{ request('sort_by') == 'duration' ? 'selected' : '' }}>{{ __('소요 시간') }}</option>
                            </select>
                            <select class="form-select form-select-sm" name="sort_order" style="width: auto;">
                                <option value="desc" {{ request('sort_order', 'desc') == 'desc' ? 'selected' : '' }}>{{ __('내림차순') }}</option>
                                <option value="asc" {{ request('sort_order') == 'asc' ? 'selected' : '' }}>{{ __('오름차순') }}</option>
                            </select>
                            <button type="submit" class="btn btn-sm btn-outline-secondary">
                                <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="me-1">
                                    <path d="M11 5h10M11 9h7M11 13h4M3 17h18M8 5v8M4 9l4-4 4 4"/>
                                </svg>
                                {{ __('정렬') }}
                            </button>
                        </form>

                        <div class="dropdown">
                            <button class="btn btn-sm btn-outline-success dropdown-toggle" type="button" id="exportDropdown" data-bs-toggle="dropdown" aria-expanded="false">
                                <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="me-1">
                                    <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                                    <polyline points="7 10 12 15 17 10"></polyline>
                                    <line x1="12" y1="15" x2="12" y2="3"></line>
                                </svg>
                                {{ __('내보내기') }}
                            </button>
                            <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="exportDropdown">
                                <li>
                                    <a class="dropdown-item d-flex align-items-center" href="#" id="exportCSV">
                                        <svg xmlns="http://www.w3.org/2000/svg" class="me-2" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                            <path d="M14 2H6a2 2 0 0 0-2 2v16c0 1.1.9 2 2 2h12a2 2 0 0 0 2-2V8l-6-6z"/>
                                            <path d="M14 3v5h5M16 13H8M16 17H8M10 9H8"/>
                                        </svg>
                                        {{ __('CSV 파일') }}
                                    </a>
                                </li>
                                <li>
                                    <a class="dropdown-item d-flex align-items-center" href="#" id="exportJSON">
                                        <svg xmlns="http://www.w3.org/2000/svg" class="me-2" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                            <path d="M14 2H6a2 2 0 0 0-2 2v16c0 1.1.9 2 2 2h12a2 2 0 0 0 2-2V8l-6-6z"/>
                                            <polyline points="14 2 14 8 20 8"/>
                                            <path d="M10 12a1 1 0 0 0-1 1v1a1 1 0 0 1-1 1 1 1 0 0 1 1 1v1a1 1 0 0 0 1 1M14 12a1 1 0 0 1 1 1v1a1 1 0 0 0 1 1 1 1 0 0 0-1 1v1a1 1 0 0 1-1 1"/>
                                        </svg>
                                        {{ __('JSON 파일') }}
                                    </a>
                                </li>
                            </ul>
                        </div>
                    </div>

                    <!-- 로그 테이블 -->
                    <div class="table-responsive" style="overflow-x: auto;">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>{{ __('ID') }}</th>
                                    <th>{{ __('사용자 IP') }}</th>
                                    <th>{{ __('사용자') }}</th>
                                    <th>{{ __('닉네임') }}</th>
                                    <th>{{ __('보유 포인트') }}</th>
                                    <th>{{ __('상점') }}</th>
                                    <th>{{ __('미션 ID') }}</th>
                                    <th>{{ __('미션 타입') }}</th>
                                    <th>{{ __('키워드') }}</th>
                                    <th>{{ __('상태') }}</th>
                                    <th>{{ __('사용자 답변') }}</th>
                                    <th>{{ __('생성일') }}</th>
                                    <th>{{ __('소요 시간') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($logs as $log)
                                <tr>
                                    <td>{{ $log->id }}</td>
                                    <td>{{ $log->user_ip }}</td>
                                    <td>{{ $log->user ? $log->user->name : '알 수 없음' }}</td>
                                    <td>{{ $log->user ? $log->user->nickname : '알 수 없음' }}</td>
                                    <td>{{ $log->user ? number_format($log->user->currency->points) : 0 }}</td>
                                    <td>{{ $log->shop ? $log->shop->name : '비행기' }}</td>
                                    <td>{{ $log->mission_id }}</td>
                                    <td>{{ $log->mission && $log->mission->missionType ? $log->mission->missionType->name : '알 수 없음' }}</td>
                                    <td>{{ $log->keyword }}</td>
                                    <td>
                                        @if($log->status == 'start')
                                            <span class="badge bg-primary">{{ __('시작') }}</span>
                                        @elseif($log->status == 'success')
                                            <span class="badge bg-success">{{ __('완료') }}</span>
                                        @elseif($log->status == 'fail')
                                            <span class="badge bg-danger">{{ __(key: '실패') }}</span>
                                        @else
                                            <span class="badge bg-secondary">{{ $log->status }}</span>
                                        @endif
                                    </td>
                                    <td>{{ $log->user_answer }}</td>
                                    <td>{{ $log->created_at->format('Y-m-d H:i:s') }}</td>
                                    <td>
                                        @php
                                            $duration = null;
                                            if ($log->status == 'success' || $log->status == 'fail') {
                                                // 최적화된 방식으로 시작 로그 찾기
                                                $key = $log->user_id . '_' . $log->mission_id . '_' . $log->keyword;
                                                if (isset($startLogs[$key])) {
                                                    $startTime = $startLogs[$key]['created_at'];
                                                    $endTime = $log->created_at;
                                                    $diffInSeconds = $endTime->diffInSeconds($startTime);
                                                    $duration = abs($diffInSeconds) . '초';
                                                }
                                            }
                                        @endphp
                                        @if($duration)
                                            <span class="badge bg-info">{{ $duration }}</span>
                                        @endif
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <!-- 페이지네이션 -->
                    <div class="mt-4">
                        <div class="row align-items-center">
                            <div class="col-md-4">
                                <p class="text-secondary mb-0">
                                    {{ __('전체') }} <span class="fw-bold">{{ number_format($logs->total()) }}</span>개 중
                                    <span class="fw-bold">{{ number_format($logs->firstItem() ?? 0) }}-{{ number_format($logs->lastItem() ?? 0) }}</span>개 표시
                                </p>
                            </div>
                            <div class="col-md-4 text-center">
                                <div class="pagination-wrapper">
                                    {{ $logs->appends(request()->query())->onEachSide(2)->links('pagination::bootstrap-5') }}
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="d-flex justify-content-end align-items-center">
                                    <form method="GET" action="{{ route('mission-statistics.logs') }}" class="d-flex align-items-center">
                                        @foreach(request()->except(['per_page']) as $key => $value)
                                            <input type="hidden" name="{{ $key }}" value="{{ $value }}">
                                        @endforeach
                                        <label for="per_page" class="text-secondary me-2">{{ __('페이지당 표시:') }}</label>
                                        <select class="form-select form-select-sm" id="per_page" name="per_page" style="width: 80px;" onchange="this.form.submit()">
                                            <option value="10" {{ request('per_page', 10) == 10 ? 'selected' : '' }}>10</option>
                                            <option value="25" {{ request('per_page') == 25 ? 'selected' : '' }}>25</option>
                                            <option value="50" {{ request('per_page') == 50 ? 'selected' : '' }}>50</option>
                                            <option value="100" {{ request('per_page') == 100 ? 'selected' : '' }}>100</option>
                                            <option value="100" {{ request('per_page') == 200 ? 'selected' : '' }}>200</option>
                                        </select>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- 요약 정보 -->
                    <div class="mt-4">
                        <div class="row g-4">
                            <div class="col-md-4">
                                <div class="card bg-light border-0">
                                    <div class="card-body">
                                        <div class="d-flex align-items-center">
                                            <div class="icon-wrapper me-3">
                                                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="text-primary">
                                                    <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                                                    <polyline points="17 8 12 3 7 8"></polyline>
                                                    <line x1="12" y1="3" x2="12" y2="15"></line>
                                                </svg>
                                            </div>
                                            <div>
                                                <h6 class="text-secondary mb-1">{{ __('총 로그 수') }}</h6>
                                                <p class="h4 mb-0">{{ number_format($logs->total()) }}</p>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="card bg-light border-0">
                                    <div class="card-body">
                                        <div class="d-flex align-items-center">
                                            <div class="icon-wrapper me-3">
                                                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="text-primary">
                                                    <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                                                    <circle cx="12" cy="7" r="4"></circle>
                                                </svg>
                                            </div>
                                            <div>
                                                <h6 class="text-secondary mb-1">{{ __('고유 IP 수') }}</h6>
                                                <p class="h4 mb-0">{{ number_format($logs->unique('user_ip')->count()) }}</p>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="card bg-light border-0">
                                    <div class="card-body">
                                        <div class="d-flex align-items-center">
                                            <div class="icon-wrapper me-3">
                                                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="text-primary">
                                                    <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path>
                                                    <polyline points="9 22 9 12 15 12 15 22"></polyline>
                                                </svg>
                                            </div>
                                            <div>
                                                <h6 class="text-secondary mb-1">{{ __('고유 상점 수') }}</h6>
                                                <p class="h4 mb-0">{{ number_format($logs->unique('shop_id')->count()) }}</p>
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
</div>

<style>
.icon-wrapper {
    width: 40px;
    height: 40px;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 10px;
    background-color: var(--apple-gray);
}

.search-input {
    position: relative;
}

.search-input .search-icon {
    position: absolute;
    left: 10px;
    top: 50%;
    transform: translateY(-50%);
    color: var(--apple-text-secondary);
}

.search-input .form-control {
    padding-left: 35px;
}

.btn svg {
    transition: transform 0.2s ease;
}

.btn:hover svg {
    transform: translateX(4px);
}

.card {
    transition: transform 0.2s ease, box-shadow 0.2s ease;
    border: none;
    border-radius: 12px;
}

.card-header {
    background-color: transparent;
    border-bottom: 1px solid var(--apple-border);
    padding: 1.5rem;
}

.card-body {
    padding: 1.5rem;
}

.table {
    --bs-table-hover-bg: var(--apple-gray);
}

.table thead th {
    background-color: var(--apple-gray);
    border-bottom: none;
    color: var(--apple-text-secondary);
    font-weight: 500;
    text-transform: uppercase;
    font-size: 0.75rem;
    letter-spacing: 0.5px;
}

.table tbody tr {
    border-bottom: 1px solid var(--apple-border);
}

.table tbody td {
    padding: 1rem;
    vertical-align: middle;
}

.badge {
    padding: 0.5em 0.8em;
    font-weight: 500;
    border-radius: 6px;
}

.form-control,
.form-select {
    border: 1px solid var(--apple-border);
    border-radius: 8px;
    padding: 0.5rem 1rem;
    font-size: 0.875rem;
    transition: all 0.2s ease;
}

.form-control:focus,
.form-select:focus {
    border-color: var(--apple-primary);
    box-shadow: 0 0 0 4px var(--apple-focus);
}

.dropdown-menu {
    border: none;
    box-shadow: var(--apple-shadow);
    border-radius: 12px;
    padding: 0.5rem;
}

.dropdown-item {
    border-radius: 8px;
    padding: 0.5rem 1rem;
}

.dropdown-item:hover {
    background-color: var(--apple-gray);
}

.pagination {
    --bs-pagination-color: var(--apple-text);
    --bs-pagination-bg: transparent;
    --bs-pagination-border-width: 0;
    --bs-pagination-border-color: transparent;
    --bs-pagination-hover-color: var(--apple-primary);
    --bs-pagination-hover-bg: var(--apple-gray);
    --bs-pagination-focus-color: var(--apple-primary);
    --bs-pagination-focus-bg: var(--apple-gray);
    --bs-pagination-active-color: #fff;
    --bs-pagination-active-bg: var(--apple-primary);
    --bs-pagination-disabled-color: var(--apple-text-secondary);
    --bs-pagination-disabled-bg: transparent;
}

.pagination .page-link {
    border-radius: 8px;
    margin: 0 2px;
    padding: 0.5rem 0.75rem;
    font-size: 0.875rem;
}

.bg-light {
    background-color: var(--apple-gray) !important;
}

.text-secondary {
    color: var(--apple-text-secondary) !important;
}

.border-0 {
    border: none !important;
}

.form-label {
    font-size: 0.875rem;
    margin-bottom: 0.5rem;
}

.table-responsive {
    overflow-x: auto;
    -webkit-overflow-scrolling: touch;
}

.table th, .table td {
    white-space: nowrap;
}
</style>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    // CSV 내보내기
    document.getElementById('exportCSV').addEventListener('click', function(e) {
        e.preventDefault();
        exportData('csv');
    });

    // JSON 내보내기
    document.getElementById('exportJSON').addEventListener('click', function(e) {
        e.preventDefault();
        exportData('json');
    });

    function exportData(format) {
        // 현재 필터 파라미터 가져오기
        const urlParams = new URLSearchParams(window.location.search);
        const params = {};

        // 필터 파라미터 설정
        if (urlParams.has('user_ip')) params.user_ip = urlParams.get('user_ip');
        if (urlParams.has('shop_id')) params.shop_id = urlParams.get('shop_id');
        if (urlParams.has('status')) params.status = urlParams.get('status');
        if (urlParams.has('date_from')) params.date_from = urlParams.get('date_from');
        if (urlParams.has('date_to')) params.date_to = urlParams.get('date_to');
        if (urlParams.has('sort_by')) params.sort_by = urlParams.get('sort_by');
        if (urlParams.has('sort_order')) params.sort_order = urlParams.get('sort_order');

        // 페이지 크기 설정 (내보내기는 모든 데이터를 가져옴)
        params.per_page = 1000;

        // API 엔드포인트 URL 생성
        const apiUrl = `{{ route('mission-statistics.logs-data') }}?${new URLSearchParams(params)}`;

        // 데이터 가져오기
        fetch(apiUrl)
            .then(response => response.json())
            .then(data => {
                if (format === 'csv') {
                    downloadCSV(data.data);
                } else if (format === 'json') {
                    downloadJSON(data);
                }
            })
            .catch(error => {
                console.error('데이터 가져오기 오류:', error);
                alert('데이터를 가져오는 중 오류가 발생했습니다.');
            });
    }

    function downloadCSV(data) {
        if (!data || data.length === 0) {
            alert('내보낼 데이터가 없습니다.');
            return;
        }

        // CSV 헤더 생성
        const headers = [
            'ID', '사용자 IP', '사용자 ID', '사용자 이름', '닉네임', '보유 포인트',
            '상점 ID', '상점 이름', '미션 ID', '미션 타입',
            '키워드', '상태', '사용자 답변', '생성일', '소요 시간'
        ];

        // CSV 행 생성
        const rows = data.map(item => [
            item.id,
            item.user_ip,
            item.user ? item.user.id : '',
            item.user ? item.user.name : '',
            item.user ? item.user.nickname : '',
            item.user ? item.user.points : '',
            item.shop ? item.shop.id : '',
            item.shop ? item.shop.name : '',
            item.mission.id,
            item.mission.type,
            item.keyword,
            item.status,
            item.user_answer,
            item.created_at,
            item.duration_formatted || ''
        ]);

        // CSV 문자열 생성
        let csvContent = headers.join(',') + '\n';
        rows.forEach(row => {
            // 각 필드를 따옴표로 감싸고 쉼표로 구분
            const formattedRow = row.map(field => {
                // 문자열이 아닌 경우 문자열로 변환
                const str = String(field || '');
                // 쉼표, 따옴표, 줄바꿈이 포함된 경우 따옴표로 감싸기
                if (str.includes(',') || str.includes('"') || str.includes('\n')) {
                    return `"${str.replace(/"/g, '""')}"`;
                }
                return str;
            }).join(',');
            csvContent += formattedRow + '\n';
        });

        // 파일 다운로드
        const blob = new Blob([csvContent], { type: 'text/csv;charset=utf-8;' });
        const url = URL.createObjectURL(blob);
        const link = document.createElement('a');
        link.setAttribute('href', url);
        link.setAttribute('download', `mission_logs_${new Date().toISOString().slice(0, 10)}.csv`);
        link.style.visibility = 'hidden';
        document.body.appendChild(link);
        link.click();
        document.body.removeChild(link);
    }

    function downloadJSON(data) {
        if (!data || !data.data || data.data.length === 0) {
            alert('내보낼 데이터가 없습니다.');
            return;
        }

        // JSON 문자열 생성
        const jsonContent = JSON.stringify(data, null, 2);

        // 파일 다운로드
        const blob = new Blob([jsonContent], { type: 'application/json;charset=utf-8;' });
        const url = URL.createObjectURL(blob);
        const link = document.createElement('a');
        link.setAttribute('href', url);
        link.setAttribute('download', `mission_logs_${new Date().toISOString().slice(0, 10)}.json`);
        link.style.visibility = 'hidden';
        document.body.appendChild(link);
        link.click();
        document.body.removeChild(link);
    }
});
</script>
@endpush
