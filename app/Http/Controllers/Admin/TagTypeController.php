<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Tag\TagTypeRequest;
use App\Http\Responses\ApiResponse;
use App\Services\Tag\TagTypeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * @OA\Tag(
 *     name="Admin Tag",
 *     description="태그 타입 관리 API"
 * )
 */
class TagTypeController extends Controller
{
    /**
     * TagType 서비스 인스턴스
     */
    protected TagTypeService $tagTypeService;

    /**
     * 생성자
     */
    public function __construct(TagTypeService $tagTypeService)
    {
        $this->tagTypeService = $tagTypeService;
    }

    /**
     * 태그 타입 목록을 페이지네이션하여 가져옵니다.
     *
     * @OA\Get(
     *     path="/api/tag-types",
     *     summary="태그 타입 목록 조회",
     *     description="태그 타입 목록을 페이지네이션하여 가져옵니다.",
     *     tags={"Admin Tag Type"},
     *     @OA\Parameter(
     *         name="page",
     *         in="query",
     *         description="페이지 번호",
     *         required=false,
     *         @OA\Schema(type="integer", default=1)
     *     ),
     *     @OA\Parameter(
     *         name="per_page",
     *         in="query",
     *         description="페이지당 항목 수",
     *         required=false,
     *         @OA\Schema(type="integer", default=15)
     *     ),
     *     @OA\Parameter(
     *         name="search",
     *         in="query",
     *         description="검색어 (이름으로 검색)",
     *         required=false,
     *         @OA\Schema(type="string")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="성공",
     *         @OA\JsonContent(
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
     *                         @OA\Property(property="name", type="string", example="중요"),
     *                         @OA\Property(property="color", type="string", example="#FF0000"),
     *                         @OA\Property(property="created_at", type="string", format="date-time"),
     *                         @OA\Property(property="updated_at", type="string", format="date-time")
     *                     )
     *                 ),
     *                 @OA\Property(
     *                     property="meta",
     *                     type="object",
     *                     @OA\Property(property="timestamp", type="string", format="date-time"),
     *                     @OA\Property(property="processing_time", type="number", format="float"),
     *                     @OA\Property(
     *                         property="pagination",
     *                         type="object",
     *                         @OA\Property(property="current_page", type="integer", example=1),
     *                         @OA\Property(property="total_pages", type="integer", example=5),
     *                         @OA\Property(property="total_items", type="integer", example=100),
     *                         @OA\Property(property="per_page", type="integer", example=15)
     *                     )
     *                 )
     *             )
     *         )
     *     )
     * )
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function index(Request $request): JsonResponse
    {
        try {
            // 페이지네이션 파라미터 가져오기
            $perPage = $request->input('per_page', 15);
            $page = $request->input('page', 1);

            // 검색 파라미터 가져오기
            $search = $request->input('search');

            $tagTypes = $this->tagTypeService->getPaginated($perPage, $page, $search);

            return ApiResponse::success($tagTypes);
        } catch (\Exception $e) {
            return ApiResponse::fail(null, '태그 타입 목록을 가져오는 중 오류가 발생했습니다.');
        }
    }

    /**
     * 특정 태그 타입의 상세 정보를 가져옵니다.
     *
     * @OA\Get(
     *     path="/api/tag-types/{id}",
     *     summary="태그 타입 상세 조회",
     *     description="특정 태그 타입의 상세 정보를 가져옵니다.",
     *     tags={"Admin Tag Type"},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         description="태그 타입 ID",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="성공",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="success"),
     *             @OA\Property(
     *                 property="data",
     *                 type="object",
     *                 @OA\Property(
     *                     property="result",
     *                     type="object",
     *                     @OA\Property(property="id", type="integer", example=1),
     *                     @OA\Property(property="name", type="string", example="중요"),
     *                     @OA\Property(property="color", type="string", example="#FF0000"),
     *                     @OA\Property(property="created_at", type="string", format="date-time"),
     *                     @OA\Property(property="updated_at", type="string", format="date-time")
     *                 ),
     *                 @OA\Property(
     *                     property="meta",
     *                     type="object",
     *                     @OA\Property(property="timestamp", type="string", format="date-time"),
     *                     @OA\Property(property="processing_time", type="number", format="float")
     *                 )
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="찾을 수 없음",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="fail"),
     *             @OA\Property(
     *                 property="data",
     *                 type="object",
     *                 @OA\Property(property="result", type="null"),
     *                 @OA\Property(property="error", type="string", example="태그 타입을 찾을 수 없습니다."),
     *                 @OA\Property(
     *                     property="meta",
     *                     type="object",
     *                     @OA\Property(property="timestamp", type="string", format="date-time"),
     *                     @OA\Property(property="processing_time", type="number", format="float")
     *                 )
     *             )
     *         )
     *     )
     * )
     *
     * @param int $id
     * @return JsonResponse
     */
    public function show(int $id): JsonResponse
    {
        try {
            $tagType = $this->tagTypeService->findById($id);

            if (!$tagType) {
                return ApiResponse::fail(null, '태그 타입을 찾을 수 없습니다.');
            }

            return ApiResponse::success($tagType);
        } catch (\Exception $e) {
            return ApiResponse::fail(null, '태그 타입을 조회하는 중 오류가 발생했습니다.');
        }
    }

    /**
     * 새 태그 타입을 생성합니다.
     *
     * @OA\Post(
     *     path="/api/tag-types",
     *     summary="태그 타입 생성",
     *     description="새 태그 타입을 생성합니다.",
     *     tags={"Admin Tag Type"},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"name", "color"},
     *             @OA\Property(property="name", type="string", example="중요"),
     *             @OA\Property(property="color", type="string", example="#FF0000")
     *         )
     *     ),
     *     @OA\Response(
     *         response=201,
     *         description="생성됨",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="success"),
     *             @OA\Property(
     *                 property="data",
     *                 type="object",
     *                 @OA\Property(
     *                     property="result",
     *                     type="object",
     *                     @OA\Property(property="id", type="integer", example=1),
     *                     @OA\Property(property="name", type="string", example="중요"),
     *                     @OA\Property(property="color", type="string", example="#FF0000"),
     *                     @OA\Property(property="created_at", type="string", format="date-time"),
     *                     @OA\Property(property="updated_at", type="string", format="date-time")
     *                 ),
     *                 @OA\Property(
     *                     property="meta",
     *                     type="object",
     *                     @OA\Property(property="timestamp", type="string", format="date-time"),
     *                     @OA\Property(property="processing_time", type="number", format="float")
     *                 )
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=400,
     *         description="유효성 검사 실패",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="fail"),
     *             @OA\Property(
     *                 property="data",
     *                 type="object",
     *                 @OA\Property(
     *                     property="result",
     *                     type="object",
     *                     @OA\Property(property="name", type="array", @OA\Items(type="string", example="태그 타입 이름은 필수입니다.")),
     *                     @OA\Property(property="color", type="array", @OA\Items(type="string", example="색상은 유효한 HEX 색상 코드여야 합니다. (예: #FFFFFF)"))
     *                 ),
     *                 @OA\Property(property="error", type="string", example="유효성 검사 실패"),
     *                 @OA\Property(
     *                     property="meta",
     *                     type="object",
     *                     @OA\Property(property="timestamp", type="string", format="date-time"),
     *                     @OA\Property(property="processing_time", type="number", format="float")
     *                 )
     *             )
     *         )
     *     )
     * )
     *
     * @param TagTypeRequest $request
     * @return JsonResponse
     */
    public function store(TagTypeRequest $request): JsonResponse
    {
        try {
            $tagType = $this->tagTypeService->create($request->validated());

            return ApiResponse::success($tagType);
        } catch (\Exception $e) {
            return ApiResponse::fail(null, '태그 타입을 생성하는 중 오류가 발생했습니다.');
        }
    }

    /**
     * 태그 타입을 업데이트합니다.
     *
     * @OA\Post (
     *     path="/api/tag-types/{id}",
     *     summary="태그 타입 업데이트",
     *     description="특정 태그 타입을 업데이트합니다.",
     *     tags={"Admin Tag Type"},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         description="태그 타입 ID",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"name", "color"},
     *             @OA\Property(property="name", type="string", example="매우 중요"),
     *             @OA\Property(property="color", type="string", example="#FF5500"),
     *             @OA\Property(property="_method", type="string", example="PUT")
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="성공",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="success"),
     *             @OA\Property(
     *                 property="data",
     *                 type="object",
     *                 @OA\Property(
     *                     property="result",
     *                     type="object",
     *                     @OA\Property(property="id", type="integer", example=1),
     *                     @OA\Property(property="name", type="string", example="매우 중요"),
     *                     @OA\Property(property="color", type="string", example="#FF5500"),
     *                     @OA\Property(property="created_at", type="string", format="date-time"),
     *                     @OA\Property(property="updated_at", type="string", format="date-time")
     *                 ),
     *                 @OA\Property(
     *                     property="meta",
     *                     type="object",
     *                     @OA\Property(property="timestamp", type="string", format="date-time"),
     *                     @OA\Property(property="processing_time", type="number", format="float")
     *                 )
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=400,
     *         description="유효성 검사 실패",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="fail"),
     *             @OA\Property(
     *                 property="data",
     *                 type="object",
     *                 @OA\Property(
     *                     property="result",
     *                     type="object",
     *                     @OA\Property(property="name", type="array", @OA\Items(type="string", example="태그 타입 이름은 필수입니다.")),
     *                     @OA\Property(property="color", type="array", @OA\Items(type="string", example="색상은 유효한 HEX 색상 코드여야 합니다. (예: #FFFFFF)"))
     *                 ),
     *                 @OA\Property(property="error", type="string", example="유효성 검사 실패"),
     *                 @OA\Property(
     *                     property="meta",
     *                     type="object",
     *                     @OA\Property(property="timestamp", type="string", format="date-time"),
     *                     @OA\Property(property="processing_time", type="number", format="float")
     *                 )
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="찾을 수 없음",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="fail"),
     *             @OA\Property(
     *                 property="data",
     *                 type="object",
     *                 @OA\Property(property="result", type="null"),
     *                 @OA\Property(property="error", type="string", example="태그 타입을 찾을 수 없습니다."),
     *                 @OA\Property(
     *                     property="meta",
     *                     type="object",
     *                     @OA\Property(property="timestamp", type="string", format="date-time"),
     *                     @OA\Property(property="processing_time", type="number", format="float")
     *                 )
     *             )
     *         )
     *     )
     * )
     *
     * @param TagTypeRequest $request
     * @param int $id
     * @return JsonResponse
     */
    public function update(TagTypeRequest $request, int $id): JsonResponse
    {
        try {
            $tagType = $this->tagTypeService->update($id, $request->validated());

            if (!$tagType) {
                return ApiResponse::fail(null, '태그 타입을 찾을 수 없습니다.');
            }

            return ApiResponse::success($tagType);
        } catch (\Exception $e) {
            return ApiResponse::error(null, $e->getMessage());
        }
    }

    /**
     * 태그 타입을 삭제합니다.
     *
     * @OA\Delete(
     *     path="/api/tag-types/{id}",
     *     summary="태그 타입 삭제",
     *     description="특정 태그 타입을 삭제합니다.",
     *     tags={"Admin Tag Type"},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         description="태그 타입 ID",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="성공",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="success"),
     *             @OA\Property(
     *                 property="data",
     *                 type="object",
     *                 @OA\Property(property="result", type="boolean", example=true),
     *                 @OA\Property(
     *                     property="meta",
     *                     type="object",
     *                     @OA\Property(property="timestamp", type="string", format="date-time"),
     *                     @OA\Property(property="processing_time", type="number", format="float")
     *                 )
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="찾을 수 없음",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="fail"),
     *             @OA\Property(
     *                 property="data",
     *                 type="object",
     *                 @OA\Property(property="result", type="null"),
     *                 @OA\Property(property="error", type="string", example="태그 타입을 찾을 수 없습니다."),
     *                 @OA\Property(
     *                     property="meta",
     *                     type="object",
     *                     @OA\Property(property="timestamp", type="string", format="date-time"),
     *                     @OA\Property(property="processing_time", type="number", format="float")
     *                 )
     *             )
     *         )
     *     )
     * )
     *
     * @param int $id
     * @return JsonResponse
     */
    public function destroy(int $id): JsonResponse
    {
        $result = $this->tagTypeService->delete($id);

        if (!$result) {
            return ApiResponse::fail(null, '태그 타입을 찾을 수 없습니다.');
        }

        return ApiResponse::success(true);
    }
}
