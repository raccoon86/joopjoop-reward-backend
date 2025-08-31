<?php

namespace App\Services\Fortune;

use App\Repositories\Attendance\AttendanceMissionRepository;
use App\Repositories\Fortune\FortuneMessageRepository;
use App\Repositories\Fortune\UserFortuneMessageRepository;
use Illuminate\Support\Facades\Auth;

class FortuneMessageService
{
    protected FortuneMessageRepository $fortuneMessageRepository;
    protected UserFortuneMessageRepository $userFortuneMessageRepository;
    protected AttendanceMissionRepository $attendanceMissionRepository;

    public function __construct(
        FortuneMessageRepository $fortuneMessageRepository,
        UserFortuneMessageRepository $userFortuneMessageRepository,
        AttendanceMissionRepository $attendanceMissionRepository,
    ) {
        $this->fortuneMessageRepository = $fortuneMessageRepository;
        $this->userFortuneMessageRepository = $userFortuneMessageRepository;
        $this->attendanceMissionRepository = $attendanceMissionRepository;
    }
    public function checkFortuneCookieMessage(int $userId): bool
    {
        return $this->userFortuneMessageRepository->checkTodayFortuneCookieMessage($userId);
    }

    public function generateFortuneMessage(): ?array
    {

        $isFortuneMessage = $this->checkFortuneCookieMessage(Auth::id());

        if($isFortuneMessage) {
            $todayFortuneMessage = $this->userFortuneMessageRepository->getTodayFortuneMessage(Auth::id());
            $message = $todayFortuneMessage->fortuneMessage->message;
            $lotto = $todayFortuneMessage->lotto;
        } else {
            $fortuneMessage = $this->fortuneMessageRepository->getRandomMessage();

            if (!$fortuneMessage) {
                return null; // 모든 포춘 메시지를 사용했습니다.
            }

            // 로또 번호 생성
            $lotto = $this->generateLottoNumbers();

            // 포춘 메시지와 로또 번호 저장
            $this->userFortuneMessageRepository->create([
                'user_id' => Auth::id(),
                'fortune_message_id' => $fortuneMessage->id,
                'lotto' => $lotto, // 로또 번호를 JSON 형식으로 저장
            ]);

            $message = $fortuneMessage->message;
        }

        // 랜덤 포춘 메시지 가져오기
        $attendanceMission = $this->attendanceMissionRepository->getFortuneMissionByUserId(Auth::id());
        if($attendanceMission) {
            $attendanceMission->complete_mission_count = 1;
            $attendanceMission->status = 'success';
            $attendanceMission->save();
        }

        return [
            'message' => $message,
            'lotto' => $lotto,
        ];
    }

    private function generateLottoNumbers(): array
    {
        $numbers = [];

        while (count($numbers) < 6) {
            $number = rand(1, 45); // 1부터 45까지의 숫자
            if (!in_array($number, $numbers)) {
                $numbers[] = $number;
            }
        }
        sort($numbers); // 작은 숫자 순서대로 정렬

        return $numbers;
    }
}
