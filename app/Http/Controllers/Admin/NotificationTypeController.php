<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\NotificationType\StoreNotificationTypeRequest;
use App\Http\Requests\Admin\NotificationType\UpdateNotificationTypeRequest;
use App\Http\Resources\Admin\Notification\NotificationTypeResource;
use App\Http\Responses\ApiResponse;
use App\Services\Notification\NotificationTypeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * @OA\Tag(
 *     name="Admin Notification Types",
 *     description="공지사항 유형 관리 API"
 * )
 */
class NotificationTypeController extends Controller
{
    protected NotificationTypeService $notificationTypeService;

    public function __construct(NotificationTypeService $notificationTypeService)
    {
        $this->notificationTypeService = $notificationTypeService;
    }

    /**
     * @OA\Get(
     *     path="/api/admin/notification-types",
     *     summary="공지사항 유형 목록 조회",
     *     tags={"Admin Notification Types"},
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="page",
     *         in="query",
     *         required=false,
     *         @OA\Schema(type="integer", default=1)
     *     ),
     *     @OA\Parameter(
     *         name="per_page",
     *         in="query",
     *         required=false,
     *         @OA\Schema(type="integer", default=10)
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="성공",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="success"),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="result", type="array",
     *                     @OA\Items(
     *                         @OA\Property(property="id", type="integer"),
     *                         @OA\Property(property="name", type="string"),
     *                         @OA\Property(property="color", type="string"),
     *                         @OA\Property(property="created_at", type="string", format="date-time"),
     *                         @OA\Property(property="updated_at", type="string", format="date-time")
     *                     )
     *                 ),
     *                 @OA\Property(property="meta", type="object",
     *                     @OA\Property(property="pagination", type="object",
     *                         @OA\Property(property="current_page", type="integer", example=1),
     *                         @OA\Property(property="total_pages", type="integer", example=10),
     *                         @OA\Property(property="total_items", type="integer", example=100),
     *                         @OA\Property(property="per_page", type="integer", example=10)
     *                     ),
     *                     @OA\Property(property="timestamp", type="string", example="2025-01-06T12:00:30Z"),
     *                     @OA\Property(property="processing_time", type="integer", example=35)
     *                 )
     *             )
     *         )
     *     )
     * )
     */
    public function index(Request $request): JsonResponse
    {
        $perPage = $request->input('per_page', 10);
        $page = $request->input('page', 1);

        $types = $this->notificationTypeService->getAllNotificationTypes($perPage, $page);

        $meta = ApiResponse::getPaginationMeta($types);
        return ApiResponse::success(NotificationTypeResource::collection($types), $meta);
    }

    /**
     * @OA\Post(
     *     path="/api/admin/notification-types",
     *     summary="공지사항 유형 생성",
     *     tags={"Admin Notification Types"},
     *     security={{"bearerAuth":{}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"name"},
     *             @OA\Property(property="name", type="string", description="공지사항 유형 이름"),
     *             @OA\Property(property="color", type="string", description="공지사항 유형 색상"),
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="공지사항 유형 생성 성공",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="success", description="응답 상태"),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="result", type="string", example="공지사항 유형이 생성되었습니다.", description="결과 메시지"),
     *                 @OA\Property(property="meta", type="object",
     *                     @OA\Property(property="timestamp", type="string", example="2025-01-06T12:00:30Z"),
     *                     @OA\Property(property="processing_time", type="integer", example=35)
     *                 )
     *             )
     *         )
     *     )
     * )
     */
    public function store(StoreNotificationTypeRequest $request): JsonResponse
    {
        $type = $this->notificationTypeService->createNotificationType($request->validated());
        return ApiResponse::success(new NotificationTypeResource($type));
    }

    /**
     * @OA\Get(
     *     path="/api/admin/notification-types/{id}",
     *     summary="공지사항 유형 상세 조회",
     *     tags={"Admin Notification Types"},
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="성공",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="success"),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="result", type="object",
     *                      @OA\Property(property="id", type="integer"),
     *                      @OA\Property(property="name", type="string"),
     *                      @OA\Property(property="color", type="string"),
     *                      @OA\Property(property="created_at", type="string", format="date-time"),
     *                      @OA\Property(property="updated_at", type="string", format="date-time")
     *                 )
     *             )
     *         )
     *     )
     * )
     */
    public function show(int $id): JsonResponse
    {
        $type = $this->notificationTypeService->getNotificationTypeById($id);
        return ApiResponse::success(new NotificationTypeResource($type));
    }

    /**
     * @OA\Post(
     *     path="/api/admin/notification-types/{id}",
     *     summary="공지사항 유형 수정",
     *     tags={"Admin Notification Types"},
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             @OA\Property(property="name", type="string"),
     *             @OA\Property(property="color", type="string"),
     *             @OA\Property(property="_method", type="string", example="PUT"),
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="성공",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="success"),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="result", type="string", example="수정되었습니다."),
     *                 @OA\Property(property="meta", type="object",
     *                     @OA\Property(property="timestamp", type="string", example="2025-01-06T12:00:30Z"),
     *                     @OA\Property(property="processing_time", type="integer", example=35)
     *                 )
     *             )
     *         )
     *     )
     * )
     */
    public function update(UpdateNotificationTypeRequest $request, int $id): JsonResponse
    {
        $type = $this->notificationTypeService->updateNotificationType($id, $request->validated());
        return ApiResponse::success(new NotificationTypeResource($type));
    }

    /**
     * @OA\Delete(
     *     path="/api/admin/notification-types/{id}",
     *     summary="공지사항 유형 삭제",
     *     tags={"Admin Notification Types"},
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="성공",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="success"),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="result", type="string", example="삭제되었습니다."),
     *                 @OA\Property(property="meta", type="object",
     *                     @OA\Property(property="timestamp", type="string", example="2025-01-06T12:00:30Z"),
     *                     @OA\Property(property="processing_time", type="integer", example=35)
     *                 )
     *             )
     *         )
     *     )
     * )
     */
    public function destroy(int $id): JsonResponse
    {
        $this->notificationTypeService->deleteNotificationType($id);
        return ApiResponse::success("삭제되었습니다.");
    }
}
