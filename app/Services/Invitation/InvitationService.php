<?php

namespace App\Services\Invitation;

use App\Models\Mission;
use App\Models\User;
use App\Repositories\Attendance\AttendanceMissionRepository;
use App\Repositories\Currency\CurrencyRepository;
use App\Repositories\Invitation\InvitationPointRepository;
use App\Repositories\Invitation\InvitationRepository;
use App\Repositories\UserRepository;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class InvitationService
{
    protected InvitationRepository $invitationRepository;
    protected UserRepository $userRepository;
    protected CurrencyRepository $currencyRepository;
    protected AttendanceMissionRepository $attendanceMissionRepository;
    protected InvitationPointRepository $invitationPointRepository;

    public function __construct(
        InvitationRepository $invitationRepository,
        UserRepository $userRepository,
        CurrencyRepository $currencyRepository,
        AttendanceMissionRepository $attendanceMissionRepository,
        InvitationPointRepository $invitationPointRepository
    )
    {
        $this->invitationRepository = $invitationRepository;
        $this->userRepository = $userRepository;
        $this->currencyRepository = $currencyRepository;
        $this->attendanceMissionRepository = $attendanceMissionRepository;
        $this->invitationPointRepository = $invitationPointRepository;
    }

    /**
     * 초대 코드 처리 및 초대자 정보 반환
     *
     * @param string $referralCode 초대 코드
     * @param User $invitedUser 초대된 사용자
     * @return User|null 초대자 정보
     */
    public function handleInvitation(string $referralCode, User $invitedUser): ?User
    {
        // 초대 코드 유저
        $user = $this->userRepository->getUserByReferralCode($referralCode);

        if (!$user) {
            Log::debug('InvitationService: Invalid referral code', ['referral_code' => $referralCode]);
            return null;
        }

        try {
            DB::transaction(function () use ($user, $invitedUser) {
                Log::debug('InvitationService: Starting transaction', [
                    'inviter_id' => $user->id,
                    'invited_user_id' => $invitedUser->id
                ]);

                // 초대 기록 생성
                $invitation = $this->invitationRepository->createInvitation($user->id, $invitedUser->id);
                Log::debug('InvitationService: Invitation created');
                $this->invitationPointRepository->createInvitationPoint(invitationId: $invitation->id, userId: $user->id, invitedUserId: $invitedUser->id,  points: 500);
                Log::debug('InvitationService: Invitation point created');
                // 포인트 지급
                $user->currency()->increment('points', 500);
                $invitedUser->currency()->increment('points', 500);
                $user->currency()->increment('tickets', 5);
                $invitedUser->currency()->increment('tickets', 5);

                $user->is_referral_used = true;
                $user->save();

                // 통화 로그 생성
                $this->currencyRepository->createCurrencyLog($user, 500, '친구 초대 보상');
                $this->currencyRepository->createCurrencyLog($invitedUser, 500, '친구 초대 보상');
                $this->currencyRepository->createCurrencyLog($user, 5, '친구 초대 티켓 보상', 1);
                $this->currencyRepository->createCurrencyLog($invitedUser, 5, '친구 초대 티켓 보상', 1);

                // 출석 미션 업데이트
                $attendanceMission = $this->attendanceMissionRepository->getFriendMissionByUserId($user->id);
                if ($attendanceMission) {
                    $attendanceMission->complete_mission_count = 1;
                    $attendanceMission->status = 'success';
                    $attendanceMission->save();
                } else {
                    Log::debug('InvitationService: No attendance mission found for user', ['user_id' => $user->id]);
                }
            });

            Log::debug('InvitationService: Transaction completed successfully');
            return $user;
        } catch (\Exception $e) {
            Log::error('InvitationService: Error processing invitation', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            return null;
        }
    }

    public function getSumInvitationPointsByUserIDByInvitedUserId(int $userId, int $invitedUserId): int
    {
        return $this->invitationPointRepository->getSumInvitationPointsByUserIDByInvitedUserId($userId, $invitedUserId);
    }

    /**
     * 초대된 사용자의 미션 완료 시 초대자에게 포인트 지급
     *
     * @param User $invitedUser 초대된 사용자
     * @param Mission $mission 완료한 미션
     * @return bool 성공 여부
     */
    public function rewardInviterForMissionCompletion(User $invitedUser, Mission $mission): bool
    {
        // 초대 정보 조회
        $invitation = $this->invitationRepository->getInvitedUserIdByUserId($invitedUser->id);

        if (!$invitation) {
            Log::debug('초대 정보 없음', ['user_id' => $invitedUser->id]);
            return false;
        }

        $inviter = $invitation->user;

        // 이미 해당 미션에 대해 보상을 받았는지 확인
        if ($this->invitationPointRepository->hasMissionCompleted($invitation->id, $invitedUser->id, $mission->id)) {
            Log::debug('초대 포인트 이미 지급됨', [
                'invitation_id' => $invitation->id,
                'invited_user_id' => $invitedUser->id,
                'mission_id' => $mission->id
            ]);
            return false;
        }

        try {
            DB::transaction(function () use ($invitation, $inviter, $invitedUser, $mission) {
                // 초대 포인트 생성
                $this->invitationPointRepository->createInvitationPoint(
                    $invitation->id,
                    $inviter->id,
                    $invitedUser->id,
                    $mission->id,
                    110,
                );

                // 포인트 지급
                $inviter->currency()->increment('points', 1);

                // 통화 로그 생성
                $this->currencyRepository->createCurrencyLog($inviter, 1, '친구 미션 완료 보상');

                Log::info('초대 포인트 지급', [
                    'inviter_id' => $inviter->id,
                    'invited_user_id' => $invitedUser->id,
                    'mission_id' => $mission->id
                ]);
            });

            return true;
        } catch (\Exception $e) {
            Log::error('InvitationService: Error rewarding inviter', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            return false;
        }
    }
}
