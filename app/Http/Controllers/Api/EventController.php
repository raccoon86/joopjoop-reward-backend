<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\Event\EventDetailResource;
use App\Http\Resources\Api\Event\EventListResource;
use App\Http\Responses\ApiResponse;
use App\Services\Event\EventService;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * @OA\Tag(
 *     name="Events",
 *     description="이벤트 API"
 * )
 */
class EventController extends Controller
{
    public function __construct(
        private readonly EventService $eventService
    ) {
    }

    /**
     * @OA\Get(
     *     path="/api/events",
     *     summary="이벤트 목록 조회",
     *     description="이벤트 목록을 조회합니다.",
     *     tags={"Events"},
     *     @OA\Parameter(
     *         name="per_page",
     *         in="query",
     *         description="페이지당 아이템 수",
     *         required=false,
     *         @OA\Schema(type="integer", default=10)
     *     ),
     *     @OA\Parameter(
     *         name="page",
     *         in="query",
     *         description="페이지 번호",
     *         required=false,
     *         @OA\Schema(type="integer", default=1)
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="이벤트 목록 조회 성공",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="status", type="string", example="success"),
     *             @OA\Property(
     *                 property="data",
     *                 type="object",
     *                 @OA\Property(
     *                     property="result",
     *                     type="array",
     *                     @OA\Items(
     *                         type="object",
     *                         @OA\Property(property="id", type="integer", example=1),
     *                         @OA\Property(property="notification_type", type="string", example="이벤트"),
     *                         @OA\Property(property="notification_type_color", type="string", example="#FF0000"),
     *                         @OA\Property(property="thumbnail", type="string", example="https://example.com/thumbnail.jpg"),
     *                         @OA\Property(property="title", type="string", example="이벤트 제목"),
     *                         @OA\Property(property="date", type="string", format="date-time", example="2024-01-01 00:00:00"),
     *                         @OA\Property(property="start_date", type="string", format="date", example="2024-01-01"),
     *                         @OA\Property(property="end_date", type="string", format="date", example="2024-01-01")
     *                     )
     *                 ),
     *                 @OA\Property(property="meta", type="object",
     *                     @OA\Property(property="pagination", type="object",
     *                         @OA\Property(property="current_page", type="integer", example=1),
     *                         @OA\Property(property="total_pages", type="integer", example=10),
     *                         @OA\Property(property="total_items", type="integer", example=100),
     *                         @OA\Property(property="per_page", type="integer", example=10),
     *                     ),
     *                     @OA\Property(property="timestamp", type="string", example="2025-01-06T12:00:30Z"),
     *                     @OA\Property(property="processing_time", type="integer", example=35),
     *                 )
     *             )
     *         )
     *     )
     * )
     */
    public function index(Request $request): JsonResponse
    {
        $perPage = (int) $request->input('per_page', 10);
        $page = (int) $request->input('page', 1);

        $events = $this->eventService->getEventList($perPage, $page);

        return ApiResponse::success(
            EventListResource::collection($events),
            [
                'pagination' => [
                    'current_page' => $events->currentPage(),
                    'total_pages' => $events->lastPage(),
                    'total_items' => $events->total(),
                    'per_page' => $events->perPage(),
                ]
            ]
        );
    }

    /**
     * @OA\Get(
     *     path="/api/events/{id}",
     *     summary="이벤트 상세 조회",
     *     description="특정 이벤트의 상세 정보를 조회합니다.",
     *     tags={"Events"},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         description="이벤트 ID",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="이벤트 상세 조회 성공",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="status", type="string", example="success"),
     *             @OA\Property(
     *                 property="data",
     *                 type="object",
     *                 @OA\Property(property="id", type="integer", example=1),
     *                 @OA\Property(property="notification_type", type="string", example="이벤트"),
     *                 @OA\Property(property="notification_type_color", type="string", example="#FF0000"),
     *                 @OA\Property(property="thumbnail", type="string", example="https://example.com/thumbnail.jpg"),
     *                 @OA\Property(property="title", type="string", example="이벤트 제목"),
     *                 @OA\Property(property="detail_image", type="string", example="https://example.com/detail.jpg"),
     *                 @OA\Property(property="content", type="string", example="이벤트 내용"),
     *                 @OA\Property(property="date", type="string", format="date-time", example="2024-01-01 00:00:00"),
     *                 @OA\Property(property="updated_at", type="string", format="date-time", example="2024-01-01 00:00:00"),
     *                 @OA\Property(property="start_date", type="string", format="date", example="2024-01-01"),
     *                 @OA\Property(property="end_date", type="string", format="date", example="2024-01-01")
     *             ),
     *             @OA\Property(property="meta", type="object",
     *                 @OA\Property(property="timestamp", type="string", example="2025-01-06T12:00:30Z"),
     *                 @OA\Property(property="processing_time", type="integer", example=35),
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="이벤트를 찾을 수 없음",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="status", type="string", example="fail"),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="error", type="string", example="이벤트를 찾을 수 없습니다.")
     *             )
     *         )
     *     )
     * )
     */
    public function show(int $id): JsonResponse
    {
        try {
            $event = $this->eventService->getEventDetail($id);
            return ApiResponse::success(new EventDetailResource($event));
        } catch (ModelNotFoundException $e) {
            return ApiResponse::fail(null, $e->getMessage());
        }
    }
}
