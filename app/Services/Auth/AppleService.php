<?php

declare(strict_types=1);

namespace App\Services\Auth;

use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Lcobucci\JWT\Configuration as JwtConfiguration;
use Lcobucci\JWT\Signer\Ecdsa\Sha256;
use Lcobucci\JWT\Signer\Key\InMemory;

class AppleService
{
    /**
     * ID 토큰 파싱하여 사용자 정보 추출
     *
     * @param string $accessToken
     * @return object|null
     */
    public function parseAccessToken(string $accessToken): ?object
    {
        try {
            Log::info('AppleService: ID 토큰 파싱 시작', [
                'token_length' => strlen($accessToken)
            ]);

            // 안전한 파싱 로직
            $parts = explode('.', $accessToken);
            if (count($parts) !== 3) {
                Log::error('AppleService: 유효하지 않은 ID 토큰 형식');
                return null;
            }

            // base64url 디코딩 처리
            $payload = str_replace(['-', '_'], ['+', '/'], $parts[1]);
            // 패딩 추가
            $payload = base64_decode($payload . str_repeat('=', (4 - (strlen($payload) % 4)) % 4));

            if (!$payload) {
                Log::error('AppleService: ID 토큰 페이로드 디코딩 실패');
                return null;
            }

            $claims = json_decode($payload, false);

            if (!$claims || !isset($claims->sub)) {
                Log::error('AppleService: ID 토큰 파싱 실패', [
                    'claims_exists' => isset($claims),
                    'sub_exists' => isset($claims->sub),
                    'email_exists' => isset($claims->email)
                ]);
                return null;
            }

            Log::info('AppleService: ID 토큰 파싱 성공', [
                'sub' => $claims->sub,
                'email_exists' => isset($claims->email)
            ]);

            // 소셜 로그인 표준 형식의 객체로 변환
            $socialUser = new \stdClass();
            $socialUser->id = $claims->sub;
            $socialUser->email = $claims->email ?? null;
            $socialUser->email_verified = $claims->email_verified ?? false;
            $socialUser->is_private_email = $claims->is_private_email ?? false;
            $socialUser->name = $claims->name ?? null;

            // 추가 정보를 보존
            $socialUser->user = [
                'sub' => $claims->sub,
                'email' => $claims->email ?? null,
                'email_verified' => $claims->email_verified ?? false,
                'is_private_email' => $claims->is_private_email ?? false,
                'full_name' => $claims->name ?? null,
            ];

            return $socialUser;
        } catch (\Exception $e) {
            Log::error('AppleService: ID 토큰 파싱 오류', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            return null;
        }
    }
}
