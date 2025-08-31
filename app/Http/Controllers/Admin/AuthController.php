<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Tymon\JWTAuth\Facades\JWTAuth;

/**
 * 어드민 인증 컨트롤러
 */
class AuthController extends Controller
{
    /**
     * 어드민 로그인 처리
     *
     * @OA\Post(
     *     path="/api/admin/auth/login",
     *     summary="어드민 로그인",
     *     tags={"Admin Auth"},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             @OA\Property(property="email", type="string", example="admin@example.com"),
     *             @OA\Property(property="password", type="string", example="password")
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="성공",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="success"),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="result", type="object",
     *                     @OA\Property(property="access_token", type="string"),
     *                     @OA\Property(property="token_type", type="string", example="bearer"),
     *                     @OA\Property(property="expires_in", type="integer", example=3600)
     *                 ),
     *                 @OA\Property(property="meta", type="object",
     *                     @OA\Property(property="timestamp", type="string", example="2025-05-09 10:00:00"),
     *                     @OA\Property(property="processing_time", type="string", example="0.000000")
     *                 )
     *             )
     *         )
     *     ),
     *     @OA\Response(response=401, description="인증 실패"),
     *     @OA\Response(response=500, description="서버 오류")
     * )
     */
    public function login(Request $request): JsonResponse
    {
        try {
            $credentials = $request->validate([
                'email' => 'required|email',
                'password' => 'required|string',
            ]);

            // 이메일로 사용자 조회
            $user = User::where('email', $credentials['email'])->first();

            // 사용자가 없거나 관리자가 아닌 경우
            if (!$user || !$user->isAdmin()) {
                Log::warning('Admin login attempt from non-admin user', [
                    'email' => $credentials['email'],
                    'ip' => $request->ip(),
                    'user_agent' => $request->userAgent(),
                ]);
                return ApiResponse::fail(null, '관리자 계정이 아닙니다.');
            }

            // 비밀번호 확인
            if (!Hash::check($credentials['password'], $user->password)) {
                Log::warning('Admin login attempt with wrong password', [
                    'email' => $credentials['email'],
                    'ip' => $request->ip(),
                    'user_agent' => $request->userAgent(),
                ]);
                return ApiResponse::fail(null, '이메일 또는 비밀번호가 올바르지 않습니다.');
            }

            // 로그인 상태가 비활성화된 경우
            if (!$user->is_active) {
                return ApiResponse::fail(null, '비활성화된 계정입니다. 관리자에게 문의하세요.');
            }

            // 휴면 계정인 경우
            if ($user->is_dormant) {
                return ApiResponse::fail(null, '휴면 계정입니다. 관리자에게 문의하세요.');
            }

            // JWT 토큰 생성
            $token = JWTAuth::fromUser($user);
            $refreshToken = JWTAuth::fromUser($user, ['exp' => now()->addDays(30)->timestamp]);
            // 마지막 로그인 시간 업데이트
            $user->last_login_at = now();
            $user->save();

            return ApiResponse::success([
                'access_token' => $token,
                'token_type' => 'bearer',
                'expires_in' => config('jwt.ttl', 60) * 60,
            ]);
        } catch (\Exception $e) {
            Log::error('Admin login error', [
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return ApiResponse::error(null, '로그인 처리 중 오류가 발생했습니다.');
        }
    }

    /**
     * 어드민 로그아웃 처리
     *
     * @OA\Post(
     *     path="/api/admin/auth/logout",
     *     summary="어드민 로그아웃",
     *     tags={"Admin Auth"},
     *     security={{"bearerAuth":{}}},
     *     @OA\Response(
     *         response=200,
     *         description="성공",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="success"),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="result", type="string", example="로그아웃되었습니다.")
     *             )
     *         )
     *     ),
     *     @OA\Response(response=401, description="인증 실패"),
     *     @OA\Response(response=500, description="서버 오류")
     * )
     */
    public function logout(Request $request): JsonResponse
    {
        try {
            $user = Auth::user();
            Log::info('Admin logout', [
                'user_id' => $user?->id,
                'email' => $user?->email,
                'ip' => $request->ip(),
            ]);

            Auth::logout();
            return ApiResponse::success('로그아웃되었습니다.');
        } catch (\Exception $e) {
            Log::error('Admin logout error', [
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return ApiResponse::error(null, '로그아웃 처리 중 오류가 발생했습니다.');
        }
    }

    /**
     * 현재 인증된 어드민 정보 조회
     *
     * @OA\Get(
     *     path="/api/admin/auth/me",
     *     summary="현재 인증된 어드민 정보 조회",
     *     tags={"Admin Auth"},
     *     security={{"bearerAuth":{}}},
     *     @OA\Response(
     *         response=200,
     *         description="성공",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="success"),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="id", type="integer", example=1),
     *                 @OA\Property(property="name", type="string", example="Admin User"),
     *                 @OA\Property(property="email", type="string", example="admin@example.com"),
     *                 @OA\Property(property="user_role", type="string", example="admin")
     *             )
     *         )
     *     ),
     *     @OA\Response(response=401, description="인증 실패"),
     *     @OA\Response(response=500, description="서버 오류")
     * )
     */
    public function me(): JsonResponse
    {
        try {
            $user = Auth::user();
            
            // 관리자가 아닌 경우 접근 거부
            if (!$user || !$user->isAdmin()) {
                return ApiResponse::fail(null, '관리자 권한이 필요합니다.', 403);
            }

            return ApiResponse::success([
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'user_role' => $user->user_role,
            ]);
        } catch (\Exception $e) {
            Log::error('Admin me error', [
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return ApiResponse::error(null, '사용자 정보 조회 중 오류가 발생했습니다.');
        }
    }

    /**
     * 토큰 갱신
     *
     * @OA\Post(
     *     path="/api/admin/auth/refresh",
     *     summary="어드민 토큰 갱신",
     *     tags={"Admin Auth"},
     *     security={{"bearerAuth":{}}},
     *     @OA\Response(
     *         response=200,
     *         description="성공",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="success"),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="access_token", type="string"),
     *                 @OA\Property(property="token_type", type="string", example="bearer"),
     *                 @OA\Property(property="expires_in", type="integer", example=3600)
     *             )
     *         )
     *     ),
     *     @OA\Response(response=401, description="인증 실패"),
     *     @OA\Response(response=500, description="서버 오류")
     * )
     */
    public function refresh(): JsonResponse
    {
        try {
            $token = JWTAuth::parseToken()->refresh();

            return ApiResponse::success([
                'access_token' => $token,
                'token_type' => 'bearer',
                'expires_in' => config('jwt.ttl', 60) * 60,
            ]);
        } catch (\Exception $e) {
            Log::error('Admin token refresh error', [
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return ApiResponse::error(null, '토큰 갱신 중 오류가 발생했습니다.');
        }
    }
} 