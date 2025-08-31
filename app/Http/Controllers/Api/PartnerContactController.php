<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Partner\StorePartnerContactRequest;
use App\Http\Responses\ApiResponse;
use App\Services\Partner\PartnerContactService;
use Illuminate\Http\JsonResponse;

class PartnerContactController extends Controller
{
    /**
     * @var PartnerContactService
     */
    protected PartnerContactService $partnerContactService;

    /**
     * 생성자
     */
    public function __construct(PartnerContactService $partnerContactService)
    {
        $this->partnerContactService = $partnerContactService;
    }


    /**
     * 파트너 문의 내용을 가져옵니다.
     *
     * @OA\Get(
     *     path="/api/partner-contact/inquiry-contents",
     *     summary="파트너 문의 내용 조회",
     *     description="파트너 문의 내용을 조회합니다.",
     *     operationId="getInquiryContents",
     *     tags={"Partner Contact"},
     *     @OA\Response(
     *         response=200,
     *         description="파트너 문의 내용 조회 성공",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="success"),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="result", type="array",
     *                     @OA\Items(
     *                         @OA\Property(property="id", type="integer", example=1),
     *                         @OA\Property(property="inquiry_content", type="string", example="문의 내용 1")
     *                     ),
     *                 ),
     *             ),
     *             @OA\Property(property="meta", type="object",
     *                 @OA\Property(property="timestamp", type="string", example="2023-01-01T12:00:00Z"),
     *                 @OA\Property(property="processing_time", type="integer", example=35))
     *         ),
     *     ),
     *     @OA\Response(response=401, description="인증 실패")
     * )
     */
    public function getInquiryContents(): JsonResponse
    {
        $inquiryContents = $this->partnerContactService->getInquiryContents();
        return ApiResponse::success($inquiryContents);
    }

    /**
     * 새 파트너 문의를 저장합니다.
     *
     * @OA\Post(
     *     path="/api/partner-contact",
     *     summary="파트너 문의 생성",
     *     description="새로운 파트너 문의를 생성합니다.",
     *     operationId="storePartnerContact",
     *     tags={"Partner Contact"},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"name", "email", "phone", "budget", "inquiry_content", "is_privacy_agreed"},
     *             @OA\Property(property="name", type="string", example="홍길동", description="이름"),
     *             @OA\Property(property="email", type="string", format="email", example="example@example.com", description="이메일"),
     *             @OA\Property(property="phone", type="string", example="010-1234-5678", description="연락처"),
     *             @OA\Property(property="business_number", type="string", example="1234567890", description="사업자 번호"),
     *             @OA\Property(property="is_privacy_agreed", type="boolean", example=true, description="개인정보 동의 여부")
     *         )
     *     ),
     *     @OA\Response(
     *         response=201,
     *         description="파트너 문의가 성공적으로 생성됨",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="파트너 문의가 성공적으로 접수되었습니다."),
     *             @OA\Property(
     *                 property="data",
     *                 type="object",
     *                 @OA\Property(property="id", type="integer", example=1),
     *                 @OA\Property(property="name", type="string", example="홍길동"),
     *                 @OA\Property(property="email", type="string", example="example@example.com"),
     *                 @OA\Property(property="phone", type="string", example="010-1234-5678"),
     *                 @OA\Property(property="budget", type="string", example="1000만원"),
     *                 @OA\Property(property="inquiry_content", type="string", example="문의 내용 "),
     *                 @OA\Property(property="is_privacy_agreed", type="boolean", example=true),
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
     *                 @OA\Property(property="name", type="array", @OA\Items(type="string", example="이름은 필수입니다.")),
     *                 @OA\Property(property="email", type="array", @OA\Items(type="string", example="유효한 이메일 주소를 입력해주세요."))
     *             )
     *         )
     *     )
     * )
     */
    public function store(StorePartnerContactRequest $request): JsonResponse
    {
        $partnerContact = $this->partnerContactService->createPartnerContact($request->validated());

        return ApiResponse::success($partnerContact);
    }
}
