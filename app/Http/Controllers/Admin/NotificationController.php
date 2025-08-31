<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Notification\StoreNotificationRequest;
use App\Http\Requests\Admin\Notification\UpdateNotificationRequest;
use App\Http\Resources\Admin\Notification\NotificationResource;
use App\Http\Resources\Api\Notification\NotificationDetailResource;
use App\Http\Responses\ApiResponse;
use App\Services\Notification\NotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/**
 * @OA\Tag(
 *     name="Admin Notifications",
 *     description="공지사항 관리 API"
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
     *     path="/api/admin/notifications",
     *     summary="공지사항 리스트 조회",
     *     tags={"Admin Notifications"},
     *     security={{"bearerAuth":{}}},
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
     *             type="object",
     *             @OA\Property(property="status", type="string", example="success"),
     *             @OA\Property(property="data", type="object",
     *                @OA\Property(property="result", type="array",
     *                    @OA\Items(
     *                        @OA\Property(property="id", type="integer"),
     *                        @OA\Property(property="notification_type_id", type="integer"),
     *                        @OA\Property(property="notification_type_name", type="string"),
     *                        @OA\Property(property="notification_type_color", type="string"),
     *                        @OA\Property(property="thumbnail", type="string"),
     *                        @OA\Property(property="title", type="string"),
     *                        @OA\Property(property="start_date", type="datetime"),
     *                        @OA\Property(property="end_date", type="datetime"),
     *                        @OA\Property(property="created_at", type="datetime"),
     *                        @OA\Property(property="updated_at", type="datetime")
     *                    ),
     *                ),
     *                @OA\Property(property="meta", type="object",
     *                    @OA\Property(property="timestamp", type="string"),
     *                    @OA\Property(property="processing_time", type="integer"),
     *                    @OA\Property(property="pagination", type="object",
     *                        @OA\Property(property="current_page", type="integer"),
     *                        @OA\Property(property="last_page", type="integer"),
     *                        @OA\Property(property="per_page", type="integer"),
     *                        @OA\Property(property="total", type="integer")
     *                    ),
     *                ),
     *             ),
     *         ),
     *     ),
     *     @OA\Response(response=500, description="서버 오류")
     * )
     */
    public function index(Request $request): JsonResponse
    {
        $perPage = $request->input('per_page', 10);
        $page = $request->input('page', 1);

        $notifications = $this->notificationService->all($perPage, $page);

        $meta = ApiResponse::getPaginationMeta($notifications);

        return ApiResponse::success(NotificationResource::collection($notifications), $meta);
    }

    /**
     * @OA\Post(
     *     path="/api/admin/notifications",
     *     summary="공지사항 생성",
     *     tags={"Admin Notifications"},
     *     security={{"bearerAuth":{}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\MediaType(
     *             mediaType="multipart/form-data",
     *             @OA\Schema(
     *                 @OA\Property(property="notification_type_id", type="integer"),
     *                 @OA\Property(property="thumbnail", type="file", format="binary"),
     *                 @OA\Property(property="title", type="string"),
     *                 @OA\Property(property="detail_image", type="file", format="binary"),
     *                 @OA\Property(property="content", type="string"),
     *                 @OA\Property(property="start_date", type="string"),
     *                 @OA\Property(property="end_date", type="string")
     *             ),
     *         ),
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="공지사항 생성 성공",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="status", type="string", example="success"),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="result", type="string", example="저장하였습니다."),
     *                 @OA\Property(property="meta", type="object",
     *                     @OA\Property(property="timestamp", type="string"),
     *                     @OA\Property(property="processing_time", type="integer"),
     *                 )
     *             ),
     *         ),
     *     ),
     *     @OA\Response(response=500, description="서버 오류")
     * )
     */
    public function store(StoreNotificationRequest $request): JsonResponse
    {
        $data = $request->validated();

        if ($request->hasFile('thumbnail')) {
            $thumbnail = $request->file('thumbnail')->store('thumbnails', 's3');
            $data['thumbnail'] = Storage::disk('s3')->url($thumbnail);
        }

        if ($request->hasFile('detail_image')) {
            $detailImage = $request->file('detail_image')->store('detail_images', 's3');
            $data['detail_image'] = Storage::disk('s3')->url($detailImage);
        }

        $this->notificationService->createNotification($data);

        return ApiResponse::success( "저장하였습니다.");
    }

    /**
     * @OA\Get(
     *     path="/api/admin/notifications/{id}",
     *     summary="공지사항 상세 조회",
     *     tags={"Admin Notifications"},
     *     security={{"bearerAuth":{}}},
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
     *             type="object",
     *             @OA\Property(property="status", type="string", example="success"),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="result", type="object",
     *                     @OA\Property(property="id", type="integer"),
     *                     @OA\Property(property="notification_type_id", type="integer"),
     *                     @OA\Property(property="notification_type_name", type="string"),
     *                     @OA\Property(property="notification_type_color", type="string"),
     *                     @OA\Property(property="thumbnail", type="string"),
     *                     @OA\Property(property="title", type="string"),
     *                     @OA\Property(property="detail_image", type="string"),
     *                     @OA\Property(property="content", type="string"),
     *                     @OA\Property(property="created_at", type="datetime"),
     *                     @OA\Property(property="updated_at", type="datetime"),
     *                 ),
     *                 @OA\Property(property="meta", type="object",
     *                     @OA\Property(property="timestamp", type="string"),
     *                     @OA\Property(property="processing_time", type="integer"),
     *                 ),
     *             ),
     *         ),
     *     ),
     *     @OA\Response(
     *         response=400,
     *         description="공지사항을 찾을 수 없음",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="status", type="string", example="fail"),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="result", type="string", example="null"),
     *                 @OA\Property(property="error", type="string", example="공지사항을 찾을 수 없습니다."),
     *                 @OA\Property(property="meta", type="object",
     *                     @OA\Property(property="timestamp", type="string"),
     *                     @OA\Property(property="processing_time", type="integer"),
     *                 ),
     *             ),
     *         ),
     *     ),
     *     @OA\Response(response=500, description="서버 오류")
     * )
     */
    public function show(int $id): JsonResponse
    {
        $notification = $this->notificationService->getNotificationById($id);

        if (!$notification) {
            return ApiResponse::fail(null, "공지사항을 찾을 수 없습니다.");
        }

        return ApiResponse::success(new NotificationDetailResource($notification));
    }

    /**
     * @OA\Post(
     *     path="/api/admin/notifications/{id}",
     *     summary="공지사항 수정",
     *     tags={"Admin Notifications"},
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="공지사항 ID",
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\MediaType(
     *             mediaType="multipart/form-data",
     *             @OA\Schema(
     *                 @OA\Property(property="thumbnail", type="file", format="binary"),
     *                 @OA\Property(property="title", type="string"),
     *                 @OA\Property(property="detail_image", type="file", format="binary"),
     *                 @OA\Property(property="content", type="string"),
     *                 @OA\Property(property="_method", type="string", example="PUT")
     *             ),
     *         ),
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="공지사항 수정 성공",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="status", type="string", example="success"),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="result", type="string", example="수정하였습니다."),
     *                 @OA\Property(property="meta", type="object",
     *                     @OA\Property(property="timestamp", type="string"),
     *                     @OA\Property(property="processing_time", type="integer"),
     *                 ),
     *             ),
     *         ),
     *     ),
     *     @OA\Response(
     *         response=400,
     *         description="공지사항을 찾을 수 없음",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="status", type="string", example="fail"),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="result", type="string", example="null"),
     *                 @OA\Property(property="error", type="string", example="공지사항을 찾을 수 없습니다."),
     *                 @OA\Property(property="meta", type="object",
     *                     @OA\Property(property="timestamp", type="string"),
     *                     @OA\Property(property="processing_time", type="integer"),
     *                 ),
     *             ),
     *         ),
     *     ),
     *     @OA\Response(response=500, description="서버 오류")
     * )
     */
    public function update(UpdateNotificationRequest $request, int $id): JsonResponse
    {
        $notification = $this->notificationService->getNotificationById($id);
        if (!$notification) {
            return ApiResponse::fail(null, "공지사항을 찾을 수 없습니다.");
        }

        $data = $request->validated();

        if ($request->hasFile('thumbnail')) {
            $thumbnail = $request->file('thumbnail')->store('thumbnails', 's3');
            $data['thumbnail'] = Storage::disk('s3')->url($thumbnail);
        }

        if ($request->hasFile('detail_image')) {
            $detailImage = $request->file('detail_image')->store('detail_images', 's3');
            $data['detail_image'] = Storage::disk('s3')->url($detailImage);
        }

        $this->notificationService->updateNotification($notification, $data);

        return ApiResponse::success("수정하였습니다.");
    }

    /**
     * @OA\Delete(
     *     path="/api/admin/notifications/{id}",
     *     summary="공지사항 삭제",
     *     tags={"Admin Notifications"},
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="공지사항 ID",
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="공지사항 삭제 성공",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="status", type="string", example="success"),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="result", type="string", example="공지사항이 삭제되었습니다."),
     *                 @OA\Property(property="meta", type="object",
     *                     @OA\Property(property="timestamp", type="string"),
     *                     @OA\Property(property="processing_time", type="integer"),
     *                 ),
     *             ),
     *         ),
     *     ),
     *     @OA\Response(response=400, description="공지사항을 찾을 수 없음"),
     *     @OA\Response(response=500, description="서버 오류")
     * )
     */
    public function destroy(int $id): JsonResponse
    {
        $notification = $this->notificationService->getNotificationById($id);
        if (!$notification) {
            return ApiResponse::fail(null, "공지사항을 찾을 수 없습니다.");
        }

        $this->notificationService->deleteNotification($notification);
        return ApiResponse::success("공지사항이 삭제되었습니다.");
    }
}
