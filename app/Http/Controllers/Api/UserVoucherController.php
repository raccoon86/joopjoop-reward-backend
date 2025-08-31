<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\Voucher\UserVoucherDetailResource;
use App\Http\Resources\Api\Voucher\UserVoucherResource;
use App\Http\Responses\ApiResponse;
use App\Services\Voucher\UserVoucherService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * @OA\Tag(
 *     name="User Vouchers",
 *     description="사용자 상품권 관련 API"
 * )
 */
class UserVoucherController extends Controller
{
    protected UserVoucherService $userVoucherService;

    public function __construct(UserVoucherService $userVoucherService)
    {
        $this->userVoucherService = $userVoucherService;
    }

    /**
     * @OA\Get(
     *     path="/api/vouchers/my-vouchers",
     *     summary="사용자 상품권 리스트 조회",
     *     tags={"User Vouchers"},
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
     *         description="사용자 상품권 리스트 조회 성공",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="success"),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="result", type="array",
     *                     @OA\Items(
     *                         @OA\Property(property="id", type="integer", example=1),
     *                         @OA\Property(property="voucher_id", type="integer", example=1),
     *                         @OA\Property(property="voucher_name", type="string", example="이마트 모바일 상품권 5000원"),
     *                         @OA\Property(property="voucher_image", type="string", example="바우처 이미지 경로"),
     *                         @OA\Property(property="value", type="integer", example=5000),
     *                         @OA\Property(property="status", type="string", example="purchased"),
     *                         @OA\Property(property="purchase_date", type="string", example="2025-01-06T12:00:30Z"),
     *                     )
     *                 ),
     *                 @OA\Property(property="meta", type="object",
     *                     @OA\Property(property="timestamp", type="string", example="2025-01-06T12:00:30Z"),
     *                     @OA\Property(property="processing_time", type="integer", example=35),
     *                     @OA\Property(property="pagination", type="object",
     *                         @OA\Property(property="current_page", type="integer", example=1),
     *                         @OA\Property(property="total_pages", type="integer", example=10),
     *                         @OA\Property(property="total_items", type="integer", example=100),
     *                         @OA\Property(property="per_page", type="integer", example=10),
     *                     )
     *                 )
     *             )
     *         )
     *     ),
     *     @OA\Response(response=400, description="유효성 검사 실패"),
     *     @OA\Response(response=401, description="인증 실패"),
     *     @OA\Response(response=500, description="서버 오류")
     * )
     */
    public function index(Request $request): JsonResponse
    {
        $this->userVoucherService->getUserVouchersWithVoucher();
        $userVouchers = $this->userVoucherService->getUserVouchers(
            $request->input('per_page', 10),
            $request->input('page', 1)
        );

        $meta = ApiResponse::getPaginationMeta($userVouchers);

        return ApiResponse::success(result: UserVoucherResource::collection($userVouchers),meta: $meta);
    }


    /**
     * @OA\Get(
     *     path="/api/vouchers/my-vouchers/{id}",
     *     summary="상품권 상세 조회",
     *     tags={"User Vouchers"},
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="상품권 ID",
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="상품권 상세 조회 성공",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="success"),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="result", type="object",
     *                     @OA\Property(property="id", type="integer", example=1),
     *                     @OA\Property(property="voucher_id", type="integer", example=1),
     *                     @OA\Property(property="voucher_name", type="string", example="이마트 모바일 상품권 5000원"),
     *                     @OA\Property(property="voucher_image", type="string", example="바우처 이미지 경로"),
     *                     @OA\Property(property="description", type="string", example="상품권 설명"),
     *                     @OA\Property(property="exchange_description", type="string", example="교환 설명"),
     *                     @OA\Property(property="warning_description", type="string", example="경고 설명"),
     *                     @OA\Property(property="guide_description", type="string", example="안내 설명"),
     *                     @OA\Property(property="value", type="integer", example=5000),
     *                     @OA\Property(property="limit_day", type="integer", example=30),
     *                     @OA\Property(property="status", type="string", example="purchased"),
     *                     @OA\Property(property="voucher_code", type="string", example="1234567890"),
     *                     @OA\Property(property="coupon_images", type="string", example="바우처 쿠폰 이미지"),
     *                     @OA\Property(property="purchased_date", type="string", example="2025-01-06T12:00:30Z")
     *                 ),
     *                 @OA\Property(property="meta", type="object",
     *                     @OA\Property(property="timestamp", type="string", example="2025-01-06T12:00:30Z"),
     *                     @OA\Property(property="processing_time", type="integer", example=35)
     *                 )
     *             )
     *         )
     *     ),
     *     @OA\Response(response=404, description="상품권을 찾을 수 없습니다."),
     *     @OA\Response(response=500, description="서버 오류")
     * )
     */
    public function show(int $id): JsonResponse
    {
        $userVoucher = $this->userVoucherService->getUserVoucher($id);
        return ApiResponse::success(result: new UserVoucherDetailResource($userVoucher));
    }
}
