<?php

declare(strict_types=1);

namespace App\Services\Raffle;

use App\Models\Currency;
use App\Models\User;
use Carbon\Carbon;
use Exception;
use Illuminate\Support\Facades\DB;

class TicketService
{
    /**
     * 사용자의 응모권 수량 조회
     *
     * @param int $userId
     * @return int
     */
    public function getUserTicketCount(int $userId): int
    {
        $currency = Currency::where('user_id', $userId)->first();
        return $currency ? intval($currency->tickets) : 0;
    }

    /**
     * 응모권 지급
     *
     * @param int $userId
     * @param int $amount
     * @param string $reason
     * @param array $data
     * @return array
     * @throws Exception
     */
    public function awardTickets(int $userId, int $amount, string $description): array
    {
        // 음수 개수의 응모권은 지급 불가
        if ($amount <= 0) {
            throw new Exception('응모권은 1개 이상 지급해야 합니다.');
        }

        $user = User::find($userId);
        if (!$user) {
            throw new Exception('사용자를 찾을 수 없습니다.');
        }

        return DB::transaction(function () use ($user, $amount, $description) {
            // 사용자 Currency 조회 또는 생성
            $currency = Currency::firstOrCreate(
                ['user_id' => $user->id],
                ['points' => 0, 'vouchers' => 0, 'tickets' => 0]
            );

            // 응모권 증가
            $currency->tickets += $amount;
            $currency->save();

            // 응모권 지급 로그 기록
            $user->currencyLogs()->create([
                'type' => 1,
                'status' => "earn",
                'tickets' => $amount,
                'total_tickets' => $currency->tickets,
                'description' => $description,
            ]);

            return [
                'success' => true,
                'message' => "{$amount}개의 응모권이 지급되었습니다."
            ];
        });
    }

    /**
     * 응모권 사용
     *
     * @param int $userId
     * @param int $amount
     * @param string $reason
     * @param array $data
     * @return array
     * @throws Exception
     */
    public function useTickets(int $userId, int $amount, string $reason, array $data = []): array
    {
        // 음수 개수의 응모권은 사용 불가
        if ($amount <= 0) {
            throw new Exception('응모권은 1개 이상 사용해야 합니다.');
        }

        $user = User::find($userId);
        if (!$user) {
            throw new Exception('사용자를 찾을 수 없습니다.');
        }

        $currency = Currency::where('user_id', $userId)->first();
        if (!$currency) {
            throw new Exception('사용자의 포인트 정보를 찾을 수 없습니다.');
        }

        // 응모권 보유 여부 확인
        if ($currency->tickets < $amount) {
            throw new Exception('응모권이 부족합니다.');
        }

        return DB::transaction(function () use ($user, $currency, $amount, $reason, $data) {
            // 응모권 차감
            $currency->tickets -= $amount;
            $currency->save();

            // 응모권 사용 로그 기록
            $currencyLog = $user->currencyLogs()->create([
                'type' => 'ticket',
                'amount' => -$amount,
                'reason' => $reason,
                'data' => $data
            ]);

            return [
                'success' => true,
                'user_id' => $user->id,
                'currency' => $currency,
                'log' => $currencyLog,
                'message' => "{$amount}개의 응모권이 사용되었습니다."
            ];
        });
    }

    /**
     * 미션 완료 시 응모권 지급
     *
     * @param int $userId
     * @param int $completedCount 완료한 미션 개수
     * @return array|null
     */
    public function awardTicketsForMissions(int $userId, int $completedCount): ?array
    {
        // 10개의 미션 완료 당 1개의 응모권 지급
        $ticketsToAward = intval($completedCount / 10);

        if ($ticketsToAward <= 0) {
            return null;
        }

        try {
            return $this->awardTickets(
                $userId,
                $ticketsToAward,
                '미션 완료 보상',
                [
                    'completed_missions' => $completedCount,
                    'ticket_ratio' => '10 missions : 1 ticket',
                    'timestamp' => Carbon::now()->toDateTimeString()
                ]
            );
        } catch (Exception $e) {
            // 오류 발생 시 로깅하고 null 반환
            \Log::error('미션 완료 응모권 지급 실패: ' . $e->getMessage(), [
                'user_id' => $userId,
                'completed_count' => $completedCount
            ]);
            return null;
        }
    }

    /**
     * 스탬프 미션 완료 시 응모권 지급
     *
     * @param int $userId
     * @return array|null
     */
    public function awardTicketsForStampMission(int $userId): ?array
    {
        try {
            return $this->awardTickets(
                $userId,
                1,
                '스탬프 미션 완료',
                [
                    'timestamp' => Carbon::now()->toDateTimeString()
                ]
            );
        } catch (Exception $e) {
            \Log::error('스탬프 미션 응모권 지급 실패: ' . $e->getMessage(), [
                'user_id' => $userId
            ]);
            return null;
        }
    }

    /**
     * 설문조사 완료 시 응모권 지급
     *
     * @param int $userId
     * @param int $surveyId
     * @return array|null
     */
    public function awardTicketsForSurvey(int $userId, int $surveyId): ?array
    {
        try {
            return $this->awardTickets(
                $userId,
                1,
                '설문조사 완료',
                [
                    'survey_id' => $surveyId,
                    'timestamp' => Carbon::now()->toDateTimeString()
                ]
            );
        } catch (Exception $e) {
            \Log::error('설문조사 응모권 지급 실패: ' . $e->getMessage(), [
                'user_id' => $userId,
                'survey_id' => $surveyId
            ]);
            return null;
        }
    }

    /**
     * 운세 보기 완료 시 응모권 지급
     *
     * @param int $userId
     * @return array|null
     */
    public function awardTicketsForFortune(int $userId): ?array
    {
        try {
            return $this->awardTickets(
                $userId,
                5,
                '운세 보기 완료',
                [
                    'timestamp' => Carbon::now()->toDateTimeString()
                ]
            );
        } catch (Exception $e) {
            \Log::error('운세 보기 응모권 지급 실패: ' . $e->getMessage(), [
                'user_id' => $userId
            ]);
            return null;
        }
    }

    /**
     * 포춘쿠키 보기 완료 시 응모권 지급
     *
     * @param int $userId
     * @return array|null
     */
    public function awardTicketsForFortuneCookie(int $userId): ?array
    {
        try {
            return $this->awardTickets(
                $userId,
                1,
                '포춘쿠키 보기',
                [
                    'timestamp' => Carbon::now()->toDateTimeString()
                ]
            );
        } catch (Exception $e) {
            \Log::error('포춘쿠키 응모권 지급 실패: ' . $e->getMessage(), [
                'user_id' => $userId
            ]);
            return null;
        }
    }

    /**
     * 앱 리뷰 작성 시 응모권 지급
     *
     * @param int $userId
     * @param string $platform iOS/Android
     * @return array|null
     */
    public function awardTicketsForAppReview(int $userId, string $platform): ?array
    {
        try {
            return $this->awardTickets(
                $userId,
                10,
                '앱 리뷰 작성',
                [
                    'platform' => $platform,
                    'timestamp' => Carbon::now()->toDateTimeString()
                ]
            );
        } catch (Exception $e) {
            \Log::error('앱 리뷰 응모권 지급 실패: ' . $e->getMessage(), [
                'user_id' => $userId,
                'platform' => $platform
            ]);
            return null;
        }
    }

    /**
     * 친구 초대 시 응모권 지급
     *
     * @param int $userId
     * @param int $invitedUserId
     * @return array|null
     */
    public function awardTicketsForInvitation(int $userId, int $invitedUserId): ?array
    {
        try {
            return $this->awardTickets(
                $userId,
                5,
                '친구 초대 성공',
                [
                    'invited_user_id' => $invitedUserId,
                    'timestamp' => Carbon::now()->toDateTimeString()
                ]
            );
        } catch (Exception $e) {
            \Log::error('친구 초대 응모권 지급 실패: ' . $e->getMessage(), [
                'user_id' => $userId,
                'invited_user_id' => $invitedUserId
            ]);
            return null;
        }
    }

    /**
     * 퀴즈 풀기 완료 시 응모권 지급
     *
     * @param int $userId
     * @param int $quizId
     * @return array|null
     */
    public function awardTicketsForQuiz(int $userId, int $quizId): ?array
    {
        try {
            return $this->awardTickets(
                $userId,
                1,
                '퀴즈 풀기 완료',
                [
                    'quiz_id' => $quizId,
                    'timestamp' => Carbon::now()->toDateTimeString()
                ]
            );
        } catch (Exception $e) {
            \Log::error('퀴즈 풀기 응모권 지급 실패: ' . $e->getMessage(), [
                'user_id' => $userId,
                'quiz_id' => $quizId
            ]);
            return null;
        }
    }
}
