<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\DeviceToken\DeleteDeviceTokenRequest;
use App\Http\Requests\Api\DeviceToken\RegisterDeviceTokenRequest;
use App\Http\Responses\ApiResponse;
use App\Services\DeviceToken\DeviceTokenService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;

class DeviceTokenController extends Controller
{
    /**
     * @var DeviceTokenService
     */
    protected DeviceTokenService $deviceTokenService;

    /**
     * DeviceTokenController 생성자
     *
     * @param DeviceTokenService $deviceTokenService
     */
    public function __construct(DeviceTokenService $deviceTokenService)
    {
        $this->deviceTokenService = $deviceTokenService;
    }

    /**
     * @OA\Post(
     *     path="/api/device-tokens/register",
     *     summary="디바이스 토큰 등록",
     *     tags={"Device Token"},
     *     security={{"bearerAuth":{}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"token", "device_type"},
     *             @OA\Property(property="token", type="string", example="device_token", description="FCM 디바이스 토큰"),
     *             @OA\Property(property="device_id", type="string", example="device_id", description="디바이스 고유 식별자"),
     *             @OA\Property(property="device_type", type="string", example="android", description="디바이스 타입(android, ios, web)"),
     *             @OA\Property(property="app_version", type="string", example="1.0.0", description="앱 버전"),
     *             @OA\Property(property="test_push", type="boolean", example=false, description="테스트 푸시 발송 여부")
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="디바이스 토큰 등록 성공",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="success"),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="result", type="object",
     *                     @OA\Property(property="message", type="string", example="디바이스 토큰이 등록되었습니다.")
     *                 ),
     *                 @OA\Property(property="meta", type="object",
     *                     @OA\Property(property="timestamp", type="string", example="2025-01-06T12:00:30Z"),
     *                     @OA\Property(property="processing_time", type="integer", example=35)
     *                 )
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=422,
     *         description="유효성 검사 실패",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="fail"),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="errors", type="object")
     *             )
     *         )
     *     )
     * )
     */
    public function register(RegisterDeviceTokenRequest $request): JsonResponse
    {
        try {
            // 요청 데이터 가져오기
            $validatedData = $request->validated();
            $testPush = $request->has('test_push') ? (bool)$request->input('test_push') : false;
            
            // 사용자 ID 추가
            $validatedData['user_id'] = auth()->id();

            // 서비스를 통해 토큰 등록
            $deviceToken = $this->deviceTokenService->registerToken($validatedData, $testPush);

            // 성공 응답
            return ApiResponse::success([
                'message' => '디바이스 토큰이 등록되었습니다.',
                'device_token' => $deviceToken
            ]);
        } catch (\Throwable $e) {
            // 실패 응답
            return ApiResponse::error(null, '디바이스 토큰 등록 중 오류가 발생했습니다: ' . $e->getMessage());
        }
    }

    /**
     * @OA\Delete(
     *     path="/api/device-tokens/delete",
     *     summary="디바이스 토큰 삭제",
     *     tags={"Device Token"},
     *     security={{"bearerAuth":{}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"token"},
     *             @OA\Property(property="token", type="string", example="device_token", description="FCM 디바이스 토큰")
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="디바이스 토큰 삭제 성공",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="success"),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="result", type="object",
     *                     @OA\Property(property="message", type="string", example="디바이스 토큰이 삭제되었습니다.")
     *                 ),
     *                 @OA\Property(property="meta", type="object",
     *                     @OA\Property(property="timestamp", type="string", example="2025-01-06T12:00:30Z"),
     *                     @OA\Property(property="processing_time", type="integer", example=35)
     *                 )
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=422,
     *         description="유효성 검사 실패",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="fail"),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="errors", type="object")
     *             )
     *         )
     *     )
     * )
     */
    public function delete(DeleteDeviceTokenRequest $request): JsonResponse
    {
        try {
            // 요청 데이터 가져오기
            $token = $request->input('token');

            // 서비스를 통해 토큰 비활성화
            $deviceToken = $this->deviceTokenService->deleteToken($token);

            if (!$deviceToken) {
                return ApiResponse::fail(null, '토큰을 찾을 수 없습니다.');
            }

            // 성공 응답
            return ApiResponse::success([
                'message' => '디바이스 토큰이 삭제되었습니다.'
            ]);
        } catch (\Throwable $e) {
            // 실패 응답
            return ApiResponse::error(null, '디바이스 토큰 비활성화 중 오류가 발생했습니다: ' . $e->getMessage());
        }
    }
}
