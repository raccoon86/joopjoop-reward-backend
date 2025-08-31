<?php

declare(strict_types=1);

namespace App\Providers;

use App\Services\Fcm\FcmService;
use Illuminate\Support\ServiceProvider;

class FcmServiceProvider extends ServiceProvider
{
    /**
     * FCM 서비스 등록
     *
     * @return void
     */
    public function register(): void
    {
        $this->app->singleton('fcm', function ($app) {
            return new FcmService();
        });

        $this->app->alias('fcm', FcmService::class);
    }

    /**
     * FCM 서비스 부트스트랩
     *
     * @return void
     */
    public function boot(): void
    {
        $this->publishes([
            __DIR__ . '/../../config/fcm.php' => config_path('fcm.php'),
        ], 'fcm-config');
    }
} 