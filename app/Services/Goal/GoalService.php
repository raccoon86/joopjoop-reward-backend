<?php

namespace App\Services\Goal;

use App\Http\Resources\Api\Goal\GoalResource;
use App\Http\Responses\ApiResponse;
use App\Models\Goal;
use App\Models\User;
use App\Repositories\Attendance\AttendanceMissionRepository;
use App\Repositories\Currency\CurrencyRepository;
use App\Repositories\Goal\GoalRepository;
use App\Repositories\Voucher\VoucherRepository;
use App\Services\Voucher\VoucherService;
use Illuminate\Http\JsonResponse;

class GoalService
{
    protected GoalRepository $goalRepository;
    protected CurrencyRepository $currencyRepository;
    protected VoucherRepository $voucherRepository;
    protected AttendanceMissionRepository $attendanceMissionRepository;
    protected VoucherService $voucherService;
    public function __construct(
        GoalRepository $goalRepository,
        CurrencyRepository $currencyRepository,
        VoucherRepository $voucherRepository,
        AttendanceMissionRepository $attendanceMissionRepository,
        VoucherService $voucherService
    )
    {
        $this->goalRepository = $goalRepository;
        $this->currencyRepository = $currencyRepository;
        $this->voucherRepository = $voucherRepository;
        $this->attendanceMissionRepository = $attendanceMissionRepository;
        $this->voucherService = $voucherService;
    }

    public function listGoalVouchers(): JsonResponse
    {
        $vouchers = $this->voucherRepository->findAllActive()->where('is_goal', true)->get();

        $vouchers = $vouchers->map(function ($voucher) {
            return [
                'id' => $voucher->id,
                'name' => $voucher->name,
                'image' => $voucher->image_url,
            ];
        });

        return ApiResponse::success($vouchers);
    }

    public function setGoal(User $user, int $voucherId, int $value, string $voucherCode): JsonResponse
    {
        if(!$this->voucherRepository->checkVoucher($voucherId)) {
            return ApiResponse::fail("상품권이 존재하지 않습니다.");
        }

        if($value < 0) {
            return ApiResponse::fail("상품권 금액이 올바르지 않습니다.");
        }

        if($this->goalRepository->existedNotCompletedGoal($user)) {
            $currentGoal = $this->goalRepository->getUserGoal($user);
            $goal = $this->goalRepository->updateGoal($currentGoal, [
                'voucher_id' => $voucherId,
                'value' => $value,
                'voucher_code' => $voucherCode,
            ]);
            return ApiResponse::success(new GoalResource($goal));
        } else {
            $goal = $this->goalRepository->setGoal($user, $voucherId, $value, $voucherCode);
            return ApiResponse::success(new GoalResource($goal));
        }
    }

    public function getGoal(User $user): ?Goal
    {
        $goal = $this->goalRepository->getUserGoal($user);

        if ($goal) {
            // 목표 달성률 계산 및 상태 업데이트
            $percentage = $this->getGoalAchievementPercentage($user);
            \Log::info('목표 조회 및 상태 업데이트: ' . $goal->is_completed . ', 달성률: ' . $percentage . '%');
        }

        return $goal;
    }

    public function confirmPurchase(User $user, int $goalId): JsonResponse
    {
        $isGoal = $this->goalRepository->existedCompletedGoal($goalId);

        if(!$isGoal) {
            return ApiResponse::fail(null, '잘못된 경로입니다.');
        }

        $goal = $this->goalRepository->getProcessGoal($goalId);

        $isSuccess = $this->voucherService->purchaseVoucher($user, $goal->voucher_id, $goal->value, $goal->voucher_code);
        if(!$isSuccess) {
            \Log::error('목표 달성 상품권 구매 실패 : '.$isSuccess);
            return ApiResponse::fail(null, "상품권 구매가 실패했습니다.\n계속 문제가 발생 시 고객센터로 문의 바랍니다.\n 이메일 문의 : team.joopjoop@gmail.com");
        }

        $pointsToReturn = (int)($goal->value * 0.03);
        $user->currency->increment('points', $pointsToReturn);

        \Log::info('목표 달성 상품권 구매 성공 및 포인트 환급 : '.$isSuccess);

        $this->goalRepository->acquireGoal($goal);

        return ApiResponse::success('상품권 획득했습니다.');
    }

    /**
     * 목표 설정 달성 퍼센테이지 계산
     *
     * @param int $userId
     * @return array
     */
    public function getGoalAchievementPercentage(User $user): int
    {
        $finalPercentage = 0;
        $goal = $this->goalRepository->getUserGoal($user);
        $targetPoints = $goal->value ?? 0;
        // 유저의 보유 포인트 가져오기
        $userPoints = $user->currency->points ?? 0;

        // 목표 금액이 0일 경우 0% 반환
        if ($targetPoints === 0 || $userPoints === 0) {
            return $finalPercentage;
        }

        // 퍼센테이지 계산
        $percentage = ($userPoints / $targetPoints) * 100;

        // 100%를 초과하지 않도록 제한
        $finalPercentage = min((int)$percentage, 100);

        if($finalPercentage === 100) {
            $this->goalRepository->completeGoal($goal);
        } else {
            $this->goalRepository->updateGoal($goal, ['is_completed' => false]);
        }

        return $finalPercentage;
    }
}
