<?php

namespace App\Providers;

use App\Http\Responses\ApiResponse;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Response;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // 성공 응답을 위한 매크로 등록
        Response::macro('success', function ($data = null, string $message = null) {
            return ApiResponse::success($data, $message);
        });

        // 실패 응답을 위한 매크로 등록
        Response::macro('fail', function ($data = null, string $message = null) {
            return ApiResponse::fail($data, $message);
        });

        // 에러 응답을 위한 매크로 등록
        Response::macro('error', function ($data = null, string $message = null) {
            return ApiResponse::error($data, $message);
        });
    }
}
