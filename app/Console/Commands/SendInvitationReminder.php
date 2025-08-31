<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\Fcm\NotificationService;
use App\Models\User;
use Illuminate\Console\Command;

class SendInvitationReminder extends Command
{
    protected $signature = 'invitation:remind';
    protected $description = '친구 초대와 랭킹 도전을 유도하는 알림을 보냅니다.';

    public function __construct(
        private readonly NotificationService $notificationService
    ) {
        parent::__construct();
    }

    public function handle(): void
    {
        // 마케팅 동의한 활성 사용자에게만 알림 전송
        $users = User::where('is_active', true)
            ->where('is_marketing_agreed', true)
            ->get();

        if ($users->isEmpty()) {
            $this->info('알림을 보낼 마케팅 동의 사용자가 없습니다.');
            return;
        }

        $title = '💎 보석 강화 게임이 추가되었어요!';
        $body = 'NEW 보석 강화 게임 OPEN! 실패해도 손해 NO, 성공하면 포인트 펑펑!';

        $result = $this->notificationService->sendToUsers(
            $users,
            $title,
            $body,
            ['type' => 'invitation_reminder']
        );

        $this->info(sprintf(
            '총 %d명의 사용자에게 알림을 전송했습니다. (성공: %d, 실패: %d)',
            $result['total_users'],
            $result['success_count'],
            $result['failed_count']
        ));
    }
}
