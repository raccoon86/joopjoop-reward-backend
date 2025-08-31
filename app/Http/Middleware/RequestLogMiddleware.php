<?php

namespace App\Http\Middleware;

use App\Utils\LogFormatter;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

class RequestLogMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        // 요청 시작 시간 기록
        $startTime = microtime(true);

        // 요청 정보 수집
        $requestData = [
            'cookies' => $request->cookie(),
            'method' => $request->method(),
            'url' => $request->fullUrl(),
            'ip' => $request->ip(),
            'user_agent' => $request->userAgent(),
            // 'headers' => LogFormatter::formatHeaders($request->headers->all()),
            'params' => $request->all()
        ];

        // 응답 처리
        $response = $next($request);

        // 실행 시간 계산
        $duration = microtime(true) - $startTime;

        // 응답 정보 수집
        $responseData = [
            'status' => $response->status(),
            'duration' => round($duration * 1000, 2) . 'ms'
        ];

        // 로그 작성
        if (strpos($request->url(), '/admin') !== false) {
            Log::info("Admin Request: \n" . LogFormatter::formatLogData($requestData) . "\n" . LogFormatter::formatLogData($responseData));
        } else {
            Log::info("User Request: \n" . LogFormatter::formatLogData($requestData) . "\n" . LogFormatter::formatLogData($responseData));
        }

        return $response;
    }
}
