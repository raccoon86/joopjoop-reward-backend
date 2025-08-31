<?php

namespace App\Providers;

use App\Repositories\DeviceToken\DeviceTokenRepository;
use App\Repositories\DeviceToken\DeviceTokenRepositoryInterface;
use App\Repositories\Lottery\LotterySessionRepositoryInterface;
use App\Repositories\Lottery\LotterySessionRepository;
use App\Repositories\Lottery\LotteryPlayRepositoryInterface;
use App\Repositories\Lottery\LotteryPlayRepository;
use App\Repositories\Lottery\LotteryWinnerRepositoryInterface;
use App\Repositories\Lottery\LotteryWinnerRepository;
use Illuminate\Support\ServiceProvider;

class RepositoryServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        $this->app->bind(
            DeviceTokenRepositoryInterface::class,
            DeviceTokenRepository::class
        );

        // Lottery bindings
        $this->app->bind(LotterySessionRepositoryInterface::class, LotterySessionRepository::class);
        $this->app->bind(LotteryPlayRepositoryInterface::class, LotteryPlayRepository::class);
        $this->app->bind(LotteryWinnerRepositoryInterface::class, LotteryWinnerRepository::class);
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        //
    }
}
