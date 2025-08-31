<?php

declare(strict_types=1);

namespace App\Services\DeviceToken;

use App\Facades\Fcm;
use App\Models\DeviceToken;
use App\Repositories\DeviceToken\DeviceTokenRepositoryInterface;
use Illuminate\Support\Facades\Auth;

class DeviceTokenService
{
    /**
     * @var DeviceTokenRepositoryInterface
     */
    protected DeviceTokenRepositoryInterface $deviceTokenRepository;

    /**
     * DeviceTokenService 생성자
     *
     * @param DeviceTokenRepositoryInterface $deviceTokenRepository
     */
    public function __construct(DeviceTokenRepositoryInterface $deviceTokenRepository)
    {
        $this->deviceTokenRepository = $deviceTokenRepository;
    }

    /**
     * 디바이스 토큰을 등록합니다.
     *
     * @param array $data
     * @param bool $testPush
     * @return DeviceToken
     */
    public function registerToken(array $data, bool $testPush = false): DeviceToken
    {
        // Facade 대신 Request 객체를 통해 전달받은 user_id 사용
        $userId = $data['user_id'] ?? null;

        $registerData = [
            'token' => $data['token'],
            'device_id' => $data['device_id'] ?? null,
            'device_type' => $data['device_type'],
            'app_version' => $data['app_version'] ?? null,
            'user_id' => $userId,
        ];

        // 디바이스 토큰 등록
        $deviceToken = $this->deviceTokenRepository->registerToken($registerData);

        return $deviceToken;
    }

    /**
     * 디바이스 토큰을 비활성화합니다.
     *
     * @param string $token
     * @return DeviceToken|null
     */
    public function deactivateToken(string $token): ?DeviceToken
    {
        return $this->deviceTokenRepository->deactivateToken($token);
    }

    /**
     * 디바이스 토큰을 삭제합니다.
     *
     * @param string $token
     * @return bool
     */
    public function deleteToken(string $token): bool
    {
        return $this->deviceTokenRepository->deleteToken($token);
    }
    /**
     * 테스트 푸시 알림을 전송합니다.
     *
     * @param string $token
     * @return array
     */
    protected function sendTestPush(string $token): array
    {
        return Fcm::sendToDevice(
            $token,
            '푸시 알림 테스트',
            '디바이스 토큰이 성공적으로 등록되었습니다.',
            ['type' => 'test_push']
        );
    }
} 