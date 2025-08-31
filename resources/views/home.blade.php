@extends('layouts.app')

@section('content')
<div class="row">
    <div class="col-12 mb-4">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">
                    <span class="icon" style="vertical-align: middle; margin-right: 8px;">home</span>
                    홈
                </h5>
            </div>
            <div class="card-body">
                @if (session('status'))
                    <div class="alert alert-success">
                        <span class="icon">check_circle</span>
                        {{ session('status') }}
                    </div>
                @endif

                <div class="text-center py-4">
                    <div class="mb-4">
                        <span class="icon" style="font-size: 64px; color: var(--primary);">waving_hand</span>
                    </div>
                    <h3 class="mb-3">환영합니다!</h3>
                    <p class="lead mb-4">아래 메뉴를 선택하여 시작하세요.</p>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-12">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">
                    <span class="icon" style="vertical-align: middle; margin-right: 8px;">apps</span>
                    메뉴
                </h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6 mb-4">
                        <a href="{{ route('attendance.index') }}" class="app-card">
                            <span class="icon">calendar_today</span>
                            <span class="app-title">출석체크</span>
                            <p class="app-description">출석체크를 통해 보상을 받으세요</p>
                        </a>
                    </div>
                    @if(Route::has('mission-statistics.index'))
                    <div class="col-md-6 mb-4">
                        <a href="{{ route('mission-statistics.index') }}" class="app-card">
                            <span class="icon">bar_chart</span>
                            <span class="app-title">미션통계</span>
                            <p class="app-description">미션 통계 정보를 확인하세요</p>
                        </a>
                    </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.app-card {
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    padding: 2rem;
    background-color: var(--white);
    border-radius: 8px;
    box-shadow: var(--shadow-md);
    transition: all 0.2s ease;
    text-decoration: none;
    color: var(--secondary);
    height: 100%;
}

.app-card:hover {
    box-shadow: var(--shadow-lg);
    transform: translateY(-4px);
    color: var(--primary);
}

.app-card .icon {
    font-size: 48px;
    margin-bottom: 1rem;
    color: var(--primary);
}

.app-title {
    font-weight: 600;
    text-align: center;
    font-size: 18px;
    margin-bottom: 0.5rem;
}

.app-description {
    text-align: center;
    color: var(--gray);
    font-size: 14px;
    margin-bottom: 0;
}
</style>
@endsection
