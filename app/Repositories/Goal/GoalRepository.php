<?php

namespace App\Repositories\Goal;

use App\Models\Goal;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use phpDocumentor\Reflection\Types\False_;
use function App\Repositories\now;

class GoalRepository
{
    public function existedNotCompletedGoal(User $user): bool
    {
        return Goal::where('user_id', $user->id)->where('is_completed', false)->exists();
    }

    public function existedCompletedGoal(int $goalId): bool
    {
        return Goal::where('id', $goalId)->where('is_completed', true)->exists();
    }

    public function setGoal(User $user, int $voucherId, int $value, string $voucherCode): Goal
    {
        return Goal::create([
            'user_id' => $user->id,
            'voucher_id' => $voucherId,
            'value' => $value,
            'voucher_code' => $voucherCode,
            'start_date' => now(),
        ]);
    }

    public function updateGoal(Goal $goal, array $data): Goal
    {
        $goal->update($data);
        return $goal;
    }

    public function getUserGoal(User $user): ?Goal
    {
        return Goal::where('user_id', $user->id)->where('is_acquired', false)->orderBy('created_at', 'desc')->first();
    }
    public function getProcessGoal(int $goalId): Goal
    {
        return Goal::where('id', $goalId)->whereNull('acquired_date')->first();
    }

    public function completeGoal(Goal $goal): void
    {
        $goal->update(attributes: ['is_completed' => true, 'completed_date' => now()]);
    }

    public function acquireGoal(Goal $goal): void
    {
        $goal->update(attributes: ['is_acquired' => true, 'acquired_date' => now()]);
    }
}
