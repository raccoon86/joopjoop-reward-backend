<?php

namespace App\Console\Commands;

use App\Repositories\User\UserActivityStatusRepository;
use App\Repositories\UserRepository;
use App\Services\Fcm\NotificationService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class SendQuizNotification extends Command
{
    /**
     * 명령어 이름
     *
     * @var string
     */
    protected $signature = 'quiz:send-notification {--force : 모든 사용자에게 강제로 알림 전송}';

    /**
     * 명령어 설명
     *
     * @var string
     */
    protected $description = '사용자들에게 퀴즈 참여 알림을 전송합니다.';

    /**
     * @var NotificationService
     */
    protected NotificationService $notificationService;

    /**
     * @var UserActivityStatusRepository
     */
    protected UserActivityStatusRepository $userActivityStatusRepository;

    /**
     * @var UserRepository
     */
    protected UserRepository $userRepository;

    /**
     * 커맨드 생성자
     *
     * @param NotificationService $notificationService
     * @param UserActivityStatusRepository $userActivityStatusRepository
     */
    public function __construct(
        NotificationService $notificationService,
        UserActivityStatusRepository $userActivityStatusRepository,
        UserRepository $userRepository
    ) {
        parent::__construct();
        $this->notificationService = $notificationService;
        $this->userActivityStatusRepository = $userActivityStatusRepository;
        $this->userRepository = $userRepository;
    }

    /**
     * 명령어 실행
     *
     * @return int
     */
    public function handle(): int
    {
        $this->info('퀴즈 알림 전송 시작...');

        try {
            // 활성 상태의 사용자만 조회
            $NotificationUsers = $this->userActivityStatusRepository->getUsersWithNotAvailableQuizzes();

            $this->info("대상 사용자 수: {$NotificationUsers->count()}명");

            // 알림 메시지 준비
            $title = '새로운 퀴즈가 준비되었어요! 🎮';
            $body = '지금 바로 퀴즈에 참여하고 포인트를 획득하세요!';
            $data = [
                'type' => 'quiz_available',
                'time' => now()->toIso8601String(),
                'action' => 'open_quiz'
            ];

            // 개별 사용자에게 알림 전송
            $successCount = 0;
            $failedCount = 0;

            foreach ($NotificationUsers as $notificationUser) {
                $user = $this->userRepository->find($notificationUser->user_id);
                if (!$user) {
                    info('사용자 조회 실패', [
                        'user_id' => $notificationUser->user_id
                    ]);
                    continue;
                }
                $result = $this->notificationService->sendToUser(
                    $user,
                    $title,
                    $body,
                    $data,
                    [
                        'channel_id' => 'quiz'
                    ]
                );

                if ($result['success'] ?? false) {
                    $successCount++;
                } else {
                    $failedCount++;
                }
                $this->userActivityStatusRepository->updateQuizAvailability((int)$user->id, true);
            }

            $this->info("퀴즈 알림 전송 완료: 성공 {$successCount}명, 실패 {$failedCount}명");
            return Command::SUCCESS;
        } catch (\Throwable $e) {
            $this->error("명령어 실행 중 오류 발생: {$e->getMessage()}");

            Log::error('퀴즈 알림 전송 실패', [
                'error' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine()
            ]);

            return Command::FAILURE;
        }
    }
}
