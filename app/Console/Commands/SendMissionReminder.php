<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\Fcm\NotificationService;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Console\Command;

class SendMissionReminder extends Command
{
    protected $signature = 'mission:remind';
    protected $description = '오늘 미션을 하지 않은 사용자들에게 알림을 보냅니다.';

    public function __construct(
        private readonly NotificationService $notificationService
    ) {
        parent::__construct();
    }

    public function handle(): void
    {
        $today = Carbon::today();
        
        // 오늘 미션을 하지 않은 사용자들을 조회
        $users = User::whereDoesntHave('missions', function ($query) use ($today) {
            $query->whereDate('created_at', $today);
        })->get();

        if ($users->isEmpty()) {
            $this->info('오늘 미션을 하지 않은 사용자가 없습니다.');
            return;
        }

        $title = '🎯 777배 도전! 오늘의 미션을 잊지 않았나요?';
        $body = '✨ 미션과 스템프 미션을 꾸준히 완료하여 777배를 노려보세요! 💪 지금 바로 도전해보세요. 🚀';
        
        $result = $this->notificationService->sendToUsers(
            $users,
            $title,
            $body,
            ['type' => 'mission_reminder']
        );

        $this->info(sprintf(
            '총 %d명의 사용자에게 알림을 전송했습니다. (성공: %d, 실패: %d)',
            $result['total_users'],
            $result['success_count'],
            $result['failed_count']
        ));
    }
} 