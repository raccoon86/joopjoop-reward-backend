@extends('layouts.app')

@section('content')
    <div class="container">
        <h1>스탬프 미션 테스트 환경</h1>
        <p class="subtitle">스탬프 미션 관련 기능을 테스트하고 사용자 데이터를 관리할 수 있습니다.</p>
        
        <!-- 알림 표시 영역 -->
        <div id="notification-container"></div>
        
        <!-- 탭 네비게이션 -->
        <ul class="nav nav-tabs mb-4" id="myTab" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link active" id="probability-tab" data-bs-toggle="tab" data-bs-target="#probability" type="button" role="tab" aria-controls="probability" aria-selected="true">확률 테스트</button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="user-management-tab" data-bs-toggle="tab" data-bs-target="#user-management" type="button" role="tab" aria-controls="user-management" aria-selected="false">미션 관리</button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="winners-tab" data-bs-toggle="tab" data-bs-target="#winners" type="button" role="tab" aria-controls="winners" aria-selected="false">당첨자 목록</button>
            </li>
        </ul>
        
        <!-- 탭 콘텐츠 -->
        <div class="tab-content" id="myTabContent">
            <!-- 확률 테스트 탭 -->
            <div class="tab-pane fade show active" id="probability" role="tabpanel" aria-labelledby="probability-tab">
                <div class="card">
                    <div class="card-body">
                        <div class="alert alert-warning">
                            <strong>주의!</strong> 이 기능은 실제 사용자를 대상으로 당첨 여부를 테스트하고 당첨자는 데이터베이스에 저장됩니다. 테스트 목적으로만 사용하세요.
                        </div>
                        
                        <div class="form-group">
                            <label for="real_level">테스트 레벨</label>
                            <select id="real_level" name="real_level" class="form-select">
                                <option value="5">5단계 (1% 확률, 100명 중 1명)</option>
                                <option value="7">7단계 (0.01% 확률, 10000명 중 1명)</option>
                            </select>
                        </div>
                        
                        <div class="form-group mt-3">
                            <label for="user_count">테스트할 사용자 수</label>
                            <input type="number" id="user_count" name="user_count" value="100" min="1" max="1000" class="form-control">
                            <small class="text-muted">1~1,000명 사이 값을 입력하세요. 무작위로 선택된 사용자들에게 당첨 여부가 결정됩니다.</small>
                        </div>
                        
                        <div class="button-group mt-4">
                            <button type="button" class="primary-button" id="runRealTest">실제 테스트 실행</button>
                        </div>
                    </div>
                </div>
                
                <div class="loading-real" style="display: none;">
                    <div class="loading-spinner"></div>
                    <p>실제 사용자 테스트 중...</p>
                </div>
                
                <div class="real-results card mt-4" style="display: none;">
                    <div class="card-body">
                        <div class="result-header">
                            <h2>실제 사용자 테스트 결과</h2>
                        </div>
                        
                        <div class="result-summary">
                            <div class="summary-item">
                                <span class="summary-label">테스트 레벨:</span>
                                <span class="summary-value" id="realSummaryLevel"></span>
                            </div>
                            <div class="summary-item">
                                <span class="summary-label">테스트한 사용자 수:</span>
                                <span class="summary-value" id="testedUsersCount"></span>
                            </div>
                            <div class="summary-item">
                                <span class="summary-label">당첨자 수:</span>
                                <span class="summary-value highlight" id="winnerCount"></span>
                            </div>
                            <div class="summary-item">
                                <span class="summary-label">실제 당첨률:</span>
                                <span class="summary-value" id="actualWinRate"></span>
                            </div>
                        </div>
                        
                        <h3 style="margin-top: 32px;">당첨자 목록</h3>
                        <div class="detail-box">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>사용자 ID</th>
                                        <th>닉네임</th>
                                        <th>보상 포인트</th>
                                        <th>당첨 날짜</th>
                                    </tr>
                                </thead>
                                <tbody id="winnersList">
                                </tbody>
                            </table>
                        </div>
                        
                        <h3 style="margin-top: 32px;">테스트 상세 결과</h3>
                        <div class="detail-box">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>사용자 ID</th>
                                        <th>닉네임</th>
                                        <th>랜덤 값</th>
                                        <th>당첨 여부</th>
                                    </tr>
                                </thead>
                                <tbody id="realTestResults">
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- 미션 관리 탭 (이전 사용자 관리) -->
            <div class="tab-pane fade" id="user-management" role="tabpanel" aria-labelledby="user-management-tab">
                <div class="card">
                    <div class="card-body">
                        <h3>사용자 스탬프 미션 상태 조회</h3>
                        <div class="form-group">
                            <label for="user_id">사용자 ID</label>
                            <input type="number" id="user_id" name="user_id" class="form-control" placeholder="조회할 사용자 ID 입력">
                        </div>
                        
                        <div class="button-group mt-3">
                            <button type="button" class="primary-button" id="checkUserStatus">상태 조회</button>
                        </div>
                        
                        <div id="user-status-loading" class="loading mt-3" style="display: none;">
                            <div class="loading-spinner"></div>
                            <p>사용자 정보 조회 중...</p>
                        </div>
                        
                        <div id="user-status-result" class="mt-4" style="display: none;">
                            <h4>사용자 스탬프 미션 정보</h4>
                            <div class="table-responsive">
                                <table class="table table-bordered">
                                    <thead>
                                        <tr>
                                            <th>레벨</th>
                                            <th>상태</th>
                                            <th>미션 카운트</th>
                                            <th>완료 여부</th>
                                            <th>미션 날짜</th>
                                        </tr>
                                    </thead>
                                    <tbody id="user-missions">
                                    </tbody>
                                </table>
                            </div>
                            
                            <div class="mt-3">
                                <button type="button" class="btn btn-warning" id="resetUserMission">미션 리셋</button>
                                <button type="button" class="btn btn-success" id="startNewCycle">새 미션 테스트 시작</button>
                            </div>
                            
                            <div class="alert alert-info mt-3">
                                <strong>새 미션 테스트 시작</strong>: 기존에 완료한 미션의 날짜를 과거로 설정하고 현재 진행중인 미션을 오늘 날짜로 설정합니다. 이를 통해 7일 연속 미션을 테스트할 수 있습니다.
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- 당첨자 목록 탭 -->
            <div class="tab-pane fade" id="winners" role="tabpanel" aria-labelledby="winners-tab">
                <div class="card">
                    <div class="card-body">
                        <h3>스탬프 미션 당첨자 목록</h3>
                        
                        <div class="button-group mt-3">
                            <button type="button" class="btn btn-primary" id="loadWinners">당첨자 목록 조회</button>
                        </div>
                        
                        <div id="winners-loading" class="loading mt-3" style="display: none;">
                            <div class="loading-spinner"></div>
                            <p>당첨자 정보 조회 중...</p>
                        </div>
                        
                        <div id="winners-result" class="mt-4" style="display: none;">
                            <h4>5단계 당첨자</h4>
                            <div class="table-responsive">
                                <table class="table table-bordered">
                                    <thead>
                                        <tr>
                                            <th>ID</th>
                                            <th>사용자 ID</th>
                                            <th>닉네임</th>
                                            <th>보상 포인트</th>
                                            <th>당첨 날짜</th>
                                        </tr>
                                    </thead>
                                    <tbody id="level5-winners">
                                    </tbody>
                                </table>
                            </div>
                            
                            <h4 class="mt-4">7단계 당첨자</h4>
                            <div class="table-responsive">
                                <table class="table table-bordered">
                                    <thead>
                                        <tr>
                                            <th>ID</th>
                                            <th>사용자 ID</th>
                                            <th>닉네임</th>
                                            <th>보상 포인트</th>
                                            <th>당첨 날짜</th>
                                        </tr>
                                    </thead>
                                    <tbody id="level7-winners">
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@section('scripts')
    <style>
        :root {
            --apple-blue: #007aff;
            --apple-red: #ff3b30;
            --apple-green: #34c759;
            --apple-gray: #8e8e93;
            --apple-light-gray: #f2f2f7;
            --apple-dark-gray: #48484a;
        }
        
        /* 알림 스타일 */
        #notification-container {
            position: fixed;
            top: 20px;
            right: 20px;
            z-index: 9999;
            max-width: 350px;
        }
        
        .notification {
            padding: 15px;
            margin-bottom: 10px;
            border-radius: 8px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
            display: flex;
            align-items: center;
            justify-content: space-between;
            transition: all 0.3s ease;
            animation: slideIn 0.3s ease-out forwards;
        }
        
        @keyframes slideIn {
            from {
                transform: translateX(120%);
                opacity: 0;
            }
            to {
                transform: translateX(0);
                opacity: 1;
            }
        }
        
        @keyframes slideOut {
            from {
                transform: translateX(0);
                opacity: 1;
            }
            to {
                transform: translateX(120%);
                opacity: 0;
            }
        }
        
        .notification.success {
            background-color: rgba(52, 199, 89, 0.9);
            color: white;
        }
        
        .notification.error {
            background-color: rgba(255, 59, 48, 0.9);
            color: white;
        }
        
        .notification.info {
            background-color: rgba(0, 122, 255, 0.9);
            color: white;
        }
        
        .notification-close {
            background: none;
            border: none;
            color: white;
            font-size: 16px;
            cursor: pointer;
            margin-left: 10px;
            opacity: 0.8;
        }
        
        .notification-close:hover {
            opacity: 1;
        }
        
        .container {
            max-width: 1000px;
            margin: 0 auto;
            padding: 20px;
        }
        
        h1 {
            font-size: 32px;
            font-weight: 600;
            margin-bottom: 16px;
            text-align: center;
        }
        
        .subtitle {
            font-size: 18px;
            font-weight: 400;
            color: var(--apple-dark-gray);
            margin-bottom: 32px;
            text-align: center;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        label {
            display: block;
            font-size: 16px;
            font-weight: 500;
            margin-bottom: 8px;
        }
        
        input[type="number"], 
        input[type="text"],
        select {
            width: 100%;
            padding: 12px 16px;
            font-size: 16px;
            border: 1px solid #d2d2d7;
            border-radius: 8px;
            outline: none;
            transition: border-color 0.2s;
        }
        
        input[type="number"]:focus, 
        input[type="text"]:focus,
        select:focus {
            border-color: var(--apple-blue);
            box-shadow: 0 0 0 3px rgba(0, 122, 255, 0.1);
        }
        
        .button-group {
            display: flex;
            gap: 12px;
            margin-top: 24px;
        }
        
        button {
            padding: 12px 24px;
            font-size: 16px;
            font-weight: 500;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            transition: background-color 0.2s, transform 0.1s;
        }
        
        button:active {
            transform: scale(0.98);
        }
        
        .primary-button {
            background-color: var(--apple-blue);
            color: white;
            flex-grow: 1;
        }
        
        .primary-button:hover {
            background-color: #0062cc;
        }
        
        .reset-button {
            background-color: var(--apple-light-gray);
            color: var(--apple-dark-gray);
        }
        
        .reset-button:hover {
            background-color: #e5e5ea;
        }
        
        .loading, .loading-real {
            text-align: center;
            padding: 20px;
            display: none;
        }
        
        .loading-spinner {
            border: 4px solid rgba(0, 0, 0, 0.1);
            border-radius: 50%;
            border-top: 4px solid var(--apple-blue);
            width: 40px;
            height: 40px;
            animation: spin 1s linear infinite;
            margin: 0 auto 16px;
        }
        
        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
        
        .results, .real-results {
            display: none;
        }
        
        .result-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 16px;
        }
        
        .result-header h2 {
            font-size: 24px;
            font-weight: 600;
        }
        
        .badge {
            padding: 6px 12px;
            border-radius: 16px;
            font-size: 14px;
            font-weight: 500;
        }
        
        .badge-success {
            background-color: var(--apple-green);
            color: white;
        }
        
        .badge-danger {
            background-color: var(--apple-red);
            color: white;
        }
        
        .result-summary {
            background-color: var(--apple-light-gray);
            border-radius: 8px;
            padding: 16px;
            margin-bottom: 24px;
        }
        
        .summary-item {
            display: flex;
            justify-content: space-between;
            margin-bottom: 8px;
        }
        
        .summary-item:last-child {
            margin-bottom: 0;
        }
        
        .summary-label {
            font-weight: 500;
        }
        
        .summary-value {
            font-weight: 600;
        }
        
        .highlight {
            color: var(--apple-blue);
        }
        
        .detail-box {
            background-color: var(--apple-light-gray);
            border-radius: 8px;
            padding: 16px;
            margin-top: 24px;
            max-height: 300px;
            overflow-y: auto;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
        }
        
        th, td {
            padding: 12px 16px;
            text-align: left;
            border-bottom: 1px solid #e5e5ea;
        }
        
        th {
            font-weight: 500;
            color: var(--apple-gray);
        }
        
        tr:last-child td {
            border-bottom: none;
        }
        
        .attempts-graph {
            margin-top: 24px;
            height: 200px;
            position: relative;
        }
        
        .graph-container {
            height: 100%;
            display: flex;
            align-items: flex-end;
            position: relative;
        }
        
        .graph-bar {
            flex-grow: 1;
            background-color: var(--apple-blue);
            opacity: 0.2;
            margin: 0 1px;
            transition: height 0.5s, opacity 0.3s;
        }
        
        .graph-bar.winner {
            background-color: var(--apple-green);
            opacity: 1;
        }
        
        .graph-line {
            position: absolute;
            left: 0;
            right: 0;
            height: 1px;
            background-color: rgba(0, 0, 0, 0.1);
            display: flex;
            align-items: center;
        }
        
        .graph-line:before {
            content: attr(data-label);
            position: absolute;
            left: -50px;
            font-size: 12px;
            color: var(--apple-gray);
        }
        
        .won-indicator {
            position: absolute;
            bottom: -30px;
            font-size: 14px;
            color: var(--apple-green);
            text-align: center;
            transform: translateX(-50%);
            font-weight: 600;
        }
        
        /* 신규 스타일 추가 */
        .tab-pane {
            padding: 20px 0;
        }
        
        .nav-tabs .nav-link {
            color: var(--apple-dark-gray);
            border: none;
            border-bottom: 2px solid transparent;
            padding: 10px 20px;
            transition: all 0.2s;
        }
        
        .nav-tabs .nav-link:hover {
            border-color: var(--apple-gray);
        }
        
        .nav-tabs .nav-link.active {
            color: var(--apple-blue);
            border-bottom: 2px solid var(--apple-blue);
        }
        
        .alert {
            padding: 16px;
            border-radius: 8px;
            margin-bottom: 16px;
        }
        
        .alert-success {
            background-color: rgba(52, 199, 89, 0.1);
            border: 1px solid var(--apple-green);
            color: var(--apple-green);
        }
        
        .alert-warning {
            background-color: rgba(255, 204, 0, 0.1);
            border: 1px solid #ffcc00;
            color: #b8860b;
        }
        
        .alert-danger {
            background-color: rgba(255, 59, 48, 0.1);
            border: 1px solid var(--apple-red);
            color: var(--apple-red);
        }
        
        .btn {
            padding: 8px 16px;
            font-size: 14px;
            border-radius: 6px;
        }
        
        .btn-primary {
            background-color: var(--apple-blue);
            color: white;
        }
        
        .btn-success {
            background-color: var(--apple-green);
            color: white;
        }
        
        .btn-warning {
            background-color: #ffcc00;
            color: #333;
        }
        
        .btn-danger {
            background-color: var(--apple-red);
            color: white;
        }
        
        .status-badge {
            display: inline-block;
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 12px;
            font-weight: 500;
        }
        
        .status-waiting {
            background-color: #e5e5ea;
            color: var(--apple-dark-gray);
        }
        
        .status-in-progress {
            background-color: rgba(0, 122, 255, 0.1);
            color: var(--apple-blue);
        }
        
        .status-completed {
            background-color: rgba(52, 199, 89, 0.1);
            color: var(--apple-green);
        }
        
        .status-failed {
            background-color: rgba(255, 59, 48, 0.1);
            color: var(--apple-red);
        }
        
        /* 반응형 스타일 */
        @media (max-width: 768px) {
            .container {
                padding: 16px;
            }
            
            h1 {
                font-size: 28px;
            }
            
            .card {
                padding: 16px;
            }
            
            .button-group {
                flex-direction: column;
            }
            
            .primary-button, .reset-button {
                width: 100%;
            }
        }
    </style>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // CSRF 토큰 설정
            const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
            
            // 알림 표시 함수
            function showNotification(message, type = 'info', duration = 3000) {
                const container = document.getElementById('notification-container');
                
                // 알림 요소 생성
                const notification = document.createElement('div');
                notification.className = `notification ${type}`;
                
                // 메시지 내용
                const messageSpan = document.createElement('span');
                messageSpan.textContent = message;
                notification.appendChild(messageSpan);
                
                // 닫기 버튼
                const closeButton = document.createElement('button');
                closeButton.className = 'notification-close';
                closeButton.innerHTML = '&times;';
                closeButton.addEventListener('click', () => {
                    closeNotification(notification);
                });
                notification.appendChild(closeButton);
                
                // 알림을 컨테이너에 추가
                container.appendChild(notification);
                
                // 자동으로 알림 닫기
                setTimeout(() => {
                    closeNotification(notification);
                }, duration);
                
                return notification;
            }
            
            // 알림 닫기 함수
            function closeNotification(notification) {
                notification.style.animation = 'slideOut 0.3s ease-out forwards';
                setTimeout(() => {
                    notification.remove();
                }, 300);
            }
            
            // ------ 확률 테스트 탭 관련 코드 ------
            
            // 실제 사용자 테스트 관련 요소
            const runRealTestButton = document.getElementById('runRealTest');
            const loadingRealSection = document.querySelector('.loading-real');
            const realResultsSection = document.querySelector('.real-results');
            
            // 실제 사용자 테스트 실행
            runRealTestButton.addEventListener('click', function() {
                const level = document.getElementById('real_level').value;
                const userCount = document.getElementById('user_count').value;
                
                // 로딩 표시
                loadingRealSection.style.display = 'block';
                realResultsSection.style.display = 'none';
                
                // CSRF 토큰 확인
                if (!csrfToken) {
                    showNotification('CSRF 토큰을 찾을 수 없습니다. 페이지를 새로고침하세요.', 'error');
                    loadingRealSection.style.display = 'none';
                    return;
                }

                // API 호출
                fetch('/stamp-mission/test-with-real-users', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({
                        level: parseInt(level),
                        user_count: parseInt(userCount)
                    })
                })
                .then(response => {
                    if (!response.ok) {
                        return response.json().then(errorData => {
                            throw new Error(errorData.message || '테스트 실행 중 오류가 발생했습니다');
                        });
                    }
                    return response.json();
                })
                .then(data => {
                    console.log('실제 테스트 응답:', data);
                    
                    if (!data || !data.data) {
                        throw new Error('API 응답 형식이 올바르지 않습니다');
                    }
                    
                    displayRealResults(data.data.result);
                    loadingRealSection.style.display = 'none';
                    realResultsSection.style.display = 'block';
                    showNotification(`${level}단계 테스트가 성공적으로 완료되었습니다.`, 'success');
                })
                .catch(error => {
                    console.error('실제 사용자 테스트 오류:', error);
                    showNotification('실제 사용자 테스트 중 오류가 발생했습니다: ' + error.message, 'error');
                    loadingRealSection.style.display = 'none';
                });
            });
            
            // 실제 사용자 테스트 결과 표시 함수
            function displayRealResults(data) {
                console.log('실제 테스트 응답 데이터:', data);
                
                // 요약 정보 설정
                document.getElementById('realSummaryLevel').textContent = 
                    data.level === 5 ? '5단계' : '7단계';
                document.getElementById('testedUsersCount').textContent = data.tested_users_count;
                document.getElementById('winnerCount').textContent = data.winner_count;
                
                const winRate = data.actual_win_rate ?? 0;
                // 당첨률 계산 및 표시
                document.getElementById('actualWinRate').textContent = 
                    `${(winRate * 100).toFixed(2)}% (${data.winner_count ?? 0}/${data.tested_users_count ?? 0})`;
                
                // 당첨자 목록 표시
                const winnersList = document.getElementById('winnersList');
                winnersList.innerHTML = '';
                
                if (!data.winners || data.winners.length === 0) {
                    const row = document.createElement('tr');
                    const cell = document.createElement('td');
                    cell.colSpan = 5;
                    cell.textContent = '당첨자가 없습니다';
                    cell.style.textAlign = 'center';
                    row.appendChild(cell);
                    winnersList.appendChild(row);
                } else {
                    data.winners.forEach(winner => {
                        const row = document.createElement('tr');
                        
                        const idCell = document.createElement('td');
                        idCell.textContent = winner.id;
                        
                        const userIdCell = document.createElement('td');
                        userIdCell.textContent = winner.user_id;
                        
                        const nicknameCell = document.createElement('td');
                        nicknameCell.textContent = winner.nickname;
                        
                        const pointsCell = document.createElement('td');
                        pointsCell.textContent = winner.reward_points;
                        
                        const dateCell = document.createElement('td');
                        dateCell.textContent = winner.won_at;
                        
                        row.appendChild(idCell);
                        row.appendChild(userIdCell);
                        row.appendChild(nicknameCell);
                        row.appendChild(pointsCell);
                        row.appendChild(dateCell);
                        
                        winnersList.appendChild(row);
                    });
                }
                
                // 테스트 결과 표시
                const realTestResults = document.getElementById('realTestResults');
                realTestResults.innerHTML = '';
                
                if (!data.test_results || data.test_results.length === 0) {
                    const row = document.createElement('tr');
                    const cell = document.createElement('td');
                    cell.colSpan = 4;
                    cell.textContent = '테스트 결과가 없습니다';
                    cell.style.textAlign = 'center';
                    row.appendChild(cell);
                    realTestResults.appendChild(row);
                } else {
                    data.test_results.forEach(result => {
                        const row = document.createElement('tr');
                        
                        const userIdCell = document.createElement('td');
                        userIdCell.textContent = result.user_id;
                        
                        const nicknameCell = document.createElement('td');
                        nicknameCell.textContent = result.nickname;
                        
                        const randomValueCell = document.createElement('td');
                        randomValueCell.textContent = result.random_value.toFixed(5);
                        
                        const wonCell = document.createElement('td');
                        if (result.won) {
                            wonCell.textContent = '당첨';
                            wonCell.style.color = 'var(--apple-green)';
                            wonCell.style.fontWeight = '600';
                            row.style.backgroundColor = 'rgba(52, 199, 89, 0.1)';
                        } else {
                            wonCell.textContent = '미당첨';
                        }
                        
                        row.appendChild(userIdCell);
                        row.appendChild(nicknameCell);
                        row.appendChild(randomValueCell);
                        row.appendChild(wonCell);
                        
                        realTestResults.appendChild(row);
                    });
                }
            }
            
            // ------ 사용자 관리 탭 관련 코드 ------
            
            // 사용자 상태 조회 관련 요소
            const checkUserStatusButton = document.getElementById('checkUserStatus');
            const userStatusLoading = document.getElementById('user-status-loading');
            const userStatusResult = document.getElementById('user-status-result');
            const resetUserMissionButton = document.getElementById('resetUserMission');
            const startNewCycleButton = document.getElementById('startNewCycle');
            
            let currentUserId = null;
            
            // 사용자 상태 조회 버튼 클릭 이벤트
            checkUserStatusButton.addEventListener('click', function() {
                const userId = document.getElementById('user_id').value;
                
                if (!userId) {
                    showNotification('사용자 ID를 입력하세요.', 'error');
                    return;
                }
                
                currentUserId = userId;
                userStatusLoading.style.display = 'block';
                userStatusResult.style.display = 'none';
                
                // API 호출 - 사용자의 스탬프 미션 정보 조회
                fetch(`/stamp-mission/user-status?user_id=${userId}`, {
                    method: 'GET',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                        'Accept': 'application/json'
                    }
                })
                .then(response => {
                    if (!response.ok) {
                        return response.json().then(errorData => {
                            throw new Error(errorData.message || '사용자 정보 조회 중 오류가 발생했습니다');
                        });
                    }
                    return response.json();
                })
                .then(data => {
                    console.log('사용자 상태 응답:', data);
                    
                    if (!data || !data.data || !data.data.result) {
                        throw new Error('API 응답 형식이 올바르지 않습니다');
                    }
                    
                    displayUserStatus(data.data.result);
                    userStatusLoading.style.display = 'none';
                    userStatusResult.style.display = 'block';
                    showNotification(`사용자 ID ${userId}의 미션 정보가 조회되었습니다.`, 'success');
                })
                .catch(error => {
                    console.error('사용자 상태 조회 오류:', error);
                    showNotification('사용자 상태 조회 중 오류가 발생했습니다: ' + error.message, 'error');
                    userStatusLoading.style.display = 'none';
                });
            });
            
            // 사용자 미션 상태 표시 함수
            function displayUserStatus(data) {
                const userMissionsTable = document.getElementById('user-missions');
                userMissionsTable.innerHTML = '';
                
                if (!data.stamp_missions || data.stamp_missions.length === 0) {
                    const row = document.createElement('tr');
                    const cell = document.createElement('td');
                    cell.colSpan = 5;
                    cell.textContent = '스탬프 미션 정보가 없습니다';
                    cell.style.textAlign = 'center';
                    row.appendChild(cell);
                    userMissionsTable.appendChild(row);
                    return;
                }
                
                data.stamp_missions.forEach(mission => {
                    const row = document.createElement('tr');
                    
                    // 레벨
                    const levelCell = document.createElement('td');
                    levelCell.textContent = mission.level;
                    
                    // 상태
                    const statusCell = document.createElement('td');
                    const statusBadge = document.createElement('span');
                    statusBadge.classList.add('status-badge');
                    
                    if (mission.is_completed) {
                        statusBadge.classList.add('status-completed');
                        statusBadge.textContent = '완료';
                    } else if (mission.level < data.current_level) {
                        statusBadge.classList.add('status-waiting');
                        statusBadge.textContent = '대기 중';
                    } else if (mission.level === data.current_level) {
                        statusBadge.classList.add('status-in-progress');
                        statusBadge.textContent = '진행 중';
                    } else {
                        statusBadge.classList.add('status-waiting');
                        statusBadge.textContent = '대기 중';
                    }
                    
                    statusCell.appendChild(statusBadge);
                    
                    // 미션 카운트
                    const missionCountCell = document.createElement('td');
                    missionCountCell.textContent = `${mission.mission_count} / ${mission.target_mission_count}`;
                    
                    // 완료 여부
                    const completedCell = document.createElement('td');
                    completedCell.textContent = mission.is_completed ? '완료' : '미완료';
                    completedCell.style.color = mission.is_completed ? 'var(--apple-green)' : 'var(--apple-gray)';
                    
                    // 미션 날짜
                    const missionDateCell = document.createElement('td');
                    missionDateCell.textContent = mission.mission_date;
                    
                    row.appendChild(levelCell);
                    row.appendChild(statusCell);
                    row.appendChild(missionCountCell);
                    row.appendChild(completedCell);
                    row.appendChild(missionDateCell);
                    
                    userMissionsTable.appendChild(row);
                });
                
                // 미션 리셋 버튼 클릭 이벤트
                resetUserMissionButton.onclick = function() {
                    resetUserMission(currentUserId);
                };
                
                // 새 사이클 시작 버튼 클릭 이벤트
                startNewCycleButton.onclick = function() {
                    startNewCycle(currentUserId);
                };
            }
            
            // 미션 리셋 함수
            function resetUserMission(userId) {
                userStatusLoading.style.display = 'block';
                
                fetch('/api/stamp-missions/reset', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                        'Accept': 'application/json',
                        'X-User-ID': userId
                    }
                })
                .then(response => response.json())
                .then(data => {
                    console.log('미션 리셋 응답:', data);
                    showNotification('사용자의 스탬프 미션이 리셋되었습니다.', 'success');
                    checkUserStatusButton.click(); // 사용자 상태 새로고침
                })
                .catch(error => {
                    console.error('미션 리셋 오류:', error);
                    showNotification('미션 리셋 중 오류가 발생했습니다: ' + error.message, 'error');
                })
                .finally(() => {
                    userStatusLoading.style.display = 'none';
                });
            }
            
            // 새 사이클 시작 함수
            function startNewCycle(userId) {
                userStatusLoading.style.display = 'block';
                
                fetch('/stamp-mission/start-new-mission-test', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({
                        user_id: parseInt(userId)
                    })
                })
                .then(response => {
                    if (!response.ok) {
                        return response.json().then(errorData => {
                            throw new Error(errorData.message || '미션 테스트 설정 중 오류가 발생했습니다');
                        });
                    }
                    return response.json();
                })
                .then(data => {
                    console.log('미션 테스트 설정 응답:', data);
                    showNotification('성공! 미션 일자가 조정되었습니다. 기존 완료 미션은 과거로, 현재 진행중인 미션은 오늘 날짜로 설정되었습니다.', 'success');
                    checkUserStatusButton.click(); // 사용자 상태 새로고침
                })
                .catch(error => {
                    console.error('미션 테스트 설정 오류:', error);
                    showNotification('미션 테스트 설정 중 오류가 발생했습니다: ' + error.message, 'error');
                })
                .finally(() => {
                    userStatusLoading.style.display = 'none';
                });
            }
            
            // ------ 당첨자 목록 탭 관련 코드 ------
            
            // 당첨자 목록 관련 요소
            const loadWinnersButton = document.getElementById('loadWinners');
            const winnersLoading = document.getElementById('winners-loading');
            const winnersResult = document.getElementById('winners-result');
            const level5Winners = document.getElementById('level5-winners');
            const level7Winners = document.getElementById('level7-winners');
            
            // 당첨자 목록 로드 버튼 클릭 이벤트
            loadWinnersButton.addEventListener('click', function() {
                winnersLoading.style.display = 'block';
                winnersResult.style.display = 'none';
                
                fetch('/api/stamp-missions/winners', {
                    method: 'GET',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json'
                    }
                })
                .then(response => response.json())
                .then(data => {
                    console.log('당첨자 목록 응답:', data);
                    
                    if (!data || !data.data) {
                        throw new Error('API 응답 형식이 올바르지 않습니다');
                    }
                    
                    displayWinners(data.data);
                    winnersLoading.style.display = 'none';
                    winnersResult.style.display = 'block';
                    showNotification('당첨자 목록이 성공적으로 로드되었습니다.', 'success');
                })
                .catch(error => {
                    console.error('당첨자 목록 조회 오류:', error);
                    showNotification('당첨자 목록 조회 중 오류가 발생했습니다: ' + error.message, 'error');
                    winnersLoading.style.display = 'none';
                });
            });
            
            // 당첨자 목록 표시 함수
            function displayWinners(data) {
                // 5단계 당첨자 목록
                level5Winners.innerHTML = '';
                
                if (!data.level5_winners || data.level5_winners.length === 0) {
                    const row = document.createElement('tr');
                    const cell = document.createElement('td');
                    cell.colSpan = 5;
                    cell.textContent = '5단계 당첨자가 없습니다';
                    cell.style.textAlign = 'center';
                    row.appendChild(cell);
                    level5Winners.appendChild(row);
                } else {
                    data.level5_winners.forEach(winner => {
                        const row = document.createElement('tr');
                        
                        // ID
                        const idCell = document.createElement('td');
                        idCell.textContent = winner.id;
                        
                        // 사용자 ID
                        const userIdCell = document.createElement('td');
                        userIdCell.textContent = winner.user_id;
                        
                        // 닉네임
                        const nicknameCell = document.createElement('td');
                        nicknameCell.textContent = winner.nickname;
                        
                        // 보상 포인트
                        const pointsCell = document.createElement('td');
                        pointsCell.textContent = winner.reward_points;
                        
                        // 당첨 날짜
                        const dateCell = document.createElement('td');
                        dateCell.textContent = winner.won_at;
                        
                        row.appendChild(idCell);
                        row.appendChild(userIdCell);
                        row.appendChild(nicknameCell);
                        row.appendChild(pointsCell);
                        row.appendChild(dateCell);
                        
                        level5Winners.appendChild(row);
                    });
                }
                
                // 7단계 당첨자 목록
                level7Winners.innerHTML = '';
                
                if (!data.level7_winners || data.level7_winners.length === 0) {
                    const row = document.createElement('tr');
                    const cell = document.createElement('td');
                    cell.colSpan = 5;
                    cell.textContent = '7단계 당첨자가 없습니다';
                    cell.style.textAlign = 'center';
                    row.appendChild(cell);
                    level7Winners.appendChild(row);
                } else {
                    data.level7_winners.forEach(winner => {
                        const row = document.createElement('tr');
                        
                        // ID
                        const idCell = document.createElement('td');
                        idCell.textContent = winner.id;
                        
                        // 사용자 ID
                        const userIdCell = document.createElement('td');
                        userIdCell.textContent = winner.user_id;
                        
                        // 닉네임
                        const nicknameCell = document.createElement('td');
                        nicknameCell.textContent = winner.nickname;
                        
                        // 보상 포인트
                        const pointsCell = document.createElement('td');
                        pointsCell.textContent = winner.reward_points;
                        
                        // 당첨 날짜
                        const dateCell = document.createElement('td');
                        dateCell.textContent = winner.won_at;
                        
                        row.appendChild(idCell);
                        row.appendChild(userIdCell);
                        row.appendChild(nicknameCell);
                        row.appendChild(pointsCell);
                        row.appendChild(dateCell);
                        
                        level7Winners.appendChild(row);
                    });
                }
            }
        });
    </script>
@endsection 