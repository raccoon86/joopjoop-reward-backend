<?php

declare(strict_types=1);

namespace App\Repositories\DeviceToken;

use App\Models\DeviceToken;

interface DeviceTokenRepositoryInterface
{
    /**
     * 디바이스 토큰을 등록하거나 업데이트합니다.
     *
     * @param array $data 등록할 데이터
     * @return DeviceToken
     */
    public function registerToken(array $data): DeviceToken;

    /**
     * 디바이스 토큰을 비활성화합니다.
     *
     * @param string $token 비활성화할 토큰
     * @return DeviceToken|null
     */
    public function deactivateToken(string $token): ?DeviceToken;

    /**
     * 토큰으로 디바이스 토큰을 찾습니다.
     *
     * @param string $token 찾을 토큰
     * @return DeviceToken|null
     */
    public function findByToken(string $token): ?DeviceToken;

    /**
     * 여러 디바이스 토큰의 마지막 사용 시간을 업데이트합니다.
     *
     * @param array $tokens 토큰 배열
     * @return bool
     */
    public function updateLastUsedAt(array $tokens): bool;

    public function deleteToken(string $token): bool;
} 