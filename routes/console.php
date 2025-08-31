<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('attendance:check')->dailyAt('00:02');

// 매일 자정에 종료된 계약의 상태를 업데이트합니다.
Schedule::command('shop:update-mission-status')->dailyAt('00:01');

Schedule::command('mission:send-daily-report')->dailyAt('00:01');

// 미션 알림 스케줄 등록 (매 10분마다 실행)
Schedule::command('mission:check-availability')
->everyTenMinutes()
->description('매 10분마다 미션 수행 가능 사용자에게 알림 전송');

// 미션 알림 스케줄 등록 (매시간 실행)
Schedule::command('mission:check-availability')
->dailyAt('08:00')
->description('매일 오전 8시마다 미션 수행 가능 사용자에게 알림 전송');

// 미션 알림 디버깅용 스케줄 (매 30분마다 실행) - 개발/테스팅 시 사용
if (config('app.debug')) {
    Schedule::command('mission:check-availability')
        ->everyThirtyMinutes()
        ->description('(디버그 모드) 30분마다 미션 수행 가능 사용자에게 알림 전송');
}

// 퀴즈 알람 스케줄 등록 (매일 오전 9시, 오후 3시, 오후 9시 3번 전송)
Schedule::command('quiz:send-notification')
    ->everyMinute()
    ->description('매일 오전 9시 퀴즈 알람 전송');

// 디버그 모드에서는 5분마다 퀴즈 알림 테스트
if (config('app.debug')) {
    Schedule::command('quiz:send-notification')
        ->everyFiveMinutes()
        ->description('(디버그 모드) 5분마다 퀴즈 알림 전송 테스트');
}

// 랭킹 매 시 업데이트
Schedule::command('invitation:update-rankings')
    ->everyFourHours()
    ->appendOutputTo(storage_path('logs/invitation-rankings-weekly.log'));

// 매 시간마다 랭킹 업데이트
Schedule::command('rankings:update')->everyFourHours();

// 매일 자정에 스탬프 미션 체크
Schedule::command('stamp-mission:check')->dailyAt('00:00');

Schedule::command('stamp-mission:check')
            ->dailyAt('00:00')
            ->appendOutputTo(storage_path('logs/stamp-mission-check.log'));

Schedule::command('mission:remind')
            ->twiceDaily(13, 18)
            ->timezone('Asia/Seoul')
            ->description('매일 오후 1시와 오후 6시에 미션 리마인더 알림 전송');
//
//Schedule::command('invitation:remind')
//    ->dailyAt('15:00')
//    ->timezone('Asia/Seoul')
//    ->description('매일 오후 3시에 친구 초대 리마인더 알림 전송');

// Schedule::command('invitation:process-weekly-awards')
//     ->weeklyOn(3, '09:30')
//     ->timezone('Asia/Seoul')
//     ->description('매주 수요일 오전 9시에 초대 랭킹 어워드 알림 전송');

// Schedule::command('rankings:process-monthly')
//     ->weekly()
//     ->wednesdays()
//     ->at('10:00')
//     ->when(function () {
//         // 매월 첫째 주 수요일 확인 (1일~7일 사이의 수요일)
//         return now()->day <= 7;
//     })
//     ->timezone('Asia/Seoul')
//     ->description('매달 첫째 주 수요일 오전 10시에 월간 랭킹 처리');

Schedule::command('gem-game:reset-attempts')
    ->dailyAt('00:00')
    ->timezone('Asia/Seoul')
    ->description('매일 자정에 보석 게임 시도 횟수 초기화');

Schedule::command('raffle:process-draw')
    ->weeklyOn(0, '12:00')
    ->timezone('Asia/Seoul')
    ->description('매주 일요일 오후 12시에 응모권 추첨 및 새로운 응모 이벤트 생성');
