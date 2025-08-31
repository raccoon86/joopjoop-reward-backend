<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use App\Services\Version\VersionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class VersionController extends Controller
{
    protected VersionService $versionService;

    public function __construct(VersionService $versionService)
    {
        $this->versionService = $versionService;
    }

    /**
     * @OA\Post(
     *     path="/api/admin/version/update",
     *     summary="앱 버전 정보 업데이트",
     *     tags={"Admin Version"},
     *     security={{"bearerAuth":{}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             @OA\Property(property="app_version", type="string", example="1.0.0"),
     *             @OA\Property(property="web_version", type="string", example="1.0.0"),
     *             @OA\Property(property="_method", type="string", example="PUT"),
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="버전 정보 업데이트 성공",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="success"),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="result", type="object",
     *                     @OA\Property(property="id", type="integer", example=1),
     *                     @OA\Property(property="app_version", type="string", example="1.0.0"),
     *                     @OA\Property(property="web_version", type="string", example="1.0.0"),
     *                     @OA\Property(property="created_at", type="string", format="date-time"),
     *                     @OA\Property(property="updated_at", type="string", format="date-time")
     *                 ),
     *                 @OA\Property(property="meta", type="object",
     *                     @OA\Property(property="timestamp", type="string", example="2025-01-06T12:00:30Z"),
     *                     @OA\Property(property="processing_time", type="integer", example=35)
     *                 )
     *             )
     *         )
     *     ),
     *     @OA\Response(response=401, description="인증 실패"),
     *     @OA\Response(response=500, description="서버 오류")
     * )
     */
    public function update(Request $request): JsonResponse
    {
        $version = $this->versionService->updateVersion($request->all());
        return ApiResponse::success($version);
    }

    /**
     * @OA\Get(
     *     path="/api/admin/version/check",
     *     summary="현재 앱 버전 정보 조회",
     *     tags={"Admin Version"},
     *     security={{"bearerAuth":{}}},
     *     @OA\Response(
     *         response=200,
     *         description="버전 정보 조회 성공",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="success"),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="result", type="object",
     *                     @OA\Property(property="id", type="integer", example=1),
     *                     @OA\Property(property="app_version", type="string", example="1.0.0"),
     *                     @OA\Property(property="web_version", type="string", example="1.0.0"),
     *                     @OA\Property(property="created_at", type="string", format="date-time"),
     *                     @OA\Property(property="updated_at", type="string", format="date-time")
     *                 ),
     *                 @OA\Property(property="meta", type="object",
     *                     @OA\Property(property="timestamp", type="string", example="2025-01-06T12:00:30Z"),
     *                     @OA\Property(property="processing_time", type="integer", example=35)
     *                 )
     *             )
     *         )
     *     ),
     *     @OA\Response(response=404, description="버전 정보 없음"),
     *     @OA\Response(response=500, description="서버 오류")
     * )
     */
    public function check(Request $request): JsonResponse
    {
        $version = $this->versionService->getCurrentVersion();
        return ApiResponse::success($version);
    }
}
