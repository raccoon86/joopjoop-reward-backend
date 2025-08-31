<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use App\Services\Voucher\VoucherService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * @OA\Tag(
 *     name="Vouchers",
 *     description="상품권 관련 API"
 * )
 */

class VoucherController extends Controller
{
    protected VoucherService $voucherService;

    public function __construct(VoucherService $voucherService)
    {
        $this->voucherService = $voucherService;
    }

    /**
     * @OA\Get(
     *     path="/api/vouchers/list",
     *     summary="상품권 리스트 조회",
     *     tags={"Vouchers"},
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
     *         description="상품권 리스트 조회 성공",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="success"),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="result", type="o",
     *                     @OA\Property(property="user_points", type="integer", example=1000),
     *                     @OA\Property(property="total_items", type="integer", example=10),
     *                     @OA\Property(property="vouchers", type="array",
     *                         @OA\Items(
     *                             @OA\Property(property="voucher_type_id", type="integer", example=1),
     *                             @OA\Property(property="id", type="integer", example=1),
     *                             @OA\Property(property="name", type="string", example="이마트 모바일 상품권 5000원"),
     *                             @OA\Property(property="image_url", type="string", example="https://example.com/image.jpg"),
     *                         ),
     *                     ),
     *                 ),
     *             ),
     *             @OA\Property(property="meta", type="object",
     *                 @OA\Property(property="timestamp", type="string", example="2025-01-06T12:00:30Z"),
     *                 @OA\Property(property="processing_time", type="integer", example=35),
     *                 @OA\Property(property="pagination", type="object",
     *                     @OA\Property(property="current_page", type="integer", example=1),
     *                     @OA\Property(property="total_pages", type="integer", example=10),
     *                     @OA\Property(property="total_items", type="integer", example=10),
     *                     @OA\Property(property="per_page", type="integer", example=1),
     *                 )
     *             )
     *         )
     *     ),
     *     @OA\Response(response=500, description="서버 오류")
     * )
     */
    public function list(Request $request): JsonResponse
    {
        $userPoints = auth()->user()->currency->points ?? 0;
        $totalItems = $this->voucherService->findAllActive()->total();
        $vouchers = $this->voucherService->findAllActive($request->input('per_page', 10), $request->input('page', 1));

        $meta = ApiResponse::getPaginationMeta($vouchers);

        $data = $vouchers->map(function ($voucher) {
            return [
                'id' => $voucher->id,
                'name' => $voucher->name,
                'image_url' => $voucher->image_url,
            ];
        });

        $result = [
            'user_points' => $userPoints,
            'total_items' => $totalItems,
            'vouchers' => $data,
        ];

        return ApiResponse::success($result, $meta);
    }

    /**
     * @OA\Get(
     *     path="/api/vouchers/values/{voucherId}",
     *     summary="상품권 가치 리스트 조회",
     *     tags={"Vouchers"},
     *     @OA\Parameter(
     *         name="voucherId",
     *         in="path",
     *         required=true,
     *         description="상품권 ID",
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="상품권 가치 리스트 조회 성공",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="success"),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="result", type="object",
     *                     @OA\Property(property="voucher_values", type="array",
     *                         @OA\Items(
     *                             @OA\Property(property="id", type="integer", example=1),
     *                             @OA\Property(property="voucher_id", type="integer", example=1),
     *                             @OA\Property(property="voucher_code", type="string", example="10000"),
     *                             @OA\Property(property="limit_day", type="integer", example=30),
     *                             @OA\Property(property="value", type="integer", example=1000),
     *                         )
     *                     )
     *                 )
     *             )
     *         )
     *     )
     * )
     */
    public function listVoucherValues(Request $request): JsonResponse
    {
        return $this->voucherService->listVoucherValues($request->voucherId);
    }

    /**
     * @OA\Post(
     *     path="/api/vouchers/purchase",
     *     summary="상품권 구매",
     *     tags={"Vouchers"},
     *     security={{"bearerAuth":{}}},
     *     @OA\RequestBody(
     *         @OA\JsonContent(
     *             @OA\Property(property="voucher_id", type="integer", example=1),
     *             @OA\Property(property="voucher_code", type="string", example="10000"),
     *             @OA\Property(property="value", type="integer", example=1000),
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="상품권 구매 성공",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="success"),
     *             @OA\Property(property="data", type="null"),
     *             @OA\Property(property="meta", type="object",
     *                 @OA\Property(property="timestamp", type="string", example="2025-01-06T12:00:30Z"),
     *                 @OA\Property(property="processing_time", type="integer", example=35)
     *             )
     *         )
     *     ),
     *     @OA\Response(response=400, description="유효성 검사 실패"),
     *     @OA\Response(response=401, description="인증 실패"),
     *     @OA\Response(response=404, description="상품권을 찾을 수 없습니다."),
     *     @OA\Response(response=500, description="서버 오류")
     * )
     */
    public function purchase(Request $request): JsonResponse
    {
        $isSuccess = $this->voucherService->purchaseVoucher(auth()->user(), $request->voucher_id, $request->value, $request->voucher_code);
        if(!$isSuccess)
            return ApiResponse::fail(null, "상품권 구매가 실패했습니다.\n계속 문제가 발생 시 고객센터로 문의 바랍니다.\n 이메일 문의 : team.joopjoop@gmail.com");
        return ApiResponse::success("상품권 구매가 성공적으로 완료되었습니다.");
    }

    /**
     * @OA\Get(
     *     path="/api/vouchers/{voucherId}",
     *     summary="상품권 상세 정보 조회",
     *     tags={"Vouchers"},
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="voucherId",
     *         in="path",
     *         required=true,
     *         description="상품권 ID",
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="상품권 상세 정보 조회 성공",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="success"),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="result", type="object",
     *                     @OA\Property(property="user_points", type="integer", example=1000),
     *                     @OA\Property(property="voucher", type="object",
     *                         @OA\Property(property="id", type="integer", example=1),
     *                         @OA\Property(property="voucher_type_id", type="integer", example=1),
     *                         @OA\Property(property="name", type="string", example="이마트 모바일 상품권 5000원"),
     *                         @OA\Property(property="description", type="string", example="이마트 모바일 상품권 5000원"),
     *                         @OA\Property(property="exchange_description", type="string", example="교환처 정보"),
     *                         @OA\Property(property="warning_description", type="string", example="주의사항"),
     *                         @OA\Property(property="guide_description", type="string", example="이용 방법"),
     *                         @OA\Property(property="image_url", type="string", example="https://example.com/image.jpg"),
     *                         @OA\Property(property="barcode", type="integer", example=123412),
     *                         @OA\Property(property="amount", type="integer", example=10),
     *                         @OA\Property(property="is_active", type="boolean", example=true),
     *                         @OA\Property(property="is_goal", type="boolean", example=1),
     *                         @OA\Property(property="created_at", type="string", example="2025-01-06T12:00:30Z"),
     *                         @OA\Property(property="updated_at", type="string", example="2025-01-06T12:00:30Z"),
     *                     )
     *                 )
     *             )
     *         )
     *     ),
     *     @OA\Response(response=404, description="상품권을 찾을 수 없습니다."),
     *     @OA\Response(response=500, description="서버 오류")
     * )
     */
    public function show(int $voucherId): JsonResponse
    {
        $userPoints = auth()->user()->currency->points ?? 0;
        $voucher = $this->voucherService->getVoucherById($voucherId);

        if (!$voucher) {
            return ApiResponse::error('상품권을 찾을 수 없습니다.', 404);
        }

        $result = [
            'user_points' => $userPoints,
            'voucher' => $voucher,
        ];

        return ApiResponse::success($result);
    }
}
