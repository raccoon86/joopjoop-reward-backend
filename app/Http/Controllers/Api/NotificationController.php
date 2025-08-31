<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\Notification\NotificationDetailResource;
use App\Http\Resources\Api\Notification\NotificationResource;
use App\Http\Responses\ApiResponse;
use App\Services\Notification\NotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * @OA\Tag(
 *     name="Notifications",
 *     description="공지사항 관련 API"
 * )
 */
class NotificationController extends Controller
{
    protected $notificationService;

    public function __construct(NotificationService $notificationService)
    {
        $this->notificationService = $notificationService;
    }

    /**
     * @OA\Get(
     *     path="/api/notifications",
     *     summary="공지사항 리스트 조회",
     *     tags={"Notifications"},
     *     @OA\Parameter(
     *         name="page",
     *         in="query",
     *         required=false,
     *         description="페이지 번호",
     *         @OA\Schema(type="integer", default=1)
     *     ),
     *     @OA\Parameter(
     *         name="per_page",
     *         in="query",
     *         required=false,
     *         description="페이지당 항목 수",
     *         @OA\Schema(type="integer", default=10)
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="공지사항 리스트 조회 성공",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="success"),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="result", type="array",
     *                     @OA\Items(
     *                         @OA\Property(property="id", type="integer"),
     *                         @OA\Property(property="notification_type_id", type="integer"),
     *                         @OA\Property(property="notification_type_name", type="string"),
     *                         @OA\Property(property="notification_type_color", type="string"),
     *                         @OA\Property(property="thumbnail", type="string"),
     *                         @OA\Property(property="title", type="string"),
     *                         @OA\Property(property="created_at", type="string", format="date-time"),
     *                         @OA\Property(property="start_date", type="string", format="date"),
     *                         @OA\Property(property="end_date", type="string", format="date")
     *                     )
     *                 ),
     *                 @OA\Property(property="meta", type="object",
     *                     @OA\Property(property="pagination", type="object",
     *                         @OA\Property(property="current_page", type="integer"),
     *                         @OA\Property(property="total_pages", type="integer"),
     *                         @OA\Property(property="total_items", type="integer"),
     *                         @OA\Property(property="per_page", type="integer")
     *                     ),
     *                     @OA\Property(property="timestamp", type="string", example="2025-01-06T12:00:30Z"),
     *                     @OA\Property(property="processing_time", type="integer", example=35),
     *                 )
     *             )
     *         )
     *     ),
     *     @OA\Response(response=500, description="서버 오류")
     * )
     */
    public function index(Request $request): JsonResponse
    {
        $perPage = $request->input('per_page', 10);
        $page = $request->input('page', 1);

        $notifications = $this->notificationService->getAllNotifications($perPage, $page);

        $meta = ApiResponse::getPaginationMeta($notifications);

        return ApiResponse::success(NotificationResource::collection($notifications), $meta);
    }

    /**
     * @OA\Get(
     *     path="/api/notifications/{id}",
     *     summary="공지사항 상세 조회",
     *     tags={"Notifications"},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="공지사항 ID",
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="공지사항 상세 조회 성공",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="success"),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="thumbnail", type="string"),
     *                 @OA\Property(property="title", type="string"),
     *                 @OA\Property(property="detail_image", type="string"),
     *                 @OA\Property(property="content", type="string"),
     *                 @OA\Property(property="created_at", type="string", format="date-time"),
     *                 @OA\Property(property="start_date", type="string", format="date"),
     *                 @OA\Property(property="end_date", type="string", format="date")
     *             ),
     *             @OA\Property(property="meta", type="object",
     *                 @OA\Property(property="timestamp", type="string", example="2025-01-06T12:00:30Z"),
     *                 @OA\Property(property="processing_time", type="integer", example=35),
     *             )
     *         )
     *     ),
     *     @OA\Response(response=404, description="공지사항을 찾을 수 없음"),
     *     @OA\Response(response=500, description="서버 오류")
     * )
     */
    public function show(int $id): JsonResponse
    {
        $notification = $this->notificationService->getNotificationById($id);

        if (!$notification) {
            return ApiResponse::fail(null, '공지사항을 찾을 수 없습니다.');
        }

        return ApiResponse::success(new NotificationDetailResource($notification));
    }
}
