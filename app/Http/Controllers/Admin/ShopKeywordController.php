<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Shop\ChangeActiveShopKeywordRequest;
use App\Http\Resources\Admin\Shop\ShopKeywordResource;
use App\Http\Responses\ApiResponse;
use App\Services\Shop\ShopKeywordService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ShopKeywordController extends Controller
{
    /**
     * @var ShopKeywordService
     */
    private ShopKeywordService $keywordService;

    /**
     * 생성자
     */
    public function __construct(ShopKeywordService $keywordService)
    {
        $this->keywordService = $keywordService;
    }

    /**
     * @OA\Post(
     *     path="/api/admin/shop-keywords",
     *     summary="가맹점 키워드 생성",
     *     description="가맹점 키워드를 생성합니다.",
     *     tags={"Admin Shop Keywords"},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="shop_id", type="integer", example=1),
     *             @OA\Property(property="keywords", type="string", example="키워드1,키워드2,키워드3"),
     *             @OA\Property(property="is_visit_mission", type="boolean", example=true),
     *             @OA\Property(property="is_active", type="boolean", example=true)
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="가맹점 키워드 생성 성공",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="status", type="string", example="success"),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="id", type="integer", example=1),
     *                 @OA\Property(property="shop_id", type="integer", example=1),
     *                 @OA\Property(property="keyword", type="string", example="키워드")
     *             )
     *         )
     *     )
     * )
     */
    public function store(Request $request): JsonResponse
    {
        $this->keywordService->createKeyword($request->all());
        return ApiResponse::success('키워드 생성 되었습니다.');
    }

    /**
     * @OA\Post(
     *     path="/api/admin/shop-keywords/{id}",
     *     summary="가맹점 키워드 수정",
     *     description="가맹점 키워드를 수정합니다.",
     *     tags={"Admin Shop Keywords"},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="수정할 가맹점 키워드의 ID",
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="name", type="string", example="키워드"),
     *             @OA\Property(property="is_active", type="boolean", example=true),
     *             @OA\Property(property="is_visit_mission", type="boolean", example=true),
     *             @OA\Property(property="is_phone", type="boolean", example=true),
     *             @OA\Property(property="is_address", type="boolean", example=true),
     *             @OA\Property(property="is_attraction", type="boolean", example=true),
     *             @OA\Property(property="is_report", type="boolean", example=true),
     *             @OA\Property(property="report_count", type="integer", example=0),
     *             @OA\Property(property="_method", type="string", example="PUT")
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="가맹점 키워드 수정 성공",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="status", type="string", example="success"),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="id", type="integer", example=1),
     *                 @OA\Property(property="keyword", type="string", example="키워드")
     *             )
     *         )
     *     )
     * )
     */
    public function update(Request $request, int $id): JsonResponse
    {
        $shopKeyword = $this->keywordService->updateKeyword($id, $request->all());
        return ApiResponse::success($shopKeyword);
    }

    /**
     * @OA\Delete(
     *     path="/api/admin/shop-keywords/{id}",
     *     summary="가맹점 키워드 삭제",
     *     description="가맹점 키워드를 삭제합니다.",
     *     tags={"Admin Shop Keywords"},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="삭제할 가맹점 키워드의 ID",
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="가맹점 키워드 삭제 성공",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="status", type="string", example="success"),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="id", type="integer", example=1)
     *             )
     *         )
     *     )
     * )
     */
    public function destroy(int $id): JsonResponse
    {
        $shopKeyword = $this->keywordService->deleteKeyword($id);
        return ApiResponse::success($shopKeyword);
    }

    /**
     * @OA\Post(
     *     path="/api/admin/shop-keywords/{id}/change-keyword",
     *     summary="가맹점 키워드 상태 변경",
     *     description="가맹점 키워드 상태를 변경합니다.",
     *     tags={"Admin Shop Keywords"},
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="변경할 가맹점 키워드의 ID",
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="is_active", type="boolean", example=true),
     *             @OA\Property(property="is_phone", type="boolean", example=true),
     *             @OA\Property(property="is_address", type="boolean", example=true),
     *             @OA\Property(property="is_attraction", type="boolean", example=true),
     *             @OA\Property(property="is_visit_mission", type="boolean", example=true),
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="가맹점 키워드 상태 변경 성공",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="status", type="string", example="success"),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="result", type="object",
     *                     @OA\Property(property="keywords", type="array",
     *                         @OA\Items(
     *                             @OA\Property(property="id", type="integer", example=1),
     *                             @OA\Property(property="shop_id", type="integer", example=1),
     *                             @OA\Property(property="keyword", type="string", example="맛집"),
     *                             @OA\Property(property="status", type="boolean", example=true),
     *                             @OA\Property(property="is_visit_mission", type="boolean", example=true),
     *                             @OA\Property(property="is_phone", type="boolean", example=true),
     *                             @OA\Property(property="is_address", type="boolean", example=true),
     *                             @OA\Property(property="is_attraction", type="boolean", example=true),
     *                             @OA\Property(property="created_at", type="string", example="2025-01-01 12:00:00"),
     *                             @OA\Property(property="updated_at", type="string", example="2025-01-01 12:00:00")
     *                         )
     *                     ),
     *                 )
     *             )
     *         )
     *     )
     * )
     */
    public function changeKeyword(ChangeActiveShopKeywordRequest $request, int $id): JsonResponse
    {
        $shopKeyword = $this->keywordService->changeKeywordStatus($id, $request->all());
        return ApiResponse::success(ShopKeywordResource::make($shopKeyword));
    }
}
