<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use App\Models\AppVersion;
use Illuminate\Http\JsonResponse;

/**
 * @OA\Tag(
 *     name="Version",
 *     description="앱 버전 관리 API"
 * )
 */
class VersionController extends Controller
{
    /**
     * @OA\Get(
     *     path="/api/version",
     *     summary="앱 버전 정보 조회",
     *     description="현재 앱의 버전 정보와 업데이트 필요 여부를 조회합니다.",
     *     tags={"Version"},
     *     @OA\Response(
     *         response=200,
     *         description="버전 정보 조회 성공",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="status", type="string", example="success"),
     *             @OA\Property(property="data",type="object",
     *                 @OA\Property(property="result", type="object",
     *                     @OA\Property(property="app_version", type="string", example="1.0.0"),
     *                     @OA\Property(property="web_version", type="string", example="1.0.0"),
     *                 ),
     *                 @OA\Property(property="meta", type="object",
     *                     @OA\Property(property="timestamp", type="string", example="2025-02-20 10:00:00"),
     *                     @OA\Property(property="processing_time", type="number", example=0.12),
     *                 ),
     *             ),
     *         ),
     *     ),
     * )
     */
    public function check(): JsonResponse
    {
        $currentVersion = AppVersion::latest()->first();
        return ApiResponse::success([
            'app_version' => $currentVersion->app_version,
            'web_version' => $currentVersion->web_version,
        ]);
    }
} 