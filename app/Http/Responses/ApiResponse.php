<?php

namespace App\Http\Responses;

use Illuminate\Http\JsonResponse;
use Illuminate\Pagination\LengthAwarePaginator;

/**
 * API 응답을 표준화하기 위한 클래스
 */
class ApiResponse
{
    private static function getProcessingTime(): float
    {
        if (!defined('LARAVEL_START')) {
            return 0.0;
        }
        return round((microtime(true) - LARAVEL_START) * 1000, 2);
    }

    /**
     * LengthAwarePaginator 객체로부터 페이지네이션 메타 정보를 추출합니다.
     *
     * @param LengthAwarePaginator $paginator
     * @return array
     */
    public static function getPaginationMeta(LengthAwarePaginator $paginator): array
    {
        return [
            'pagination' => [
                'current_page' => $paginator->currentPage(),
                'total_pages' => $paginator->lastPage(),
                'total_items' => $paginator->total(),
                'per_page' => $paginator->perPage(),
            ]
        ];
    }

    /**
     * 성공 응답을 생성합니다.
     *
     * @param mixed|null $data 응답 데이터
     * @param string|null $message 성공 메시지
     * @return JsonResponse
     */
    public static function success($result = null, array $meta = []): JsonResponse
    {
        $meta = array_merge([
            'timestamp' => now()->toIso8601String(),
            'processing_time' => self::getProcessingTime()
        ], $meta);

        if ($result instanceof LengthAwarePaginator) {
            $meta['pagination'] = [
                'current_page' => $result->currentPage(),
                'total_pages' => $result->lastPage(),
                'total_items' => $result->total(),
                'per_page' => $result->perPage(),
            ];
            $result = $result->items();
        }

        $response = [
            'status' => 'success',
            'data' => [
                'result' => $result,
                'meta' => $meta
            ]
        ];

        return response()->json($response);
    }

    /**
     * 실패 응답을 생성합니다 (주로 유효성 검사 실패).
     *
     * @param mixed|null $data 실패 관련 데이터
     * @param string|null $message 실패 메시지
     * @return JsonResponse
     */
    public static function fail($result = null, string $message = null): JsonResponse
    {

        $response = [
            'status' => 'fail',
            'data' => [
                'result' => $result,
                'error' => $message,
                'meta' => [
                    'timestamp' => now()->toIso8601String(),
                    'processing_time' => self::getProcessingTime()
                ]
            ]
        ];

        return response()->json($response, 400);
    }

    public static function error($result = null, string $message = null): JsonResponse
    {
        $response = [
            'status' => 'error',
            'data' => [
                'result' => $result,
                'error' => $message,
                'meta' => [
                    'timestamp' => now()->toIso8601String(),
                    'processing_time' => self::getProcessingTime()
                ]
            ]
        ];

        return response()->json($response, 500);
    }
}
