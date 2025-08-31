<?php

declare(strict_types=1);

namespace App\Services\AppReview;

use App\Models\User;
use App\Repositories\AppReview\AppReviewRepository;
use App\Services\Currency\CurrencyService;

class AppReviewService
{
    /**
     * 앱 리뷰 저장소
     */
    protected AppReviewRepository $appReviewRepository;

    /**
     * 커런시 서비스
     */
    protected CurrencyService $currencyService;

    public function __construct(
        AppReviewRepository $appReviewRepository,
        CurrencyService $currencyService
    ) {
        $this->appReviewRepository = $appReviewRepository;
        $this->currencyService = $currencyService;
    }

    /**
     * 앱 리뷰를 등록하고 사용자에게 포인트를 지급합니다.
     *
     * @param User $user 사용자
     * @param string $platform 플랫폼
     * @return void
     */
    public function setAppReview(User $user, string $platform): void
    {
        // 앱 리뷰 등록
        $this->appReviewRepository->createAppReview($user, $platform);

        // 리뷰 작성 보상으로 200포인트 지급
        $this->currencyService->earnPoints($user, 200, '앱 리뷰 작성 보상');
    }
}
