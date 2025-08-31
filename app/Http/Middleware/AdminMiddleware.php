<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Http\Responses\ApiResponse;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

/**
 * 관리자 권한 확인 미들웨어
 * 
 * 이 미들웨어는 현재 인증된 사용자가 관리자 권한을 가지고 있는지 확인합니다.
 * 관리자가 아닌 경우 403 Forbidden 응답을 반환합니다.
 */
class AdminMiddleware
{
    /**
     * 미들웨어 핸들러
     *
     * @param  Request  $request 현재 HTTP 요청
     * @param  Closure  $next    다음 미들웨어로 요청을 전달하는 콜백
     * @return mixed
     */
    public function handle(Request $request, Closure $next): mixed
    {
        try {
            // 인증되지 않은 경우
            if (!Auth::check()) {
                return ApiResponse::fail(null, '로그인이 필요합니다.');
            }

            $user = Auth::user();

            // 관리자 권한이 없는 경우
            if (!$user || !$user->isAdmin()) {
                Log::warning('Unauthorized admin access attempt', [
                    'user_id' => $user?->id,
                    'email' => $user?->email,
                    'ip' => $request->ip(),
                    'user_agent' => $request->userAgent(),
                ]);
                return ApiResponse::fail(null, '관리자 권한이 필요합니다.');
            }

            // 계정이 비활성화되거나 휴면 상태인 경우
            if (!$user->is_active || $user->is_dormant) {
                Log::warning('Inactive admin account access attempt', [
                    'user_id' => $user->id,
                    'email' => $user->email,
                    'is_active' => $user->is_active,
                    'is_dormant' => $user->is_dormant,
                ]);
                return ApiResponse::fail(null, '비활성화된 계정입니다. 관리자에게 문의하세요.');
            }

            return $next($request);
        } catch (\Exception $e) {
            Log::error('Error in AdminMiddleware', [
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            
            return ApiResponse::error(null, '권한 확인 중 오류가 발생했습니다.');
        }
    }
} 