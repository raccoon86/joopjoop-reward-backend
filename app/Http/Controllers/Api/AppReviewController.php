<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use App\Services\AppReview\AppReviewService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AppReviewController extends Controller
{
    /**
     * 앱 리뷰 서비스
     */
    protected AppReviewService $appReviewService;

    /**
     * 생성자
     */
    public function __construct(AppReviewService $appReviewService)
    {
        $this->appReviewService = $appReviewService;
    }

    /**
     * 앱 리뷰 토큰 생성 API
     *
     * @OA\Post(
     *     path="/api/app-review",
     *     summary="앱 리뷰 토큰 생성",
     *     tags={"AppReview"},
     *     security={{"bearerAuth":{}}},
     *     @OA\RequestBody(
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(
     *                 property="platform",
     *                 type="string",
     *                 enum={"android", "ios"},
     *                 description="앱 플랫폼"
     *             ),
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="성공",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="status", type="string", example="success"),
     *             @OA\Property(
     *                 property="data",
     *                 type="object",
     *                 @OA\Property(property="result", type="string", example="리뷰 토큰 생성 성공"),
     *                 @OA\Property(
     *                     property="meta",
     *                     type="object",
     *                     @OA\Property(property="timestamp", type="string", format="date-time"),
     *                     @OA\Property(property="processing_time", type="number", format="float")
     *                 )
     *             )
     *         )
     *     ),
     *     @OA\Response(response=400, description="잘못된 요청"),
     *     @OA\Response(response=500, description="서버 오류")
     * )
     */
    public function setAppReview(Request $request): JsonResponse
    {
        $user = $request->user();

        try {
            $this->appReviewService->setAppReview($user, $request->platform);

            return ApiResponse::success("리뷰 생성 성공");
        } catch (\Exception $e) {
            return ApiResponse::error( $e->getMessage(), "리뷰 생성 실패했거나 이미 존재합니다.");
        }
    }
}
