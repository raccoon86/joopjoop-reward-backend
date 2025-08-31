<?php

use App\Http\Controllers\Api\SwaggerController;
use App\Http\Controllers\Web\AttendanceStatisticsController;
use App\Http\Controllers\Web\MissionGiniController;
use App\Http\Controllers\Web\MissionStatisticsController;
use App\Http\Controllers\Web\SurveyResultController;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/api', action: [SwaggerController::class, 'index']);

// 메인 페이지를 home으로 설정
Route::get('/', function () {
    return redirect()->route('home');
});

// 미션 통계 라우트
Route::get('/mission-statistics', [MissionStatisticsController::class, 'index'])->name('mission-statistics.index');
Route::get('/mission-statistics/shop/{shopId}', [MissionStatisticsController::class, 'shop'])->name('mission-statistics.shop');
Route::get('/mission-statistics/data', [MissionStatisticsController::class, 'getStatisticsData'])->name('mission-statistics.data');
Route::get('/mission-statistics/shop/{shopId}/data', [MissionStatisticsController::class, 'getShopStatisticsData'])->name('mission-statistics.shop-data');
Route::get('/mission-statistics/logs', [MissionStatisticsController::class, 'missionLogs'])->name('mission-statistics.logs');
Route::get('/mission-statistics/logs/data', [MissionStatisticsController::class, 'getMissionLogsData'])->name('mission-statistics.logs-data');

// 미션 지니계수 통계 라우트
Route::get('/mission-gini', [MissionGiniController::class, 'index'])->name('mission-gini.index');

// 출석체크 테스트 라우트
Route::prefix('attendance')->name('attendance.')->group(function () {
    Route::get('/', [App\Http\Controllers\Web\AttendanceController::class, 'index'])->name('index');
    Route::post('/start', [App\Http\Controllers\Web\AttendanceController::class, 'start'])->name('start');
    Route::post('/get-reward', [App\Http\Controllers\Web\AttendanceController::class, 'getReward'])->name('get-reward');
    Route::post('/reset', [App\Http\Controllers\Web\AttendanceController::class, 'reset'])->name('reset');
    Route::post('/perform-test/{missionId}', [App\Http\Controllers\Web\AttendanceController::class, 'performTest'])->name('perform-test');
    Route::post('/fail-mission/{missionId}', [App\Http\Controllers\Web\AttendanceController::class, 'failMission'])->name('fail-mission');
    Route::post('/delete-all-missions', [App\Http\Controllers\Web\AttendanceController::class, 'deleteAllMissions'])->name('delete-all-missions');
    Route::post('/run-scheduler', [App\Http\Controllers\Web\AttendanceController::class, 'runScheduler'])->name('run-scheduler');
});

Auth::routes();

Route::get('/home', [App\Http\Controllers\HomeController::class, 'index'])->name('home');

// 계약 종료 상태 업데이트 수동 실행 라우트
Route::get('/contracts/update-expired', function () {
    Artisan::call('contracts:update-expired');
    return redirect()->back()->with('success', '종료된 계약의 상태가 expired로 업데이트되었습니다.');
})->middleware('auth');

// 가맹점 미션 상태 업데이트 수동 실행 라우트
Route::get('/shops/update-mission-status', function () {
    Artisan::call('shops:update-mission-status');
    return redirect()->back()->with('success', '모든 계약이 만료된 가맹점의 미션 상태가 completed로 업데이트되었습니다.');
})->middleware('auth');

// 설문조사 결과 라우트
Route::prefix('survey-results')->name('survey-results.')->group(function () {
    Route::get('/', [SurveyResultController::class, 'index'])->name('index');
    Route::get('/{id}', [SurveyResultController::class, 'show'])->name('show');
    Route::get('/{id}/chart-data', [SurveyResultController::class, 'getChartData'])->name('chart-data');
});

// 출석체크 이벤트 현황 라우트
Route::prefix('attendance-statistics')->name('attendance-statistics.')->group(function () {
    Route::get('/', [AttendanceStatisticsController::class, 'index'])->name('index');
    Route::get('/chart-data', [AttendanceStatisticsController::class, 'getChartData'])->name('chart-data');
    Route::get('/user/{userId}', [AttendanceStatisticsController::class, 'userDetails'])->name('user-details');
    Route::get('/event/{eventId?}', [AttendanceStatisticsController::class, 'eventDetails'])->name('event-details');
    Route::get('/failed-users', [AttendanceStatisticsController::class, 'failedUsers'])->name('failed-users');
    Route::get('/recent-participants', [AttendanceStatisticsController::class, 'recentParticipants'])->name('recent-participants');

    // 미션 참여 횟수별 실패 참여자 목록 라우트
    Route::get('/failed-users/zero-missions', [AttendanceStatisticsController::class, 'failedUsersWithZeroMissions'])->name('failed-users.zero');
    Route::get('/failed-users/low-missions', [AttendanceStatisticsController::class, 'failedUsersWithLowMissions'])->name('failed-users.low');
    Route::get('/failed-users/medium-missions', [AttendanceStatisticsController::class, 'failedUsersWithMediumMissions'])->name('failed-users.medium');
    Route::get('/failed-users/high-missions', [AttendanceStatisticsController::class, 'failedUsersWithHighMissions'])->name('failed-users.high');
    Route::get('/failed-users/very-high-missions', [AttendanceStatisticsController::class, 'failedUsersWithVeryHighMissions'])->name('failed-users.very-high');
});

// 스탬프 미션 확률 테스트 페이지
Route::get('/stamp-mission/test', [App\Http\Controllers\Web\StampMissionTestController::class, 'index'])
    ->name('stamp-mission.test');
Route::post('/stamp-mission/test-with-real-users', [App\Http\Controllers\Web\StampMissionTestController::class, 'testWithRealUsers'])
    ->name('stamp-mission.test-real-users');
Route::get('/stamp-mission/user-status', [App\Http\Controllers\Web\StampMissionTestController::class, 'getUserStatus'])
    ->name('stamp-mission.user-status');
Route::post('/stamp-mission/run-daily-check', [App\Http\Controllers\Web\StampMissionTestController::class, 'runDailyCheck'])
    ->name('stamp-mission.run-daily-check');
Route::post('/stamp-mission/create-yesterday-mission', [App\Http\Controllers\Web\StampMissionTestController::class, 'createYesterdayMission'])
    ->name('stamp-mission.create-yesterday-mission');
Route::post('/stamp-mission/update-yesterday-mission', [App\Http\Controllers\Web\StampMissionTestController::class, 'updateYesterdayMissionStatus'])
    ->name('stamp-mission.update-yesterday-mission');
Route::post('/stamp-mission/start-new-mission-test', [App\Http\Controllers\Web\StampMissionTestController::class, 'startNewMissionTest'])
    ->name('stamp-mission.start-new-mission-test');
