<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Tymon\JWTAuth\Facades\JWTAuth;
use Tymon\JWTAuth\Exceptions\JWTException;
use Illuminate\Support\Facades\Auth;
class OptionalAuth
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->bearerToken();

        if ($token) {
            try {
                // 인증 토큰을 파싱하고 유저 인증 시도
                JWTAuth::parseToken()->authenticate();
                // JWT 토큰으로부터 인증된 유저 가져오기
                $user = Auth::guard('api')->user();
                // 유저 정보를 request에 추가
                $request->attributes->set('user', $user);
            } catch (JWTException $e) {
                // 토큰이 유효하지 않은 경우 처리
            }
        }

        return $next($request);
    }
}
