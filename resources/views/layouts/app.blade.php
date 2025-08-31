<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <!-- CSRF Token -->
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ config('app.name', 'Laravel') }}</title>

    <!-- Fonts -->
    <link rel="dns-prefetch" href="//fonts.bunny.net">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200" rel="stylesheet">
    <!-- iOS SF Pro Display 폰트 추가 -->
    <link href="https://fonts.cdnfonts.com/css/sf-pro-display" rel="stylesheet">

    <!-- Bootstrap -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">

    <!-- jQuery -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>

    <!-- Scripts -->
    @viteReactRefresh
    @vite(['resources/js/app.js'])

    <style>
        :root {
            /* iOS 스타일 색상 */
            --ios-blue: #007AFF;
            --ios-light-blue: #5AC8FA;
            --ios-green: #34C759;
            --ios-yellow: #FFCC00;
            --ios-orange: #FF9500;
            --ios-red: #FF3B30;
            --ios-purple: #AF52DE;
            --ios-pink: #FF2D55;
            --ios-gray: #8E8E93;
            --ios-gray2: #AEAEB2;
            --ios-gray3: #C7C7CC;
            --ios-gray4: #D1D1D6;
            --ios-gray5: #E5E5EA;
            --ios-gray6: #F2F2F7;
            --ios-white: #FFFFFF;
            --ios-black: #000000;

            /* iOS 그림자 스타일 */
            --ios-shadow-sm: 0 1px 2px rgba(0, 0, 0, 0.05);
            --ios-shadow-md: 0 1px 3px rgba(0, 0, 0, 0.1);
            --ios-shadow-lg: 0 2px 8px rgba(0, 0, 0, 0.1);

            /* 네이티브 iOS 애니메이션 변수 */
            --ios-timing: cubic-bezier(0.25, 0.1, 0.25, 1);
        }

        body {
            font-family: 'SF Pro Display', -apple-system, BlinkMacSystemFont, 'Inter', sans-serif;
            background-color: var(--ios-gray6);
            color: var(--ios-black);
            margin: 0;
            padding: 0;
            -webkit-font-smoothing: antialiased;
            -moz-osx-font-smoothing: grayscale;
            display: flex;
            min-height: 100vh;
        }

        #app {
            display: flex;
            width: 100%;
        }

        .sidebar {
            width: 220px;
            background-color: var(--ios-white);
            color: var(--ios-black);
            position: fixed;
            height: 100vh;
            left: 0;
            top: 0;
            z-index: 1000;
            box-shadow: var(--ios-shadow-md);
            transition: all 0.3s var(--ios-timing);
            border-right: 1px solid var(--ios-gray5);
        }

        .sidebar-brand {
            padding: 24px 20px;
            display: flex;
            align-items: center;
            border-bottom: 1px solid var(--ios-gray5);
        }

        .sidebar-brand img {
            height: 30px;
            margin-right: 10px;
        }

        .sidebar-brand-text {
            font-weight: 600;
            font-size: 18px;
            color: var(--ios-black);
        }

        .sidebar-brand-text span {
            color: var(--ios-blue);
        }

        .sidebar-menu {
            padding: 16px 0;
        }

        .sidebar-item {
            padding: 14px 20px;
            display: flex;
            align-items: center;
            color: var(--ios-black);
            text-decoration: none;
            transition: all 0.2s var(--ios-timing);
            margin: 4px 8px;
            border-radius: 10px;
        }

        .sidebar-item:hover {
            background-color: var(--ios-gray6);
            color: var(--ios-blue);
        }

        .sidebar-item.active {
            background-color: var(--ios-gray6);
            color: var(--ios-blue);
            font-weight: 500;
        }

        .sidebar-icon {
            font-family: 'Material Symbols Outlined';
            font-weight: normal;
            font-style: normal;
            font-size: 20px;
            line-height: 1;
            letter-spacing: normal;
            text-transform: none;
            white-space: nowrap;
            word-wrap: normal;
            direction: ltr;
            -webkit-font-feature-settings: 'liga';
            -webkit-font-smoothing: antialiased;
            margin-right: 12px;
            display: inline-block;
            vertical-align: middle;
        }

        .main-content {
            flex: 1;
            margin-left: 220px;
            padding: 30px;
            transition: all 0.3s var(--ios-timing);
        }

        .card {
            background-color: var(--ios-white);
            border-radius: 12px;
            box-shadow: var(--ios-shadow-md);
            border: none;
            margin-bottom: 24px;
            overflow: hidden;
        }

        .card .card-header {
            background-color: var(--ios-white);
            border-bottom: 1px solid var(--ios-gray5);
            padding: 16px 20px;
            font-weight: 600;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .card .card-body {
            padding: 20px;
        }

        .btn {
            border-radius: 10px;
            padding: 10px 16px;
            font-weight: 500;
            font-size: 14px;
            transition: all 0.2s var(--ios-timing);
            text-decoration: none;
            border: none;
        }

        .btn-sm {
            padding: 6px 12px;
            font-size: 13px;
            border-radius: 8px;
        }

        .btn-primary {
            background-color: var(--ios-blue);
            color: white;
        }

        .btn-primary:hover {
            background-color: #0062cc;
            color: white;
            transform: translateY(-1px);
        }

        .btn-outline-secondary {
            background-color: transparent;
            color: var(--ios-gray);
            border: 1px solid var(--ios-gray5);
        }

        .btn-outline-secondary:hover {
            background-color: var(--ios-gray6);
            color: var(--ios-black);
        }

        .btn-secondary {
            background-color: var(--ios-gray5);
            color: var(--ios-black);
        }

        .btn-secondary:hover {
            background-color: var(--ios-gray4);
            color: var(--ios-black);
            transform: translateY(-1px);
        }

        .btn-danger {
            background-color: var(--ios-red);
            color: white;
        }

        .btn-danger:hover {
            background-color: #d63023;
            color: white;
            transform: translateY(-1px);
        }

        .badge {
            border-radius: 20px;
            padding: 4px 10px;
            font-weight: 500;
            font-size: 12px;
        }

        .bg-success {
            background-color: var(--ios-green) !important;
        }

        .bg-secondary {
            background-color: var(--ios-gray) !important;
        }

        .progress {
            height: 8px;
            border-radius: 8px;
            background-color: var(--ios-gray5);
            margin: 8px 0;
            overflow: hidden;
        }

        .progress .progress-bar {
            background-color: var(--ios-blue);
            border-radius: 8px;
        }

        .table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0;
        }

        .table thead th {
            background-color: var(--ios-gray6);
            color: var(--ios-gray);
            font-weight: 600;
            padding: 14px 16px;
            border: none;
            font-size: 13px;
            text-transform: uppercase;
        }

        .table tbody td {
            padding: 14px 16px;
            border-top: 1px solid var(--ios-gray5);
            color: var(--ios-black);
            vertical-align: middle;
        }

        .table tbody tr:hover {
            background-color: rgba(0, 0, 0, 0.01);
        }

        .table-hover tbody tr:hover {
            background-color: var(--ios-gray6);
        }

        .table-striped tbody tr:nth-of-type(odd) {
            background-color: var(--ios-gray6);
        }

        .icon {
            font-family: 'Material Symbols Outlined';
            font-weight: normal;
            font-style: normal;
            font-size: 20px;
            line-height: 1;
            letter-spacing: normal;
            text-transform: none;
            display: inline-block;
            white-space: nowrap;
            word-wrap: normal;
            direction: ltr;
            -webkit-font-feature-settings: 'liga';
            -webkit-font-smoothing: antialiased;
            vertical-align: middle;
        }

        .alert {
            border-radius: 12px;
            border: none;
            padding: 16px;
            margin-bottom: 16px;
            display: flex;
            align-items: center;
            box-shadow: var(--ios-shadow-sm);
        }

        .alert-success {
            background-color: rgba(52, 199, 89, 0.1);
            color: var(--ios-green);
            border-left: 4px solid var(--ios-green);
        }

        .alert-danger {
            background-color: rgba(255, 59, 48, 0.1);
            color: var(--ios-red);
            border-left: 4px solid var(--ios-red);
        }

        .alert-warning {
            background-color: rgba(255, 204, 0, 0.1);
            color: #B88100;
            border-left: 4px solid var(--ios-yellow);
        }

        .alert-info {
            background-color: rgba(90, 200, 250, 0.1);
            color: var(--ios-light-blue);
            border-left: 4px solid var(--ios-light-blue);
        }

        .dropdown-item:hover {
            background-color: var(--ios-gray6);
            color: var(--ios-blue);
            transition: all 0.2s var(--ios-timing);
        }

        .dropdown-item:active {
            background-color: rgba(0, 122, 255, 0.1);
            color: var(--ios-blue);
        }

        @media (max-width: 768px) {
            .sidebar {
                width: 70px;
            }

            .sidebar-brand-text, .sidebar-item span {
                display: none;
            }

            .main-content {
                margin-left: 70px;
                padding: 20px 15px;
            }

            .sidebar-item {
                justify-content: center;
                padding: 14px;
            }

            .sidebar-icon {
                margin-right: 0;
            }

            .content-header .card-body {
                flex-direction: column;
                align-items: flex-start !important;
                padding: 12px !important;
            }

            .content-header .d-flex.align-items-center {
                margin-top: 10px;
                align-self: flex-end;
            }

            .content-header h5 {
                font-size: 14px !important;
            }

            .content-header p {
                font-size: 12px !important;
            }
        }

        /* iOS-style Variables */
        <style>
            :root {
                --ios-white: #FFFFFF;
                --ios-black: #000000;
                --ios-red: #FF3B30;
                --ios-orange: #FF9500;
                --ios-yellow: #FFCC00;
                --ios-green: #34C759;
                --ios-teal: #5AC8FA;
                --ios-blue: #007AFF;
                --ios-indigo: #5856D6;
                --ios-purple: #AF52DE;
                --ios-pink: #FF2D55;
                --ios-gray: #8E8E93;
                --ios-gray2: #AEAEB2;
                --ios-gray3: #C7C7CC;
                --ios-gray4: #D1D1D6;
                --ios-gray5: #E5E5EA;
                --ios-gray6: #F2F2F7;
                --ios-shadow-sm: 0 1px 2px rgba(0, 0, 0, 0.05);
                --ios-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
                --ios-shadow-md: 0 4px 6px rgba(0, 0, 0, 0.07);
                --ios-shadow-lg: 0 10px 15px rgba(0, 0, 0, 0.1);
            }
            /* iOS 스타일 페이지네이션 */
            .ios-pagination {
                margin-top: 1rem;
            }
            .ios-pagination .pagination {
                display: flex;
                justify-content: center;
                list-style: none;
                padding: 0;
                margin: 0;
            }
            .ios-pagination .page-item {
                margin: 0 2px;
            }
            .ios-pagination .page-link {
                display: flex;
                align-items: center;
                justify-content: center;
                width: 32px;
                height: 32px;
                border-radius: 50%;
                font-size: 13px;
                font-weight: 500;
                transition: all 0.2s ease;
            }
            .ios-pagination .page-item.active .page-link {
                background-color: var(--ios-blue);
                color: white;
                box-shadow: 0 2px 5px rgba(0, 122, 255, 0.3);
            }
            .ios-pagination .page-item:not(.active):not(.disabled) .page-link:hover {
                background-color: var(--ios-gray6);
                color: var(--ios-blue);
                border-color: var(--ios-gray4);
            }
            .ios-pagination .page-item.disabled .page-link {
                opacity: 0.5;
                cursor: not-allowed;
            }
        </style>
    </style>
</head>
<body>
    <div id="app">
        <!-- 사이드바 -->
        <div class="sidebar">
            <div class="sidebar-brand">
                <span class="sidebar-icon" style="color: var(--ios-blue);">dashboard</span>
                <div class="sidebar-brand-text">JoopJoop</div>
            </div>

            <div class="sidebar-menu">
                <a href="{{ route('home') }}" class="sidebar-item {{ request()->routeIs('home') ? 'active' : '' }}">
                    <span class="sidebar-icon">home</span>
                    <span>홈</span>
                </a>
                @if(Route::has('mission-statistics.index'))
                <a href="{{ route('mission-statistics.index') }}" class="sidebar-item {{ request()->routeIs('mission-statistics.*') ? 'active' : '' }}">
                    <span class="sidebar-icon">bar_chart</span>
                    <span>미션통계</span>
                </a>
                @endif
                @if(Route::has('survey-results.index'))
                <a href="{{ route('survey-results.index') }}" class="sidebar-item {{ request()->routeIs('survey-results.*') ? 'active' : '' }}">
                    <span class="sidebar-icon">poll</span>
                    <span>설문조사 결과</span>
                </a>
                @endif

                @if(Route::has('attendance-statistics.index'))
                <a href="{{ route('attendance-statistics.index') }}" class="sidebar-item {{ request()->routeIs('attendance-statistics.*') ? 'active' : '' }}">
                    <span class="sidebar-icon">monitoring</span>
                    <span>출석체크 현황</span>
                </a>
                @endif

                @if(Route::has('stamp-mission.test'))
                <a href="{{ route('stamp-mission.test') }}" class="sidebar-item {{ request()->routeIs('stamp-mission.test') ? 'active' : '' }}">
                    <span class="sidebar-icon">verified</span>
                    <span>스탬프 확률 테스트</span>
                </a>
                @endif
            </div>

            <div class="sidebar-menu mt-auto" style="position: absolute; bottom: 0; width: 100%;">
                @guest
                    @if (Route::has('login'))
                        <a href="{{ route('login') }}" class="sidebar-item">
                            <span class="sidebar-icon">login</span>
                            <span>로그인</span>
                        </a>
                    @endif
                    @if (Route::has('register'))
                        <a href="{{ route('register') }}" class="sidebar-item">
                            <span class="sidebar-icon">person_add</span>
                            <span>회원가입</span>
                        </a>
                    @endif
                @else
                    <a href="{{ route('logout') }}" class="sidebar-item"
                       onclick="event.preventDefault(); document.getElementById('logout-form').submit();">
                        <span class="sidebar-icon">logout</span>
                        <span>로그아웃</span>
                    </a>
                    <form id="logout-form" action="{{ route('logout') }}" method="POST" class="d-none">
                        @csrf
                    </form>
                @endguest
            </div>
        </div>

        <!-- 메인 콘텐츠 -->
        <div class="main-content">
            @yield('content')
        </div>
    </div>

    <!-- Bootstrap 5 JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>

    @auth
    <script>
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

        // 사용자 이름 가져오기
        const userName = "{{ Auth::user()->name }}";

        // 사용자 아바타 배경색 적용
        const userAvatars = document.querySelectorAll('.user-avatar');
        const userColor = generateColorFromName(userName);

        userAvatars.forEach(avatar => {
            avatar.style.backgroundColor = userColor;
        });
    </script>
    @endauth

    @stack('scripts')
    @yield('scripts')
</body>
</html>
