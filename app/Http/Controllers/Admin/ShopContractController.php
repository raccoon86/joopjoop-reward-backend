<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Shop\ShopContractRequest;
use App\Http\Requests\Admin\Shop\UpdateShopContractRequest;
use App\Http\Resources\Admin\Shop\ShopContractResource;
use App\Http\Responses\ApiResponse;
use App\Services\Shop\ShopContractService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/**
 * @OA\Tag(
 *     name="Admin Shop Contracts",
 *     description="가맹점 계약 관리 API"
 * )
 */
class ShopContractController extends Controller
{
    public function __construct(
        private readonly ShopContractService $shopContractService
    ) {}

    /**
     * @OA\Get(
     *     path="/api/admin/shop-contracts",
     *     summary="가맹점 계약 목록 조회",
     *     description="가맹점 계약 목록을 조회합니다.",
     *     tags={"Admin Shop Contracts"},
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="shop_name",
     *         in="query",
     *         description="가맹점 이름",
     *         required=false,
     *         @OA\Schema(type="string")
     *     ),
     *     @OA\Parameter(
     *         name="status",
     *         in="query",
     *         description="계약 상태 (start, end, stop)",
     *         required=false,
     *         @OA\Schema(type="string", enum={"start", "end", "stop"})
     *     ),
     *     @OA\Parameter(
     *         name="start_date",
     *         in="query",
     *         description="계약 시작일 (YYYY-MM-DD)",
     *         required=false,
     *         @OA\Schema(type="string", format="date")
     *     ),
     *     @OA\Parameter(
     *         name="end_date",
     *         in="query",
     *         description="계약 종료일 (YYYY-MM-DD)",
     *         required=false,
     *         @OA\Schema(type="string", format="date")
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
     *         description="가맹점 계약 목록 조회 성공",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="status", type="string", example="success"),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="result", type="array",
     *                     @OA\Items(ref="#/components/schemas/ShopContract")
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
        $contracts = $this->shopContractService->getContractList($filters);

        return ApiResponse::success(ShopContractResource::collection($contracts));
    }

    /**
     * @OA\Post(
     *     path="/api/admin/shop-contracts",
     *     summary="가맹점 계약 생성",
     *     description="새로운 가맹점 계약을 생성합니다.",
     *     tags={"Admin Shop Contracts"},
     *     security={{"bearerAuth":{}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="shop_id", type="integer", example=1),
     *             @OA\Property(property="visit_mission", type="integer", example=1000),
     *             @OA\Property(property="place_mission", type="integer", example=1000),
     *             @OA\Property(property="visit_mission_reward", type="integer", example=5),
     *             @OA\Property(property="place_mission_reward", type="integer", example=10),
     *             @OA\Property(property="contract_start_date", type="string", format="date", example="2023-01-01"),
     *             @OA\Property(property="contract_end_date", type="string", format="date", example="2023-12-31"),
     *             @OA\Property(property="status", type="string", enum={"ready", "start", "end", "stop"}, example="start"),
     *             @OA\Property(property="content", type="string", example="계약 내용")
     *         )
     *     ),
     *     @OA\Response(
     *         response=201,
     *         description="가맹점 계약 생성 성공",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="status", type="string", example="success"),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="result", ref="#/components/schemas/ShopContract")
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=422,
     *         description="유효성 검사 실패"
     *     )
     * )
     */
    public function store(ShopContractRequest $request): JsonResponse
    {
        try {
            $contract = $this->shopContractService->createContract($request->validated());

            return ApiResponse::success(new ShopContractResource($contract));
        } catch (ValidationException $e) {
            return ApiResponse::fail($e->errors(), '유효성 검사 실패');
        } catch (\Exception $e) {
            return ApiResponse::error(null, $e->getMessage());
        }
    }

    /**
     * @OA\Get(
     *     path="/api/admin/shop-contracts/{id}",
     *     summary="가맹점 계약 상세 조회",
     *     description="특정 가맹점 계약의 상세 정보를 조회합니다.",
     *     tags={"Admin Shop Contracts"},
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         description="계약 ID",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="가맹점 계약 상세 조회 성공",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="status", type="string", example="success"),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="result", ref="#/components/schemas/ShopContract")
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="계약을 찾을 수 없음"
     *     )
     * )
     */
    public function show(int $id): JsonResponse
    {
        try {
            $contract = $this->shopContractService->getContractDetail($id);

            return ApiResponse::success(new ShopContractResource($contract));
        } catch (\Exception $e) {
            return ApiResponse::error(null, $e->getMessage());
        }
    }

    /**
     * @OA\Post(
     *     path="/api/admin/shop-contracts/{id}",
     *     summary="가맹점 계약 수정",
     *     description="특정 가맹점 계약 정보를 수정합니다.",
     *     tags={"Admin Shop Contracts"},
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         description="계약 ID",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="visit_mission", type="integer", example=100),
     *             @OA\Property(property="place_mission", type="integer", example=50),
     *             @OA\Property(property="visit_mission_reward", type="integer", example=1000),
     *             @OA\Property(property="place_mission_reward", type="integer", example=2000),
     *             @OA\Property(property="contract_start_date", type="string", format="date", example="2023-01-01"),
     *             @OA\Property(property="contract_end_date", type="string", format="date", example="2023-12-31"),
     *             @OA\Property(property="status", type="string", enum={"start", "end", "stop"}, example="start"),
     *             @OA\Property(property="content", type="string", example="계약 내용"),
     *             @OA\Property(property="_method", type="string", example="PUT")
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="가맹점 계약 수정 성공",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="status", type="string", example="success"),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="result", ref="#/components/schemas/ShopContract")
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="계약을 찾을 수 없음"
     *     ),
     *     @OA\Response(
     *         response=422,
     *         description="유효성 검사 실패"
     *     )
     * )
     */
    public function update(UpdateShopContractRequest $request, int $id): JsonResponse
    {
        try {
            $contract = $this->shopContractService->updateContract($id, $request->validated());

            return ApiResponse::success(new ShopContractResource($contract));
        } catch (ValidationException $e) {
            return ApiResponse::fail($e->errors(), '유효성 검사 실패');
        } catch (\Exception $e) {
            return ApiResponse::error(null, $e->getMessage());
        }
    }

    /**
     * @OA\Delete(
     *     path="/api/admin/shop-contracts/{id}",
     *     summary="가맹점 계약 삭제",
     *     description="특정 가맹점 계약을 삭제합니다.",
     *     tags={"Admin Shop Contracts"},
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         description="계약 ID",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="가맹점 계약 삭제 성공",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="status", type="string", example="success"),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="result", ref="#/components/schemas/ShopContract")
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="계약을 찾을 수 없음"
     *     )
     * )
     */
    public function destroy(int $id): JsonResponse
    {
        try {
            $contract = $this->shopContractService->deleteContract($id);

            return ApiResponse::success(new ShopContractResource($contract));
        } catch (\Exception $e) {
            return ApiResponse::error(null, $e->getMessage());
        }
    }

    /**
     * @OA\Get(
     *     path="/api/admin/shops/{shopId}/contracts",
     *     summary="가맹점별 계약 목록 조회",
     *     description="특정 가맹점의 모든 계약 목록을 조회합니다.",
     *     tags={"Admin Shop Contracts"},
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="shopId",
     *         in="path",
     *         description="가맹점 ID",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="가맹점별 계약 목록 조회 성공",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="status", type="string", example="success"),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="result", type="array",
     *                     @OA\Items(ref="#/components/schemas/ShopContract")
     *                 )
     *             )
     *         )
     *     )
     * )
     */
    public function getShopContracts(int $shopId): JsonResponse
    {
        try {
            $contracts = $this->shopContractService->getShopContracts($shopId);

            return ApiResponse::success(ShopContractResource::collection($contracts));
        } catch (\Exception $e) {
            return ApiResponse::error(null, $e->getMessage());
        }
    }
}
