<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Voucher\VoucherValueRequest;
use App\Http\Resources\Admin\Voucher\VoucherValueResource;
use App\Http\Responses\ApiResponse;
use App\Services\Voucher\VoucherValueService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/**
 * @OA\Tag(
 *     name="Admin Voucher Values",
 *     description="바우처 값 관리 API"
 * )
 */
class VoucherValueController extends Controller
{
    public function __construct(
        private readonly VoucherValueService $voucherValueService
    ) {}

    /**
     * @OA\Get(
     *     path="/api/admin/voucher-values",
     *     summary="바우처 값 목록 조회",
     *     description="바우처 값 목록을 조회합니다.",
     *     tags={"Admin Voucher Values"},
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="value",
     *         in="query",
     *         description="바우처 값",
     *         required=false,
     *         @OA\Schema(type="string")
     *     ),
     *     @OA\Parameter(
     *         name="sort_field",
     *         in="query",
     *         description="정렬 필드",
     *         required=false,
     *         @OA\Schema(type="string", enum={"id", "value", "created_at"})
     *     ),
     *     @OA\Parameter(
     *         name="sort_direction",
     *         in="query",
     *         description="정렬 방향",
     *         required=false,
     *         @OA\Schema(type="string", enum={"asc", "desc"})
     *     ),
     *     @OA\Parameter(
     *         name="per_page",
     *         in="query",
     *         description="페이지당 항목 수",
     *         required=false,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Parameter(
     *         name="page",
     *         in="query",
     *         description="페이지 번호",
     *         required=false,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="바우처 값 목록 조회 성공",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="status", type="string", example="success"),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="result", type="array",
     *                     @OA\Items(
     *                         @OA\Property(property="id", type="integer", example=1),
     *                         @OA\Property(property="voucher_id", type="integer", example=1),
     *                         @OA\Property(property="voucher_code", type="string", example="10000"),
     *                         @OA\Property(property="value", type="string", example="10000"),
     *                         @OA\Property(property="limit_day", type="integer", example=30),
     *                         @OA\Property(property="created_at", type="string", format="date-time", example="2023-01-01 00:00:00"),
     *                         @OA\Property(property="updated_at", type="string", format="date-time", example="2023-01-01 00:00:00")
     *                     )
     *                 ),
     *                 @OA\Property(property="meta", type="object",
     *                     @OA\Property(property="pagination", type="object",
     *                         @OA\Property(property="current_page", type="integer", example=1),
     *                         @OA\Property(property="total_pages", type="integer", example=5),
     *                         @OA\Property(property="total_items", type="integer", example=50),
     *                         @OA\Property(property="per_page", type="integer", example=10)
     *                     )
     *                 )
     *             )
     *         )
     *     )
     * )
     */
    public function index(Request $request): JsonResponse
    {
        $filters = $request->all();
        $voucherValues = $this->voucherValueService->getVoucherValueList($filters);

        return ApiResponse::success(VoucherValueResource::collection($voucherValues));
    }

    /**
     * @OA\Post(
     *     path="/api/admin/voucher-values",
     *     summary="바우처 값 생성",
     *     description="새로운 바우처 값을 생성합니다.",
     *     tags={"Admin Voucher Values"},
     *     security={{"bearerAuth":{}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="voucher_id", type="integer", example=1),
     *             @OA\Property(property="voucher_code", type="string", example="10000"),
     *             @OA\Property(property="value", type="string", example="10000"),
     *             @OA\Property(property="limit_day", type="integer", example=30),
     *         )
     *     ),
     *     @OA\Response(
     *         response=201,
     *         description="바우처 값 생성 성공",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="status", type="string", example="success"),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="result", type="object",
     *                     @OA\Property(property="id", type="integer", example=1),
     *                     @OA\Property(property="voucher_id", type="integer", example=1),
     *                     @OA\Property(property="voucher_code", type="string", example="10000"),
     *                     @OA\Property(property="value", type="string", example="10000"),
     *                     @OA\Property(property="limit_day", type="integer", example=30),
     *                     @OA\Property(property="created_at", type="string", format="date-time", example="2023-01-01 00:00:00"),
     *                     @OA\Property(property="updated_at", type="string", format="date-time", example="2023-01-01 00:00:00")
     *                 )
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=422,
     *         description="유효성 검사 실패"
     *     )
     * )
     */
    public function store(VoucherValueRequest $request): JsonResponse
    {
        try {
            $voucherValue = $this->voucherValueService->createVoucherValue($request->validated());

            return ApiResponse::success(new VoucherValueResource($voucherValue));
        } catch (ValidationException $e) {
            return ApiResponse::fail($e->errors(), '유효성 검사 실패');
        } catch (\Exception $e) {
            return ApiResponse::error(null, $e->getMessage());
        }
    }

    /**
     * @OA\Get(
     *     path="/api/admin/voucher-values/{id}",
     *     summary="바우처 값 상세 조회",
     *     description="특정 바우처 값의 상세 정보를 조회합니다.",
     *     tags={"Admin Voucher Values"},
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         description="바우처 값 ID",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="바우처 값 상세 조회 성공",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="status", type="string", example="success"),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="result", type="object",
     *                     @OA\Property(property="id", type="integer", example=1),
     *                     @OA\Property(property="voucher_name", type="string", example="바우처 이름"),
     *                     @OA\Property(property="voucher_code", type="string", example="10000"),
     *                     @OA\Property(property="value", type="string", example="10000"),
     *                     @OA\Property(property="limit_day", type="integer", example=30),
     *                     @OA\Property(property="created_at", type="string", format="date-time", example="2023-01-01 00:00:00"),
     *                     @OA\Property(property="updated_at", type="string", format="date-time", example="2023-01-01 00:00:00")
     *                 )
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="바우처 값을 찾을 수 없음"
     *     )
     * )
     */
    public function show(int $id): JsonResponse
    {
        try {
            $voucherValue = $this->voucherValueService->getVoucherValueDetail($id);

            return ApiResponse::success(new VoucherValueResource($voucherValue));
        } catch (\Exception $e) {
            return ApiResponse::error(null, $e->getMessage());
        }
    }

    /**
     * @OA\Post(
     *     path="/api/admin/voucher-values/{id}",
     *     summary="바우처 값 수정",
     *     description="특정 바우처 값 정보를 수정합니다.",
     *     tags={"Admin Voucher Values"},
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         description="바우처 값 ID",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             type="object",
     *             required={"value"},
     *             @OA\Property(property="voucher_id", type="integer", example=1),
     *             @OA\Property(property="voucher_code", type="string", example="10000"),
     *             @OA\Property(property="limit_day", type="integer", example=30),
     *             @OA\Property(property="value", type="string", example="20000"),
     *             @OA\Property(property="_method", type="string", example="PUT"),
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="바우처 값 수정 성공",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="status", type="string", example="success"),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="result", type="object",
     *                     @OA\Property(property="id", type="integer", example=1),
     *                     @OA\Property(property="value", type="string", example="20000"),
     *                     @OA\Property(property="created_at", type="string", format="date-time", example="2023-01-01 00:00:00"),
     *                     @OA\Property(property="updated_at", type="string", format="date-time", example="2023-01-01 00:00:00")
     *                 )
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="바우처 값을 찾을 수 없음"
     *     ),
     *     @OA\Response(
     *         response=422,
     *         description="유효성 검사 실패"
     *     )
     * )
     */
    public function update(VoucherValueRequest $request, int $id): JsonResponse
    {
        try {
            $voucherValue = $this->voucherValueService->updateVoucherValue($id, $request->validated());

            return ApiResponse::success(new VoucherValueResource($voucherValue));
        } catch (ValidationException $e) {
            return ApiResponse::fail($e->errors(), '유효성 검사 실패');
        } catch (\Exception $e) {
            return ApiResponse::error(null, $e->getMessage());
        }
    }

    /**
     * @OA\Delete(
     *     path="/api/admin/voucher-values/{id}",
     *     summary="바우처 값 삭제",
     *     description="특정 바우처 값을 삭제합니다.",
     *     tags={"Admin Voucher Values"},
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         description="바우처 값 ID",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="바우처 값 삭제 성공",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="status", type="string", example="success"),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="result", type="object",
     *                     @OA\Property(property="id", type="integer", example=1),
     *                     @OA\Property(property="value", type="string", example="10000"),
     *                     @OA\Property(property="created_at", type="string", format="date-time", example="2023-01-01 00:00:00"),
     *                     @OA\Property(property="updated_at", type="string", format="date-time", example="2023-01-01 00:00:00")
     *                 )
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="바우처 값을 찾을 수 없음"
     *     )
     * )
     */
    public function destroy(int $id): JsonResponse
    {
        try {
            $voucherValue = $this->voucherValueService->deleteVoucherValue($id);

            return ApiResponse::success(new VoucherValueResource($voucherValue));
        } catch (\Exception $e) {
            return ApiResponse::error(null, $e->getMessage());
        }
    }

    /**
     * @OA\Get(
     *     path="/api/admin/voucher-values/all",
     *     summary="모든 바우처 값 조회",
     *     description="페이지네이션 없이 모든 바우처 값을 조회합니다.",
     *     tags={"Admin Voucher Values"},
     *     security={{"bearerAuth":{}}},
     *     @OA\Response(
     *         response=200,
     *         description="모든 바우처 값 조회 성공",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="status", type="string", example="success"),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="result", type="array",
     *                     @OA\Items(
     *                         @OA\Property(property="id", type="integer", example=1),
     *                         @OA\Property(property="value", type="string", example="10000"),
     *                         @OA\Property(property="created_at", type="string", format="date-time", example="2023-01-01 00:00:00"),
     *                         @OA\Property(property="updated_at", type="string", format="date-time", example="2023-01-01 00:00:00")
     *                     )
     *                 )
     *             )
     *         )
     *     )
     * )
     */
    public function all(): JsonResponse
    {
        try {
            $voucherValues = $this->voucherValueService->getAllVoucherValues();

            return ApiResponse::success(VoucherValueResource::collection($voucherValues));
        } catch (\Exception $e) {
            return ApiResponse::error(null, $e->getMessage());
        }
    }
}
