<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Point\GrantPointRequest;
use App\Models\User;
use App\Services\Point\PointService;
use Illuminate\Http\JsonResponse;
use App\Http\Responses\ApiResponse;

class PointController extends Controller
{
    public function __construct(
        private readonly PointService $pointService
    ) {
    }

    /**
     * @OA\Post(
     *     path="/api/admin/points/grant",
     *     summary="포인트 부여",
     *     tags={"Admin Point"},
     *     security={{"bearerAuth":{}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"user_id", "points", "description", "type"},
     *             @OA\Property(property="user_id", type="integer", example=1, description="사용자 ID"),
     *             @OA\Property(property="points", type="integer", example=1000, description="부여할 포인트"),
     *             @OA\Property(property="description", type="string", example="이벤트 참여 보상", description="포인트 지급 사유"),
     *             @OA\Property(property="type", type="string", example="event_reward", description="포인트 지급 유형", enum={"system_reward", "event_reward", "admin_grant", "promotion"})
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="포인트 부여 성공",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="success"),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="result", type="string", example="포인트가 성공적으로 부여되었습니다."),
     *                 @OA\Property(property="meta", type="object",
     *                     @OA\Property(property="timestamp", type="string", example="2024-03-21T00:00:00.000000Z"),
     *                     @OA\Property(property="processing_time", type="float", example=0.012345)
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
     *                 @OA\Property(property="result", type="object"),
     *                 @OA\Property(property="error", type="string", example="유효성 검사 실패"),
     *                 @OA\Property(property="meta", type="object")
     *             )
     *         )
     *     )
     * )
     * 유저에게 포인트를 부여합니다.
     *
     * @param GrantPointRequest $request
     * @return JsonResponse
     */
    public function grantPoint(GrantPointRequest $request): JsonResponse
    {
        $user = User::findOrFail($request->user_id);
        
        $this->pointService->grantPoint(
            user: $user,
            points: $request->points,
            description: $request->description,
            type: $request->type
        );

        return ApiResponse::success('포인트가 성공적으로 부여되었습니다.');
    }
} 