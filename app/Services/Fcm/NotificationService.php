<?php

declare(strict_types=1);

namespace App\Services\Fcm;

use App\Facades\Fcm;
use App\Models\DeviceToken;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;

class NotificationService
{
    /**
     * 단일 사용자에게 푸시 알림 전송
     *
     * @param User $user 알림을 받을 사용자
     * @param string $title 알림 제목
     * @param string $body 알림 내용
     * @param array $data 추가 데이터
     * @param array $options 추가 옵션
     * @return array 결과 배열
     */
    public function sendToUser(
        User $user,
        string $title,
        string $body,
        array $data = [],
        array $options = []
    ): array {
        // 사용자의 활성 디바이스 토큰 가져오기
        $tokens = $user->activeDeviceTokens()->pluck('token')->toArray();

        if (empty($tokens)) {
            return [
                'success' => false,
                'message' => '활성화된 디바이스 토큰을 찾을 수 없습니다.',
                'user_id' => $user->id,
            ];
        }

        // 여러 디바이스에 알림 전송
        $result = Fcm::sendToMultipleDevices($tokens, $title, $body, $data, $options);

        // 토큰 사용 시간 업데이트
        DeviceToken::whereIn('token', $tokens)->update(['last_used_at' => now()]);

        return array_merge($result, [
            'user_id' => $user->id,
            'tokens_count' => count($tokens),
        ]);
    }

    /**
     * 여러 사용자에게 푸시 알림 전송
     *
     * @param Collection $users 알림을 받을 사용자 컬렉션
     * @param string $title 알림 제목
     * @param string $body 알림 내용
     * @param array $data 추가 데이터
     * @param array $options 추가 옵션
     * @return array 결과 배열
     */
    public function sendToUsers(
        Collection $users,
        string $title,
        string $body,
        array $data = [],
        array $options = []
    ): array {
        $results = [];
        $success = 0;
        $failed = 0;

        foreach ($users as $user) {
            $result = $this->sendToUser($user, $title, $body, $data, $options);
            $results[] = $result;

            if ($result['success']) {
                $success++;
            } else {
                $failed++;
            }
        }

        return [
            'success' => $success > 0,
            'total_users' => $users->count(),
            'success_count' => $success,
            'failed_count' => $failed,
            'results' => $results,
        ];
    }

    /**
     * 주제(topic)에 푸시 알림 전송
     *
     * @param string $topic 토픽 이름
     * @param string $title 알림 제목
     * @param string $body 알림 내용
     * @param array $data 추가 데이터
     * @param array $options 추가 옵션
     * @return array 결과 배열
     */
    public function sendToTopic(
        string $topic,
        string $title,
        string $body,
        array $data = [],
        array $options = []
    ): array {
        return Fcm::sendToTopic($topic, $title, $body, $data, $options);
    }

    /**
     * 특정 조건에 맞는 사용자에게 푸시 알림 전송
     *
     * @param array $condition 사용자 필터링 조건
     * @param string $title 알림 제목
     * @param string $body 알림 내용
     * @param array $data 추가 데이터
     * @param array $options 추가 옵션
     * @return array 결과 배열
     */
    public function sendToUsersWhere(
        array $condition,
        string $title,
        string $body,
        array $data = [],
        array $options = []
    ): array {
        $users = User::where($condition)->get();
        
        return $this->sendToUsers($users, $title, $body, $data, $options);
    }
} 