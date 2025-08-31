<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\Fortune\UserFortuneMessagesResource;
use App\Http\Responses\ApiResponse;
use App\Services\Fortune\FortuneMessageService;
use App\Services\Fortune\UserFortuneMessageService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Js;

class FortuneMessageController extends Controller
{
    protected FortuneMessageService $fortuneMessageService;
    protected UserFortuneMessageService $userFortuneMessageService;

    public function __construct(FortuneMessageService $fortuneMessageService, UserFortuneMessageService $userFortuneMessageService)
    {
        $this->fortuneMessageService = $fortuneMessageService;
        $this->userFortuneMessageService = $userFortuneMessageService;
    }

    /**
     * @OA\Get(
     *     path="/api/fortune-messages/generate",
     *     summary="포춘 메시지 생성",
     *     tags={"Fortune Message"},
     *     security={{"bearerAuth":{}}},
     *     @OA\Response(
     *         response=200,
     *         description="포춘 메시지 생성 성공",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="status", type="string", example="success"),
     *             @OA\Property(property="message", type="string"),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="message", type="string"),
     *                 @OA\Property(property="lucky_numbers", type="array", @OA\Items(type="integer"))
     *             ),
     *             @OA\Property(property="meta", type="object",
     *                 @OA\Property(property="timestamp", type="string", example="2025-01-06T12:00:30Z"),
     *                 @OA\Property(property="processing_time", type="integer", example=35)
     *             )
     *         )
     *     )
     * )
     */
    public function generateFortuneMessage(): JsonResponse
    {
        $result = $this->fortuneMessageService->generateFortuneMessage();

        if (!$result) {
            return ApiResponse::fail(null, '더이상 드릴 메세지가 없어요😭');
        }

        return ApiResponse::success( $result);
    }

    /**
     * @OA\Get(
     *     path="/api/fortune-messages",
     *     summary="유저의 행운 메시지 리스트 조회",
     *     tags={"Fortune Message"},
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="page",
     *         in="query",
     *         required=false,
     *         description="페이지 번호",
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Parameter(
     *         name="per_page",
     *         in="query",
     *         required=false,
     *         description="페이지당 상품권 수",
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="행운 메시지 리스트 조회 성공",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="status", type="string", example="success"),
     *             @OA\Property(property="data", type="array",
     *                 @OA\Items(
     *                     @OA\Property(property="id", type="integer"),
     *                     @OA\Property(property="fortune_message", type="string"),
     *                     @OA\Property(property="created_at", type="string", format="date-time")
     *                 )
     *             )
     *         )
     *     )
     * )
     */
    public function index(Request $request): JsonResponse
    {
        $userId = Auth::id();
        $page = $request->input('page', 1);
        $perPage = $request->input('per_page', 10);

        $messages = $this->userFortuneMessageService->getUserFortuneMessages($userId, $perPage, $page);
        $meta = ApiResponse::getPaginationMeta($messages);
        $data = $messages->map(function ($message) {
            return new UserFortuneMessagesResource($message);
        });


        return ApiResponse::success($data, $meta);
    }

    /**
     * @OA\Get(
     *     path="/api/fortune-messages/{id}",
     *     summary="유저의 행운 메시지 상세 조회",
     *     tags={"Fortune Message"},
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="행운 메시지 ID",
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="행운 메시지 상세 조회 성공",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="status", type="string", example="success"),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="fortune_message", type="string"),
     *                 @OA\Property(property="created_at", type="string", format="date-time"),
     *                 @OA\Property(property="lotto", type="array", @OA\Items(type="integer"))
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="행운 메시지를 찾을 수 없음",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="status", type="string", example="fail"),
     *             @OA\Property(property="message", type="string", example="행운 메시지를 찾을 수 없습니다.")
     *         )
     *     )
     * )
     */
    public function show(int $id): JsonResponse
    {
        $message = $this->userFortuneMessageService->getUserFortuneMessageById($id);

        if (!$message) {
            return ApiResponse::fail(null, '행운 메시지를 찾을 수 없습니다.');
        }

        return ApiResponse::success($message);
    }
}
