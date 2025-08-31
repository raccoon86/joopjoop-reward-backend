<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Voucher\VoucherRequest;
use App\Http\Resources\Admin\Voucher\VoucherDetailResource;
use App\Http\Responses\ApiResponse;
use App\Repositories\Voucher\VoucherRepository;
use App\Services\Voucher\VoucherService;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/**
 * @OA\Tag(
 *     name="Admin Vouchers",
 *     description="상품권 관리 API"
 * )
 */
class VoucherController extends Controller
{
    protected VoucherService $voucherService;
    protected VoucherRepository $voucherRepository;
    public function __construct(VoucherService $voucherService, VoucherRepository $voucherRepository)
    {
        $this->voucherService = $voucherService;
        $this->voucherRepository = $voucherRepository;
    }

    /**
     * @OA\Post(
     *     path="/api/admin/vouchers",
     *     summary="상품권 등록",
     *     tags={"Admin Vouchers"},
     *     security={{"bearerAuth":{}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\MediaType(
     *             mediaType="multipart/form-data",
     *             @OA\Schema(
     *                 @OA\Property(property="name", type="string", example="이마트 모바일 상품권 5000원"),
     *                 @OA\Property(property="description", type="string", format="textarea", example="이마트 모바일 상품권 5000원"),
     *                 @OA\Property(property="exchange_description", type="string", format="textarea", example="교환처 정보"),
     *                 @OA\Property(property="guide_description", type="string", format="textarea", example="이용 방법"),
     *                 @OA\Property(property="warning_description", type="string", format="textarea", example="주의사항"),
     *                 @OA\Property(property="image", type="file"),
     *                 @OA\Property(property="is_active", type="boolean", example=true),
     *                 @OA\Property(property="is_goal", type="boolean", example=false),
     *             ),
     *         ),
     *     ),
     *     @OA\Response(
     *         response=201,
     *         description="상품권이 등록되었습니다.",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="success"),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="result", type="string", example="상품권이 등록되었습니다."),
     *             ),
     *             @OA\Property(property="meta", type="object",
     *                 @OA\Property(property="timestamp", type="string", example="2025-01-06T12:00:30Z"),
     *                 @OA\Property(property="processing_time", type="integer", example=35)
     *             )
     *         )
     *     ),
     *     @OA\Response(response=400, description="유효성 검사 실패"),
     *     @OA\Response(response=401, description="인증 실패"),
     *     @OA\Response(response=500, description="서버 오류")
     * )
     */
    public function store(VoucherRequest $request): JsonResponse
    {
        // 이미지 파일이 있는 경우 S3에 저장
        $imageUrl = null;
        if ($request->hasFile('image')) {
            $imagePath = $request->file('image')->store('vouchers', 's3'); // S3에 저장
            $imageUrl = Storage::disk('s3')->url($imagePath); // S3 URL 생성
        }

        // 상품권 생성
        $voucherData = $request->validated();
        $voucherData['image_url'] = $imageUrl; // 이미지 URL 추가

        $this->voucherRepository->create($voucherData);

        return ApiResponse::success('상품권이 등록되었습니다.');
    }

    /**
     * @OA\Get(
     *     path="/api/admin/vouchers/{id}",
     *     summary="상품권 상세 조회",
     *     tags={"Admin Vouchers"},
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
     *                     @OA\Property(property="name", type="string", example="이마트 모바일 상품권 5000원"),
     *                     @OA\Property(property="description", type="string", example="이마트 모바일 상품권 5000원"),
     *                     @OA\Property(property="exchange_description", type="string", example="교환처 정보"),
     *                     @OA\Property(property="guide_description", type="string", example="이용 방법"),
     *                     @OA\Property(property="warning_description", type="string", example="주의사항"),
     *                     @OA\Property(property="image_url", type="string", example="https://example.com/image.jpg"),
     *                     @OA\Property(property="is_active", type="boolean", example=true),
     *                     @OA\Property(property="is_goal", type="boolean", example=false)
     *                 )
     *             ),
     *             @OA\Property(property="meta", type="object",
     *                 @OA\Property(property="timestamp", type="string", example="2025-01-06T12:00:30Z"),
     *                 @OA\Property(property="processing_time", type="integer", example=35)
     *             )
     *         )
     *     ),
     *     @OA\Response(response=404, description="상품권을 찾을 수 없습니다."),
     *     @OA\Response(response=401, description="인증 실패"),
     *     @OA\Response(response=500, description="서버 오류")
     * )
     */
    public function show($id): JsonResponse
    {
        $voucher = $this->voucherRepository->findById($id);
        return ApiResponse::success(new VoucherDetailResource($voucher));
    }
    /**
     * @OA\Post(
     *     path="/api/admin/vouchers/{id}",
     *     summary="상품권 수정",
     *     tags={"Admin Vouchers"},
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="상품권 ID",
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\MediaType(
     *             mediaType="multipart/form-data",
     *             @OA\Schema(
     *                 @OA\Property(property="name", type="string", example="이마트 모바일 상품권 5000원"),
     *                 @OA\Property(property="description", type="string", format="textarea", example="이마트 모바일 상품권 5000원"),
     *                 @OA\Property(property="exchange_description", type="string", format="textarea", example="교환처 정보"),
     *                 @OA\Property(property="guide_description", type="string", format="textarea", example="이용 방법"),
     *                 @OA\Property(property="warning_description", type="string", format="textarea", example="주의사항"),
     *                 @OA\Property(property="image", type="file"),
     *                 @OA\Property(property="barcode", type="integer", example=1234567890),
     *                 @OA\Property(property="is_active", type="string", example="1"),
     *                 @OA\Property(property="is_goal", type="string", example="0"),
     *                 @OA\Property(property="_method", type="string", example="PUT")
     *             ),
     *         ),
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="상품권이 수정되었습니다.",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="success"),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="result", type="object",
     *                     @OA\Property(property="message", type="string", example="상품권이 수정되었습니다."),
     *                 ),
     *             ),
     *             @OA\Property(property="meta", type="object",
     *                 @OA\Property(property="timestamp", type="string", example="2025-01-06T12:00:30Z"),
     *                 @OA\Property(property="processing_time", type="integer", example=35)
     *             )
     *         )
     *     ),
     *     @OA\Response(response=404, description="상품권을 찾을 수 없습니다."),
     *     @OA\Response(response=400, description="유효성 검사 실패"),
     *     @OA\Response(response=401, description="인증 실패"),
     *     @OA\Response(response=500, description="서버 오류")
     * )
     */
    public function update(VoucherRequest $request, $id): JsonResponse
    {
        try {
            // 기존 상품권 데이터 가져오기
            $voucher = $this->voucherRepository->findById($id);
            $voucherData = $request->validated(); // 검증된 데이터 사용

            // 이미지 파일이 있는 경우 S3에 저장
            if ($request->hasFile('image')) {
                $imagePath = $request->file('image')->store('vouchers', 's3'); // S3에 저장
                $voucherData['image_url'] = Storage::disk('s3')->url($imagePath); // S3 URL 생성
            } else {
                // 이미지 파일이 없을 경우 기존 이미지 URL 유지
                $voucherData['image_url'] = $voucher->image_url;
            }
            $this->voucherRepository->update($id, $voucherData);
            return ApiResponse::success('상품권이 수정되었습니다.');
        } catch (ModelNotFoundException $e) {
            return ApiResponse::fail(null, '상품권을 찾을 수 없습니다.');
        }
    }

    /**
     * @OA\Delete(
     *     path="/api/admin/vouchers/{id}",
     *     summary="상품권 삭제",
     *     tags={"Admin Vouchers"},
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="상품권 ID",
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=204,
     *         description="상품권이 삭제되었습니다."
     *     ),
     *     @OA\Response(response=404, description="상품권을 찾을 수 없습니다."),
     *     @OA\Response(response=401, description="인증 실패"),
     *     @OA\Response(response=500, description="서버 오류")
     * )
     */
    public function destroy($id): JsonResponse
    {
        try {
            $this->voucherRepository->delete($id);
            return ApiResponse::success(null, ['message' => '상품권이 삭제되었습니다.']);
        } catch (ModelNotFoundException $e) {
            return ApiResponse::fail(null, '상품권을 찾을 수 없습니다.');
        }
    }

    /**
     * @OA\Get(
     *     path="/api/admin/vouchers",
     *     summary="상품권 리스트 조회",
     *     tags={"Admin Vouchers"},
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
     *                 @OA\Property(property="result", type="array",
     *                     @OA\Items(
     *                         @OA\Property(property="voucher_type_id", type="integer", example=1),
     *                         @OA\Property(property="id", type="integer", example=1),
     *                         @OA\Property(property="name", type="string", example="이마트 모바일 상품권 5000원"),
     *                         @OA\Property(property="description", type="string", example="이마트 모바일 상품권 5000원"),
     *                         @OA\Property(property="exchange_description", type="string", example="교환처 정보"),
     *                         @OA\Property(property="guide_description", type="string", example="이용 방법"),
     *                         @OA\Property(property="warning_description", type="string", example="주의사항"),
     *                         @OA\Property(property="value", type="integer", example=5000),
     *                         @OA\Property(property="amount", type="integer", example=10),
     *                         @OA\Property(property="is_active", type="boolean", example=true),
     *                         @OA\Property(property="is_goal", type="boolean", example=false)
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
    public function index(Request $request): JsonResponse
    {
        $vouchers = $this->voucherService->findAll($request->input('per_page', 10), $request->input('page', 1));
        return ApiResponse::success($vouchers);
    }
}
