<?php

declare(strict_types=1);

namespace App\Repositories\DeviceToken;

use App\Models\DeviceToken;

class DeviceTokenRepository implements DeviceTokenRepositoryInterface
{
    /**
     * @var DeviceToken
     */
    protected DeviceToken $model;

    /**
     * DeviceTokenRepository 생성자
     *
     * @param DeviceToken $model
     */
    public function __construct(DeviceToken $model)
    {
        $this->model = $model;
    }

    /**
     * 디바이스 토큰을 등록하거나 업데이트합니다.
     *
     * @param array $data 등록할 데이터
     * @return DeviceToken
     */
    public function registerToken(array $data): DeviceToken
    {
        return $this->model->updateOrCreate(
            [
                'token' => $data['token'],
            ],
            [
                'user_id' => $data['user_id'] ?? null,
                'device_id' => $data['device_id'] ?? null,
                'device_type' => $data['device_type'],
                'app_version' => $data['app_version'] ?? null,
                'last_used_at' => now(),
                'is_active' => true,
            ]
        );
    }

    /**
     * 디바이스 토큰을 비활성화합니다.
     *
     * @param string $token 비활성화할 토큰
     * @return DeviceToken|null
     */
    public function deactivateToken(string $token): ?DeviceToken
    {
        $deviceToken = $this->findByToken($token);

        if ($deviceToken) {
            $deviceToken->update([
                'is_active' => false
            ]);
            return $deviceToken;
        }

        return null;
    }

    /**
     * 토큰으로 디바이스 토큰을 찾습니다.
     *
     * @param string $token 찾을 토큰
     * @return DeviceToken|null
     */
    public function findByToken(string $token): ?DeviceToken
    {
        return $this->model->where('token', $token)->first();
    }

    /**
     * 여러 디바이스 토큰의 마지막 사용 시간을 업데이트합니다.
     *
     * @param array $tokens 토큰 배열
     * @return bool
     */
    public function updateLastUsedAt(array $tokens): bool
    {
        return $this->model->whereIn('token', $tokens)
            ->update(['last_used_at' => now()]) > 0;
    }

    /**
     * 디바이스 토큰을 삭제합니다.
     *
     * @param string $token 삭제할 토큰
     * @return bool
     */
    public function deleteToken(string $token): bool
    {
        return $this->model->where('token', $token)->delete() > 0;
    }
}
