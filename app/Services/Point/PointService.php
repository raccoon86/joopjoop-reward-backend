<?php

namespace App\Services\Point;

use App\Models\User;
use App\Models\CurrencyLog;
use Illuminate\Support\Facades\DB;
use Exception;

class PointService
{
    /**
     * 유저에게 포인트를 부여합니다.
     *
     * @param User $user
     * @param int $points
     * @param ?string $description
     * @param ?string $type
     * @throws PointException
     * @return void
     */
    public function grantPoint(
        User $user,
        int $points,
        ?string $description,
        ?string $type
    ): void
    {
        info("포인트 : {$points}");
        try {
            DB::transaction(function () use ($user, $points, $description, $type) {
                // 유저 포인트 업데이트
                $user->currency->increment('points', $points);

                $description = $description ?? '포인트 지급';
                $type = $type ?? 'system_reward';

                info('포인트 업데이트', [
                    'description' => $description,
                    'type' => $type,
                ]);
                // 포인트 지급 로그 기록
                CurrencyLog::create([
                    'user_id' => $user->id,
                    'status' => 'earn',
                    'points' => $points,
                    'total_points' => $user->currency->points,
                    'description' => $this->generateDescription($type, $description)
                ]);
            });
        } catch (\Exception $e) {
            throw new Exception('포인트 부여 중 오류가 발생했습니다: ' . $e->getMessage());
        }
    }

    /**
     * 포인트 지급 설명을 생성합니다.
     *
     * @param string $type
     * @param string $description
     * @return string
     */
    private function generateDescription(string $type, string $description): string
    {
        $typeDescriptions = [
            'system_reward' => '[시스템 보상]',
            'event_reward' => '[이벤트 보상]',
            'admin_grant' => '[관리자 지급]',
            'promotion' => '[프로모션]',
        ];

        $prefix = $typeDescriptions[$type] ?? '[기타]';
        return "{$prefix} {$description}";
    }
}
