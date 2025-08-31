<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use App\Services\Partner\PartnerContactService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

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
     * 파트너 문의 목록을 표시합니다.
     *
     * @OA\Get(
     *     path="/api/admin/partner-contacts",
     *     summary="파트너 문의 목록",
     *     description="파트너 문의 목록을 페이지네이션하여 가져옵니다.",
     *     operationId="indexPartnerContacts",
     *     tags={"Admin Partner Contact"},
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
     *         description="파트너 문의 목록",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(
     *                 property="data",
     *                 type="object",
     *                 @OA\Property(property="current_page", type="integer", example=1),
     *                 @OA\Property(
     *                     property="data",
     *                     type="array",
     *                     @OA\Items(
     *                         type="object",
     *                         @OA\Property(property="id", type="integer", example=1),
     *                         @OA\Property(property="name", type="string", example="홍길동"),
     *                         @OA\Property(property="email", type="string", example="example@example.com"),
     *                         @OA\Property(property="phone", type="string", example="010-1234-5678"),
     *                         @OA\Property(property="budget", type="string", example="1000만원"),
     *                         @OA\Property(
     *                             property="inquiry_content",
     *                             type="object",
     *                             @OA\Property(property="id", type="integer", example=1),
     *                             @OA\Property(property="inquiry_content", type="string", example="제휴 문의")
     *                         ),
     *                         @OA\Property(property="is_privacy_agreed", type="boolean", example=true),
     *                         @OA\Property(property="is_marketing_agreed", type="boolean", example=false),
     *                         @OA\Property(property="created_at", type="string", format="date-time", example="2023-01-01T12:00:00Z"),
     *                         @OA\Property(property="updated_at", type="string", format="date-time", example="2023-01-01T12:00:00Z")
     *                     )
     *                 ),
     *                 @OA\Property(property="first_page_url", type="string", example="http://example.com/api/admin/partner-contacts?page=1"),
     *                 @OA\Property(property="from", type="integer", example=1),
     *                 @OA\Property(property="last_page", type="integer", example=5),
     *                 @OA\Property(property="last_page_url", type="string", example="http://example.com/api/admin/partner-contacts?page=5"),
     *                 @OA\Property(property="next_page_url", type="string", example="http://example.com/api/admin/partner-contacts?page=2"),
     *                 @OA\Property(property="path", type="string", example="http://example.com/api/admin/partner-contacts"),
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
        $partnerContacts = $this->partnerContactService->getPaginatedPartnerContacts($perPage, $page);

        return ApiResponse::success($partnerContacts);
    }

    /**
     * 파트너 문의를 삭제합니다.
     *
     * @OA\Delete(
     *     path="/api/admin/partner-contacts/{id}",
     *     summary="파트너 문의 삭제",
     *     description="특정 파트너 문의를 삭제합니다.",
     *     operationId="destroyPartnerContact",
     *     tags={"Admin Partner Contact"},
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         description="파트너 문의 ID",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="파트너 문의 삭제 성공",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="파트너 문의가 성공적으로 삭제되었습니다.")
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="파트너 문의를 찾을 수 없음",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="파트너 문의를 찾을 수 없습니다.")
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
        $result = $this->partnerContactService->deletePartnerContact($id);

        if (!$result) {
            return ApiResponse::error('파트너 문의를 찾을 수 없습니다.');
        }

        return ApiResponse::success('파트너 문의가 성공적으로 삭제되었습니다.');
    }
}
