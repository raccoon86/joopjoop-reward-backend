<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Partner\StorePartnerContactInquiryContentRequest;
use App\Http\Requests\Admin\Partner\UpdatePartnerContactInquiryContentRequest;
use App\Http\Responses\ApiResponse;
use App\Services\Partner\PartnerContactInquiryContentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PartnerContactInquiryContentController extends Controller
{
    /**
     * @var PartnerContactInquiryContentService
     */
    protected PartnerContactInquiryContentService $inquiryContentService;

    /**
     * 생성자
     */
    public function __construct(PartnerContactInquiryContentService $inquiryContentService)
    {
        $this->inquiryContentService = $inquiryContentService;
    }

    /**
     * 문의 내용 목록을 표시합니다.
     *
     * @OA\Get(
     *     path="/api/admin/partner-contact-inquiry-contents",
     *     summary="문의 내용 목록",
     *     description="문의 내용 목록을 페이지네이션하여 가져옵니다.",
     *     operationId="indexInquiryContents",
     *     tags={"Admin Partner Contact Inquiry Content"},
     *     security={{"bearerAuth":{}}},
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
     *     @OA\Response(
     *         response=200,
     *         description="문의 내용 목록",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="success"),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="results", type="array",
     *                     @OA\Items(
     *                         @OA\Property(property="id", type="integer", example=1),
     *                         @OA\Property(property="inquiry_content", type="string", example="제휴 문의"),
     *                         @OA\Property(property="created_at", type="string", format="date-time", example="2023-01-01T12:00:00Z"),
     *                         @OA\Property(property="updated_at", type="string", format="date-time", example="2023-01-01T12:00:00Z")
     *                     )
     *                 ),
     *                 @OA\Property(property="first_page_url", type="string", example="http://example.com/api/admin/partner-contact-inquiry-contents?page=1"),
     *                 @OA\Property(property="from", type="integer", example=1),
     *                 @OA\Property(property="last_page", type="integer", example=5),
     *                 @OA\Property(property="last_page_url", type="string", example="http://example.com/api/admin/partner-contact-inquiry-contents?page=5"),
     *                 @OA\Property(property="next_page_url", type="string", example="http://example.com/api/admin/partner-contact-inquiry-contents?page=2"),
     *                 @OA\Property(property="path", type="string", example="http://example.com/api/admin/partner-contact-inquiry-contents"),
     *                 @OA\Property(property="per_page", type="integer", example=15),
     *                 @OA\Property(property="prev_page_url", type="string", example=null),
     *                 @OA\Property(property="to", type="integer", example=15),
     *                 @OA\Property(property="total", type="integer", example=50)
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=401,
     *         description="인증되지 않음",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="Unauthenticated.")
     *         )
     *     )
     * )
     */
    public function index(Request $request): JsonResponse
    {
        $perPage = (int) $request->input('per_page', 15);
        $page = (int) $request->input('page', 1);
        $inquiryContents = $this->inquiryContentService->getPaginatedInquiryContents($perPage, $page);

        return ApiResponse::success($inquiryContents);
    }

    /**
     * 새 문의 내용을 저장합니다.
     *
     * @OA\Post(
     *     path="/api/admin/partner-contact-inquiry-contents",
     *     summary="문의 내용 생성",
     *     description="새로운 문의 내용을 생성합니다.",
     *     operationId="storeInquiryContent",
     *     tags={"Admin Partner Contact Inquiry Content"},
     *     security={{"bearerAuth":{}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"inquiry_content"},
     *             @OA\Property(property="inquiry_content", type="string", example="제휴 문의", description="문의 내용")
     *         )
     *     ),
     *     @OA\Response(
     *         response=201,
     *         description="문의 내용이 성공적으로 생성됨",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="문의 내용이 성공적으로 생성되었습니다."),
     *             @OA\Property(
     *                 property="data",
     *                 type="object",
     *                 @OA\Property(property="id", type="integer", example=1),
     *                 @OA\Property(property="inquiry_content", type="string", example="제휴 문의"),
     *                 @OA\Property(property="created_at", type="string", format="date-time", example="2023-01-01T12:00:00Z"),
     *                 @OA\Property(property="updated_at", type="string", format="date-time", example="2023-01-01T12:00:00Z")
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=422,
     *         description="유효성 검사 실패",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="유효성 검사 실패"),
     *             @OA\Property(
     *                 property="errors",
     *                 type="object",
     *                 @OA\Property(property="inquiry_content", type="array", @OA\Items(type="string", example="문의 내용은 필수입니다."))
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=401,
     *         description="인증되지 않음",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="Unauthenticated.")
     *         )
     *     )
     * )
     */
    public function store(StorePartnerContactInquiryContentRequest $request): JsonResponse
    {
        $inquiryContent = $this->inquiryContentService->createInquiryContent($request->validated());

        return ApiResponse::success($inquiryContent);
    }

    /**
     * 특정 문의 내용의 상세 정보를 표시합니다.
     *
     * @OA\Get(
     *     path="/api/admin/partner-contact-inquiry-contents/{id}",
     *     summary="문의 내용 상세",
     *     description="특정 문의 내용의 상세 정보를 가져옵니다.",
     *     operationId="showInquiryContent",
     *     tags={"Admin Partner Contact Inquiry Content"},
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         description="문의 내용 ID",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="문의 내용 상세 정보",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(
     *                 property="data",
     *                 type="object",
     *                 @OA\Property(property="id", type="integer", example=1),
     *                 @OA\Property(property="inquiry_content", type="string", example="제휴 문의"),
     *                 @OA\Property(property="created_at", type="string", format="date-time", example="2023-01-01T12:00:00Z"),
     *                 @OA\Property(property="updated_at", type="string", format="date-time", example="2023-01-01T12:00:00Z")
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="문의 내용을 찾을 수 없음",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="문의 내용을 찾을 수 없습니다.")
     *         )
     *     ),
     *     @OA\Response(
     *         response=401,
     *         description="인증되지 않음",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="Unauthenticated.")
     *         )
     *     )
     * )
     */
    public function show(int $id): JsonResponse
    {
        $inquiryContent = $this->inquiryContentService->getInquiryContentById($id);

        if (!$inquiryContent) {
            return ApiResponse::error(null,'문의 내용을 찾을 수 없습니다.');
        }

        return ApiResponse::success($inquiryContent);
    }

    /**
     * 문의 내용을 업데이트합니다.
     *
     * @OA\Post(
     *     path="/api/admin/partner-contact-inquiry-contents/{id}",
     *     summary="문의 내용 업데이트",
     *     description="특정 문의 내용을 업데이트합니다.",
     *     operationId="updateInquiryContent",
     *     tags={"Admin Partner Contact Inquiry Content"},
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         description="문의 내용 ID",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"inquiry_content"},
     *             @OA\Property(property="inquiry_content", type="string", example="제휴 문의 (수정됨)", description="문의 내용"),
     *             @OA\Property(property="_method", type="string", example="PUT")
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="문의 내용 업데이트 성공",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="문의 내용이 성공적으로 업데이트되었습니다.")
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="문의 내용을 찾을 수 없음",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="문의 내용을 찾을 수 없습니다.")
     *         )
     *     ),
     *     @OA\Response(
     *         response=422,
     *         description="유효성 검사 실패",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="유효성 검사 실패"),
     *             @OA\Property(
     *                 property="errors",
     *                 type="object",
     *                 @OA\Property(property="inquiry_content", type="array", @OA\Items(type="string", example="문의 내용은 필수입니다."))
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=401,
     *         description="인증되지 않음",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="Unauthenticated.")
     *         )
     *     )
     * )
     */
    public function update(UpdatePartnerContactInquiryContentRequest $request, int $id): JsonResponse
    {
        $result = $this->inquiryContentService->updateInquiryContent($id, $request->validated());

        if (!$result) {
            return ApiResponse::error(null,'문의 내용을 찾을 수 없습니다.');
        }

        return ApiResponse::success('문의 내용이 성공적으로 업데이트되었습니다.');
    }

    /**
     * 문의 내용을 삭제합니다.
     *
     * @OA\Delete(
     *     path="/api/admin/partner-contact-inquiry-contents/{id}",
     *     summary="문의 내용 삭제",
     *     description="특정 문의 내용을 삭제합니다.",
     *     operationId="destroyInquiryContent",
     *     tags={"Admin Partner Contact Inquiry Content"},
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         description="문의 내용 ID",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="문의 내용 삭제 성공",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="문의 내용이 성공적으로 삭제되었습니다.")
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="문의 내용을 찾을 수 없음",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="문의 내용을 찾을 수 없습니다.")
     *         )
     *     ),
     *     @OA\Response(
     *         response=401,
     *         description="인증되지 않음",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="Unauthenticated.")
     *         )
     *     )
     * )
     */
    public function destroy(int $id): JsonResponse
    {
        $result = $this->inquiryContentService->deleteInquiryContent($id);

        if (!$result) {
            return ApiResponse::error(null,'문의 내용을 찾을 수 없습니다.');
        }

        return ApiResponse::success('문의 내용이 성공적으로 삭제되었습니다.');
    }
}
