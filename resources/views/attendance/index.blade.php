@extends('layouts.app')

@section('content')
<div class="row">
    <div class="col-12">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">
                    <span class="icon" style="vertical-align: middle; margin-right: 8px;">calendar_today</span>
                    출석체크
                </h5>
            </div>
            <div class="card-body">
                @if (session('success'))
                    <div class="alert alert-success">
                        <span class="icon">check_circle</span>
                        {{ session('success') }}
                    </div>
                @endif

                @if (session('error'))
                    <div class="alert alert-danger">
                        <span class="icon">error</span>
                        {{ session('error') }}
                    </div>
                @endif

                @guest
                    <div class="alert alert-warning">
                        <span class="icon">lock</span>
                        출석체크를 시작하려면 <a href="{{ route('login') }}" class="alert-link">로그인</a>이 필요합니다.
                    </div>
                @else
                    @if ($eventStatus)
                        <div class="card mb-4">
                            <div class="card-header">
                                <h5 class="mb-0">
                                    <span class="icon" style="vertical-align: middle; margin-right: 8px;">info</span>
                                    이벤트 상태
                                </h5>
                            </div>
                            <div class="card-body">
                                <div class="row align-items-center">
                                    <div class="col-md-6">
                                        <h6>현재 상태:</h6>
                                        @if ($eventStatus->status === 'waiting')
                                            <span class="badge badge-secondary">
                                                <span class="icon" style="font-size: 16px; margin-right: 4px;">hourglass_empty</span>
                                                대기 중
                                            </span>
                                        @elseif ($eventStatus->status === 'started')
                                            <span class="badge badge-primary">
                                                <span class="icon" style="font-size: 16px; margin-right: 4px;">play_circle</span>
                                                진행 중
                                            </span>
                                        @elseif ($eventStatus->status === 'success')
                                            <span class="badge badge-success">
                                                <span class="icon" style="font-size: 16px; margin-right: 4px;">check_circle</span>
                                                성공
                                            </span>
                                        @elseif ($eventStatus->status === 'failed')
                                            <span class="badge badge-danger">
                                                <span class="icon" style="font-size: 16px; margin-right: 4px;">cancel</span>
                                                실패
                                            </span>
                                        @elseif ($eventStatus->status === 'completed')
                                            <span class="badge badge-success">
                                                <span class="icon" style="font-size: 16px; margin-right: 4px;">verified</span>
                                                완료 (보상 수령)
                                            </span>
                                        @endif
                                    </div>
                                    <div class="col-md-6">
                                        @if ($eventStatus->start_date)
                                            <p class="mb-1"><strong>시작일:</strong> {{ $eventStatus->start_date }}</p>
                                        @endif
                                        @if ($eventStatus->end_date)
                                            <p class="mb-0"><strong>종료일:</strong> {{ $eventStatus->end_date }}</p>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endif

                    @if (!$existsAttendanceMission)
                        <div class="text-center p-5 bg-light rounded" style="border-radius: 8px;">
                            <div class="mb-4">
                                <span class="icon" style="font-size: 64px; color: var(--primary);">calendar_month</span>
                            </div>
                            <p class="lead mb-4">출석체크를 시작하고 보상을 받으세요!</p>
                            <form action="{{ route('attendance.start') }}" method="POST">
                                @csrf
                                <button type="submit" class="btn btn-primary">
                                    <span class="icon">play_arrow</span>
                                    출석체크 시작하기
                                </button>
                            </form>
                        </div>
                    @else
                        <div class="card mb-4">
                            <div class="card-header">
                                <h5 class="mb-0">
                                    <span class="icon" style="vertical-align: middle; margin-right: 8px;">build</span>
                                    테스트 도구
                                </h5>
                            </div>
                            <div class="card-body">
                                <div class="d-flex flex-wrap gap-2">
                                    <form action="{{ route('attendance.reset') }}" method="POST">
                                        @csrf
                                        <button type="submit" class="btn btn-secondary">
                                            <span class="icon">refresh</span>
                                            출석체크 초기화
                                        </button>
                                    </form>
                                    <form action="{{ route('attendance.delete-all-missions') }}" method="POST">
                                        @csrf
                                        <button type="submit" class="btn btn-danger" onclick="return confirm('모든 미션 데이터를 삭제하시겠습니까?');">
                                            <span class="icon">delete</span>
                                            모든 미션 삭제
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>

                        <div class="card">
                            <div class="card-header">
                                <h5 class="mb-0">
                                    <span class="icon" style="vertical-align: middle; margin-right: 8px;">assignment</span>
                                    출석체크 미션 현황
                                </h5>
                            </div>
                            <div class="card-body">
                                <div class="table-responsive">
                                    <table class="table">
                                        <thead>
                                            <tr>
                                                <th>레벨</th>
                                                <th>상태</th>
                                                <th>진행률</th>
                                                <th>보상</th>
                                                <th>날짜</th>
                                                <th>테스트</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach ($attendanceMissions as $mission)
                                                <tr>
                                                    <td class="text-center">
                                                        <span class="badge badge-primary">{{ $mission->level }}</span>
                                                    </td>
                                                    <td>
                                                        @if ($mission->status === 'success')
                                                            <span class="badge badge-success">
                                                                <span class="icon" style="font-size: 16px; margin-right: 4px;">check_circle</span>
                                                                완료
                                                            </span>
                                                        @elseif ($mission->status === 'started')
                                                            <span class="badge badge-primary">
                                                                <span class="icon" style="font-size: 16px; margin-right: 4px;">play_circle</span>
                                                                진행중
                                                            </span>
                                                        @elseif ($mission->status === 'failed')
                                                            <span class="badge badge-danger">
                                                                <span class="icon" style="font-size: 16px; margin-right: 4px;">cancel</span>
                                                                실패
                                                            </span>
                                                        @else
                                                            <span class="badge badge-secondary">
                                                                <span class="icon" style="font-size: 16px; margin-right: 4px;">pause_circle</span>
                                                                대기중
                                                            </span>
                                                        @endif
                                                    </td>
                                                    <td>
                                                        <div class="progress">
                                                            <div class="progress-bar" role="progressbar" style="width: {{ ($mission->complete_mission_count / $mission->target_mission_count) * 100 }}%" aria-valuenow="{{ $mission->complete_mission_count }}" aria-valuemin="0" aria-valuemax="{{ $mission->target_mission_count }}"></div>
                                                        </div>
                                                        <small>{{ $mission->complete_mission_count ?? 0 }} / {{ $mission->target_mission_count }}</small>
                                                    </td>
                                                    <td class="text-center">
                                                        <span class="badge badge-warning">
                                                            <span class="icon" style="font-size: 16px; margin-right: 4px;">stars</span>
                                                            {{ $mission->points }}
                                                        </span>
                                                    </td>
                                                    <td>{{ $mission->date }}</td>
                                                    <td>
                                                        @if ($mission->status === 'started' || $mission->status === 'success')
                                                            <form action="{{ route('attendance.perform-test', $mission->id) }}" method="POST" class="d-inline">
                                                                @csrf
                                                                <button type="submit" class="btn btn-primary btn-sm" onclick="runScheduler(event, this)">
                                                                    <span class="icon" style="font-size: 16px;">play_circle</span>
                                                                    테스트 시작
                                                                </button>
                                                            </form>
                                                        @endif
                                                    </td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>

                        <div class="text-center mt-4">
                            <form action="{{ route('attendance.get-reward') }}" method="POST">
                                @csrf
                                <button type="submit" class="btn btn-primary" {{ $eventStatus && $eventStatus->status === 'success' ? '' : 'disabled' }}>
                                    <span class="icon">redeem</span>
                                    최종 보상 받기
                                </button>
                            </form>
                        </div>
                    @endif
                @endguest
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
    function runScheduler(event, button) {
        event.preventDefault();
        
        // 원래 폼 제출
        const form = button.closest('form');
        const csrfToken = document.querySelector('meta[name="csrf-token"]').content;
        
        // 버튼 비활성화 및 로딩 표시
        button.disabled = true;
        button.innerHTML = '<span class="icon" style="font-size: 16px;">hourglass_empty</span> 처리 중...';
        
        // 폼 데이터 준비
        const formData = new FormData(form);
        formData.append('_token', csrfToken);
        
        // 날짜 설정 요청
        fetch(form.action, {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': csrfToken,
                'Accept': 'application/json'
            },
            body: formData
        })
        .then(response => {
            if (!response.ok) {
                throw new Error('날짜 설정 요청 실패: ' + response.status);
            }
            
            // 응답이 JSON인지 확인
            const contentType = response.headers.get('content-type');
            if (!contentType || !contentType.includes('application/json')) {
                window.location.reload();
                throw new Error('응답이 JSON 형식이 아닙니다.');
            }
            
            return response.json();
        })
        .then(data => {
            if (!data.success) {
                throw new Error(data.message || '날짜 설정 실패');
            }
            
            // 날짜 설정 완료 후 스케줄러 실행
            button.innerHTML = '<span class="icon" style="font-size: 16px;">schedule</span> 스케줄러 실행 중...';
            
            // 스케줄러 실행 요청
            const schedulerData = new FormData();
            schedulerData.append('_token', csrfToken);
            
            return fetch('{{ route("attendance.run-scheduler") }}', {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': csrfToken,
                    'Accept': 'application/json'
                },
                body: schedulerData
            });
        })
        .then(response => {
            if (!response.ok) {
                throw new Error('스케줄러 실행 요청 실패: ' + response.status);
            }
            
            // 응답이 JSON인지 확인
            const contentType = response.headers.get('content-type');
            if (!contentType || !contentType.includes('application/json')) {
                window.location.reload();
                throw new Error('응답이 JSON 형식이 아닙니다.');
            }
            
            return response.json();
        })
        .then(data => {
            if (!data.success) {
                throw new Error(data.message || '스케줄러 실행 실패');
            }
            
            // 성공 메시지 표시
            button.innerHTML = '<span class="icon" style="font-size: 16px;">check_circle</span> 완료';
            
            // 1초 후 페이지 새로고침
            setTimeout(() => {
                window.location.reload();
            }, 1000);
        })
        .catch(error => {
            console.error('Error:', error);
            
            // 오류 발생 시 버튼 상태 업데이트
            button.disabled = false;
            button.innerHTML = '<span class="icon" style="font-size: 16px;">error</span> 오류 발생';
            
            // 3초 후 페이지 새로고침
            setTimeout(() => {
                window.location.reload();
            }, 3000);
        });
    }
</script>
@endpush
@endsection 