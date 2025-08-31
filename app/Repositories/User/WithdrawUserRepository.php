<?php

namespace App\Repositories\User;

use App\Models\WithdrawUser;

class WithdrawUserRepository
{
    /**
     * 탈퇴 사용자 생성
     */
    public function create(array $data): WithdrawUser
    {
        return WithdrawUser::create($data);
    }

    /**
     * 전화번호로 탈퇴 사용자 찾기
     */
    public function findByPhoneNumber(string $phoneNumber): ?WithdrawUser
    {
        return WithdrawUser::where('phone_number', $phoneNumber)->first();
    }

    /**
     * 소셜 ID로 탈퇴 사용자 찾기
     */
    public function findBySocialId(string $socialId): ?WithdrawUser
    {
        return WithdrawUser::where('social_id', $socialId)->first();
    }

    /**
     * 특정 날짜 이후 탈퇴한 사용자 확인
     */
    public function existsAfterDate(string $phoneNumber, string $date): bool
    {
        return WithdrawUser::where('phone_number', $phoneNumber)
            ->where('date', '>=', $date)
            ->exists();
    }
}
