<?php

use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\MissionStatisticsApiController;
use App\Http\Controllers\Admin\RaffleController;
use App\Http\Controllers\Admin\FortuneMessageController;
use App\Http\Controllers\Admin\NotificationController;
use App\Http\Controllers\Admin\NotificationTypeController;
use App\Http\Controllers\Admin\PartnerContactController;
use App\Http\Controllers\Admin\PartnerContactInquiryContentController;
use App\Http\Controllers\Admin\QuizCategoryController;
use App\Http\Controllers\Admin\QuizController;
use App\Http\Controllers\Admin\PointController;
use App\Http\Controllers\Admin\ShopContractController;
use App\Http\Controllers\Admin\ShopController;
use App\Http\Controllers\Admin\ShopKeywordController;
use App\Http\Controllers\Admin\SurveyController;
use App\Http\Controllers\Admin\TagTypeController;
use App\Http\Controllers\Admin\AwardController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\VoucherController;
use App\Http\Controllers\Admin\VoucherValueController;
use App\Http\Controllers\Admin\VersionController;
use Illuminate\Support\Facades\Route;

// 어드민 인증 라우트
Route::prefix('admin/auth')->group(function () {
    Route::post('login', [AuthController::class, 'login']);
    Route::middleware(['auth:api', 'admin'])->group(function () {
        Route::post('logout', [AuthController::class, 'logout']);
        Route::get('me', [AuthController::class, 'me']);
        Route::post('refresh', [AuthController::class, 'refresh']);
    });
});

// 어드민 미들웨어 적용
Route::prefix('admin')->middleware(['auth:api', 'admin'])->group(function () {
    // 미션 통계 API 라우트
    Route::prefix('mission-statistics')->group(function () {
        Route::get('/', [MissionStatisticsApiController::class, 'index']);
        Route::get('/shops', [MissionStatisticsApiController::class, 'getShops']);
        Route::get('/shop/{shopId}', [MissionStatisticsApiController::class, 'getShopStatistics']);
        Route::get('/logs', [MissionStatisticsApiController::class, 'getMissionLogs']);
        Route::get('/data', [MissionStatisticsApiController::class, 'getStatisticsData']);
        Route::get('/shop/{shopId}/data', [MissionStatisticsApiController::class, 'getShopStatisticsData']);
    });

    Route::apiResource('shop-keywords', ShopKeywordController::class);
    Route::post('/shops/import', [ShopController::class, 'import']);
    Route::post('/fortune-messages/import', [FortuneMessageController::class, 'import']);
    Route::post('/quizzes/import', [QuizController::class, 'import']);
    Route::get('/quizzes/export', [QuizController::class, 'export']);
    Route::get('/quizzes/sample', [QuizController::class, 'downloadSample']);
    Route::get('/users/profiles', [UserController::class, 'getProfiles']);

    Route::apiResource('vouchers', VoucherController::class);
    Route::apiResource('notifications', NotificationController::class);
    Route::apiResource('notification-types', NotificationTypeController::class);
    Route::apiResource('shops', ShopController::class);
    Route::apiResource('tag-types', TagTypeController::class);
    Route::apiResource('partner-contact-inquiry-contents', PartnerContactInquiryContentController::class);
    Route::apiResource('partner-contacts', PartnerContactController::class);
    Route::apiResource('shop-contracts', ShopContractController::class);
    Route::apiResource('voucher-values', VoucherValueController::class);
    Route::apiResource('surveys', SurveyController::class);
    Route::apiResource('users', UserController::class);
    Route::apiResource('quizzes', QuizController::class);
    Route::apiResource('quiz-categories', QuizCategoryController::class);

    Route::prefix('quiz-categories')->group(function () {
        Route::get('/all', [QuizCategoryController::class, 'all']);
    });

    Route::prefix('users')->group(function () {
        Route::put('/{id}/deactivate', [UserController::class, 'deactivate']);
        Route::put('/{id}/activate', [UserController::class, 'activate']);
    });

    Route::prefix('shops')->group(function () {
        Route::get('/{shopId}/contracts', [ShopContractController::class, 'getShopContracts']);
        Route::get('/{shopId}/active-contract', [ShopContractController::class, 'getActiveContract']);
    });

    Route::prefix('shop-keywords')->group(function () {
        Route::post('/{id}/change-keyword', [ShopKeywordController::class, 'changeKeyword']);
    });

    Route::prefix('voucher-values')->group(function () {
        Route::get('/all', [VoucherValueController::class, 'all']);
    });

    Route::prefix('version')->group(function () {
        Route::put('update', [VersionController::class, 'update']);
        Route::get('check', [VersionController::class, 'check']);
    });

    // 응모 이벤트 관리 라우트
    Route::prefix('raffles')->group(function () {
        Route::get('/', [RaffleController::class, 'index']);
        Route::post('/', [RaffleController::class, 'store']);
        Route::get('/{id}', [RaffleController::class, 'show']);
        Route::put('/{id}', [RaffleController::class, 'update']);
        Route::delete('/{id}', [RaffleController::class, 'destroy']);
        Route::put('/{id}/status', [RaffleController::class, 'updateStatus']);
        Route::post('/{id}/winners/select', [RaffleController::class, 'selectWinners']);
        Route::put('/{id}/winners/{winnerId}', [RaffleController::class, 'updateWinnerStatus']);
        Route::get('/{id}/entrants', [RaffleController::class, 'getEntrants']);
        Route::get('/{id}/winners', [RaffleController::class, 'getWinners']);
    });

    Route::prefix('points')->group(function () {
        Route::post('/grant', [PointController::class, 'grantPoint'])->name('points.grant');
    }); 

    Route::prefix('awards')->group(function () {
        Route::get('/weekly-invite', [AwardController::class, 'getWeeklyInviteRanking']);
        Route::get('/weekly-invite/{period_key}', [AwardController::class, 'getDetailWeeklyInviteRanking']);
        Route::get('/monthly', [AwardController::class, 'getMonthlyRanking']);
        Route::get('/monthly/{period_key}', [AwardController::class, 'getDetailMonthlyRanking']);
    });
});
