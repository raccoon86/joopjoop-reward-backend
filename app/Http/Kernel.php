<?php

namespace App\Http;

use Illuminate\Foundation\Http\Kernel as HttpKernel;

/**
 * HTTP 커널 클래스
 * 
 * 이 클래스는 애플리케이션의 HTTP 요청 처리를 관리하는 중심 컴포넌트입니다.
 * 모든 HTTP 요청은 이 커널을 통과하며, 여기서 정의된 미들웨어들을 거치게 됩니다.
 */
class Kernel extends HttpKernel
{
    /**
     * 애플리케이션의 미들웨어 그룹 설정
     * 
     * 여러 미들웨어를 그룹으로 묶어서 관리할 수 있습니다.
     * 예를 들어 'api' 그룹은 API 요청에 필요한 모든 미들웨어를 포함합니다.
     * 
     * @var array<string, array<int, class-string|string>>
     */
    protected $middlewareGroups = [
        'api' => [
            \Fruitcake\Cors\HandleCors::class,        // CORS 처리를 위한 미들웨어
            'throttle:api',                           // API 요청 제한(rate limiting) 처리
            \Illuminate\Routing\Middleware\SubstituteBindings::class,  // 라우트 모델 바인딩 처리
        ],
    ];

    /**
     * 애플리케이션의 개별 라우트 미들웨어 설정
     * 
     * 각각의 미들웨어는 특정 기능을 수행합니다:
     * - auth: 사용자 인증 확인
     * - admin: 관리자 권한 확인
     * - throttle: 요청 제한
     * - verified: 이메일 인증 확인
     * 등
     * 
     * 이러한 미들웨어들은 라우트에서 개별적으로 적용할 수 있습니다.
     * 예: Route::middleware('auth')->group(function () { ... })
     * 
     * @var array<string, class-string|string>
     */
    protected $routeMiddleware = [
        'auth' => \App\Http\Middleware\Authenticate::class,                    // 사용자 인증
        'auth.basic' => \Illuminate\Auth\Middleware\AuthenticateWithBasicAuth::class,  // HTTP Basic 인증
        'cache.headers' => \Illuminate\Http\Middleware\SetCacheHeaders::class,         // 캐시 헤더 설정
        'can' => \Illuminate\Auth\Middleware\Authorize::class,                         // 권한 확인
        'guest' => \App\Http\Middleware\RedirectIfAuthenticated::class,               // 비로그인 사용자 확인
        'signed' => \Illuminate\Routing\Middleware\ValidateSignature::class,          // 서명된 URL 검증
        'throttle' => \Illuminate\Routing\Middleware\ThrottleRequests::class,         // 요청 제한
        'verified' => \Illuminate\Auth\Middleware\EnsureEmailIsVerified::class,       // 이메일 인증 확인
        'admin' => \App\Http\Middleware\AdminMiddleware::class,                       // 관리자 권한 확인
    ];
}
