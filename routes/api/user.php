<?php

use App\Http\Controllers\Api\VersionController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\GoalController;
use App\Http\Controllers\Api\MainController;
use App\Http\Controllers\Api\QuizController;
use App\Http\Controllers\Api\EventController;
use App\Http\Controllers\Api\SurveyController;
use App\Http\Controllers\Api\FortuneController;
use App\Http\Controllers\Api\VoucherController;
use App\Http\Controllers\Api\RankingController;
use App\Http\Controllers\Api\MissionController;
use App\Http\Controllers\Api\AttendanceController;
use App\Http\Controllers\Api\UserVoucherController;
use App\Http\Controllers\Api\CurrencyLogController;
use App\Http\Controllers\Api\NotificationController;
use App\Http\Controllers\Api\MissionReportController;
use App\Http\Controllers\Api\FortuneMessageController;
use App\Http\Controllers\Api\PartnerContactController;
use App\Http\Controllers\Api\DeviceTokenController;
use App\Http\Controllers\Api\InvitationRankingController;
use App\Http\Controllers\Api\InvitationController;
use App\Http\Controllers\Api\StampMissionController;
use App\Http\Controllers\Api\RaffleController;
use App\Http\Controllers\Api\TicketController;
use App\Http\Controllers\Api\AppReviewController;
use App\Http\Controllers\Api\RankingAwardController;
use App\Http\Controllers\Api\PostbackController;
use App\Http\Controllers\Api\GemGameController;
use App\Http\Controllers\Api\LotteryController;

use Illuminate\Support\Facades\Route;

Route::prefix('auth')->group(function () {
    Route::post('register', [AuthController::class, 'register']);
    Route::post('login', [AuthController::class, 'login']);
    Route::get('check-nickname', [AuthController::class, 'checkNickname']);
    Route::post('refresh', [AuthController::class, 'refresh']);
    Route::post('birth-info', [AuthController::class, 'getBirthInfo']);
    Route::post('certification', [AuthController::class, 'certification'])->middleware('optional.auth');
    Route::post('check-account', [AuthController::class, 'checkAccount']);
    Route::post('find-user', [AuthController::class, 'findUser']);
    Route::post('reset-password', [AuthController::class, 'resetPassword']);
    Route::middleware('auth:api')->group(function () {
        Route::post('logout', [AuthController::class, 'logout']);
        Route::post('withdraw', [AuthController::class, 'withdraw']);
        Route::get('me', [AuthController::class, 'me']);
        Route::put('update-profile', [AuthController::class, 'updateProfile']);
        Route::post('use-referral-code', [AuthController::class, 'useReferralCode']);
    });
    
    Route::prefix('social')->group(function () {
        Route::get('/{provider}/redirect', [\App\Http\Controllers\Api\SocialLoginController::class, 'getAuthUrl']);
        Route::post('/{provider}/callback', [\App\Http\Controllers\Api\SocialLoginController::class, 'handleCallback']);
    });
});

Route::prefix('mission')->middleware('auth:api')->group(function () {
    Route::get('start', [MissionController::class, 'startMission']);
    Route::get('airplane-ajegag', [MissionController::class, 'getAirplaneMissionAjeGagMission']);
    Route::get('{mission_id}', [MissionController::class, 'detailMission']);
    Route::post('submit-answer', [MissionController::class, 'submitAnswer']);
    Route::post('check-ip-change', [MissionController::class, 'checkIpChange']);
    Route::post('check-wifi', [MissionController::class, 'checkWifi']);
});

Route::prefix('goals')->middleware('auth:api')->group(function () {
    Route::post('set', [GoalController::class, 'setGoal']);
    Route::get('get', [GoalController::class, 'getGoal']);
    Route::get('voucher-list', action: [GoalController::class, 'listGoalVouchers']);
    Route::post('confirm-purchase', [GoalController::class, 'confirmPurchase']);
});

Route::prefix('vouchers')->group(function () {
    Route::get('list', [VoucherController::class, 'list']);
    Route::post('purchase', [VoucherController::class, 'purchase'])->middleware('auth:api');;
    Route::get('my-vouchers', [UserVoucherController::class, 'index'])->middleware('auth:api');;
    Route::get('my-vouchers/{id}', [UserVoucherController::class, 'show'])->middleware('auth:api');;
    Route::get('values/{voucherId}', [VoucherController::class, 'listVoucherValues']);
    Route::get('{voucherId}', [VoucherController::class, 'show']);
});

// 적립된 포인트 총합으로 랭킹 API 라우팅
Route::get('/rankings', [RankingController::class, 'index']);
Route::get('/rankings/monthly', [RankingController::class, 'monthly']);
Route::get('/rankings/weekly', [RankingController::class, 'weekly']);
Route::get('/rankings/total', [RankingController::class, 'total']);
Route::middleware('auth:api')->group(function () {
    Route::get('/rankings/user/monthly', [RankingController::class, 'userMonthly']);
    Route::get('/rankings/user/weekly', [RankingController::class, 'userWeekly']);
    Route::get('/rankings/user/total', [RankingController::class, 'userTotal']);
});

Route::get('/main', [MainController::class, 'index'])->middleware('optional.auth');

Route::get('/currency-logs', [CurrencyLogController::class, 'index'])->middleware('auth:api');

Route::prefix('fortune-messages')->middleware('auth:api')->group(function () {
    Route::get('/generate', [FortuneMessageController::class, 'generateFortuneMessage']);
    Route::get('/', [FortuneMessageController::class, 'index']);
    Route::get('/{id}', [FortuneMessageController::class, 'show']);
});

Route::prefix('attendance')->middleware('auth:api')->group(function () {
    Route::get('', [AttendanceController::class, 'getAttendanceEventList']);
    Route::post('start', [AttendanceController::class, 'startAttendance']);
    Route::post('reward', [AttendanceController::class, 'getAttendanceReward']);
    Route::post('reset', [AttendanceController::class, 'resetAttendanceMission']);
});

Route::prefix('mission-report')->middleware('auth:api')->group(function () {
    Route::post('', [MissionReportController::class, 'reportIssue']);
});

Route::get('/notifications', [NotificationController::class, 'index']);
Route::get('/notifications/{id}', [NotificationController::class, 'show']);

Route::get('/events', [EventController::class, 'index']);
Route::get('/events/{id}', [EventController::class, 'show']);

Route::get('/version', [VersionController::class, 'check']);

Route::prefix('partner-contact')->group(function () {
    Route::post('/', [PartnerContactController::class, 'store']);
    Route::get('/inquiry-contents', [PartnerContactController::class, 'getInquiryContents']);
});


Route::prefix('fortune')->middleware('auth:api')->group(function () {
    Route::get('init', [FortuneController::class, 'initFortune']);
    Route::post('/saju', [FortuneController::class, 'getSajuReading']);
});


Route::middleware('auth:api')->group(function () {
    Route::prefix('survey')->group(function () {
        Route::get('/list', [SurveyController::class, 'index']);
        Route::get('/{survey_id}', [SurveyController::class, 'show']);
        Route::post('/{survey_id}/submit', [SurveyController::class, 'submit']);
    });
});

Route::prefix('quiz')->group(function () {
    Route::get('/list', [QuizController::class, 'index']);
    Route::get('/start', [QuizController::class, 'startQuiz'])->middleware('auth:api');
    Route::get('/{id}', [QuizController::class, 'show']);
    Route::post('/answer', [QuizController::class, 'answerQuiz'])->middleware('auth:api');
});

Route::prefix('device-tokens')->middleware('auth:api')->group(function () {
    Route::post('/register', [DeviceTokenController::class, 'register']);
    Route::delete('/delete', [DeviceTokenController::class, 'delete']);
});

// 초대 랭킹 API 라우팅
Route::prefix('invitation/rankings')->group(function () {
    // 랭킹 목록 조회 (인증 불필요)
    Route::get('weekly', [InvitationRankingController::class, 'getWeeklyRankings']);
    Route::get('monthly', [InvitationRankingController::class, 'getMonthlyRankings']);
    
    // 내 랭킹 조회 (인증 필요)
    Route::middleware('auth:api')->group(function () {
        Route::get('weekly/me', [InvitationRankingController::class, 'getMyWeeklyRanking']);
        Route::get('monthly/me', [InvitationRankingController::class, 'getMyMonthlyRanking']);
    });
});

// 초대 목록 API 라우팅
Route::prefix('invitations')->middleware('auth:api')->group(function () {
    Route::get('/', [InvitationController::class, 'list']);
});

// FCM 테스트 라우트
Route::post('/fcm-test', [App\Http\Controllers\Api\FcmTestController::class, 'test']);
Route::post('/fcm-direct-test', [App\Http\Controllers\Api\FcmTestController::class, 'sendPushNotification']);
Route::post('/fcm-direct-test-v2', [App\Http\Controllers\Api\FcmTestController::class, 'sendPushNotificationV2']);

// 스탬프 미션 라우트
Route::prefix('stamp-missions')->group(function () {
    // 당첨자 목록 조회 (인증 불필요)
    Route::get('winners', [StampMissionController::class, 'winners']);
    // 확률 테스트 API (인증 불필요)
    Route::get('test-probability', [StampMissionController::class, 'testProbability']);
    
    // 인증 필요한 라우트
    Route::middleware('auth:api')->group(function () {
        Route::get('status', [StampMissionController::class, 'status']);
        Route::post('increment', [StampMissionController::class, 'incrementMissionCount']);
        Route::post('check-attendance', [StampMissionController::class, 'checkAttendance']);
        Route::post('reset', [StampMissionController::class, 'reset']);
        Route::get('check-status', [StampMissionController::class, 'checkMissionStatus']);
        Route::post('start-new-cycle', [StampMissionController::class, 'startNewCycle']);
    });
});

// 응모권 관련 라우트
Route::prefix('tickets')->middleware('auth:api')->group(function () {
    Route::post('award/one', [TicketController::class, 'awardOneTicket']);
    Route::post('award/five', [TicketController::class, 'awardFiveTickets']);
    Route::post('award/ten', [TicketController::class, 'awardTenTickets']);
    Route::post('award/custom', [TicketController::class, 'awardCustomTickets']);
});

// 보석 강화 게임 관련 라우트
Route::prefix('game/gem')->middleware('auth:api')->group(function () {
    Route::get('start', [GemGameController::class, 'start']);
    Route::post('reward', [GemGameController::class, 'giveReward']);
    Route::get('inventory', [GemGameController::class, 'getInventory']);
    Route::post('upgrade', [GemGameController::class, 'upgrade']);
    Route::post('sell', [GemGameController::class, 'sell']);
    Route::post('sell-enhancement-stone', [GemGameController::class, 'sellEnhancementStone']);
});

// 응모 이벤트 라우트
Route::prefix('raffles')->group(function () {
    // 인증 불필요한 라우트
    Route::get('/init', [RaffleController::class, 'init'])->middleware('optional.auth');
    Route::get('/{id}', [RaffleController::class, 'show']);
    Route::get('/{id}/winners', [RaffleController::class, 'winners']);
    
    // 인증 필요한 라우트
    Route::middleware('auth:api')->group(function () {
        Route::post('/{id}/enter', [RaffleController::class, 'enter']);
        Route::get('/my/entries', [RaffleController::class, 'myEntries']);
        Route::get('/my/winnings', [RaffleController::class, 'myWinnings']);
    });
});

Route::prefix('app-review')->group(function () {
    Route::middleware('auth:api')->group(function () {
        Route::post('/', [AppReviewController::class, 'setAppReview']);
    });
});

// 랭킹 어워드 라우트
Route::prefix('ranking-award')->group(function () {
    Route::get('/latest', [RankingAwardController::class, 'getLatestAwards']);
    Route::get('/awards', [RankingAwardController::class, 'getRankingAwards']);
    Route::get('/awards/detail', [RankingAwardController::class, 'getAwardsDetail']);
});

// Postback API 라우트
Route::post('/moto/postback', [PostbackController::class, 'handlePostback']);

// 로또(복권) 게임 라우트
Route::prefix('game/lottery')->group(function () {
    Route::middleware('auth:api')->group(function () {
        Route::post('play', [LotteryController::class, 'play']);
        Route::post('result', [LotteryController::class, 'result']);
    });
    Route::get('winners', [LotteryController::class, 'winners']);
});