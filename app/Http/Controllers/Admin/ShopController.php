<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Shop\StoreShopRequest;
use App\Http\Requests\Admin\Shop\UpdateShopRequest;
use App\Http\Resources\Admin\Shop\ShopResource;
use App\Http\Resources\Admin\Shop\ShopTypeResource;
use App\Http\Responses\ApiResponse;
use App\Imports\ShopImport;
use App\Models\Shop;
use App\Models\ShopType;
use App\Services\Shop\ShopService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;

/**
 * @OA\Tag(
 *     name="Admin Shops",
 *     description="가맹점 관리 API"
 * )
 */
class ShopController extends Controller
{
    public function __construct(
        private readonly ShopService $shopService
    ) {
    }

    /**
     * @OA\Get(
     *     path="/api/admin/shops",
     *     summary="가맹점 목록 조회",
     *     description="가맹점 목록을 조회합니다.",
     *     tags={"Admin Shops"},
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="per_page",
     *         in="query",
     *         description="페이지당 아이템 수",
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
     *     @OA\Parameter(
     *         name="search",
     *         in="query",
     *         description="검색어 (가맹점명, 주소, 전화번호)",
     *         required=false,
     *         @OA\Schema(type="string")
     *     ),
     *     @OA\Parameter(
     *         name="is_active",
     *         in="query",
     *         description="활성화 여부",
     *         required=false,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Parameter(
     *         name="mission_active_status",
     *         in="query",
     *         description="미션 활성화 여부",
     *         required=false,
     *         @OA\Schema(type="string", enum={"ready", "active", "paused", "completed"}),
     *     ),
     *     @OA\Parameter(
     *         name="shop_type_id",
     *         in="query",
     *         description="가맹점 카테고리 ID",
     *         required=false,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="가맹점 목록 조회 성공",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="status", type="string", example="success"),
     *             @OA\Property(property="data", type="array",
     *                 @OA\Items(
     *                     @OA\Property(property="id", type="integer", example=1),
     *                     @OA\Property(property="name", type="string", example="가맹점명"),
     *                     @OA\Property(property="keywords", type="object",
     *                         @OA\Property(property="total_visit_count", type="integer", example=10),
     *                         @OA\Property(property="total_save_count", type="integer", example=5),
     *                         @OA\Property(property="available_visit_count", type="integer", example=8),
     *                         @OA\Property(property="available_save_count", type="integer", example=3)
     *                     ),
     *                     @OA\Property(property="is_active", type="boolean", example=true),
     *                     @OA\Property(property="mission_active_status", type="string", example="ready"),
     *                     @OA\Property(property="start_date", type="string", example="2025-01-01"),
     *                 )
     *             )
     *         )
     *     )
     * )
     */
    public function index(Request $request): JsonResponse
    {
        $filters = $request->only(['search', 'is_active', 'shop_type_id', 'mission_active_status', 'start_date']);
        $perPage = $request->input('per_page', 10);
        $page = $request->input('page', 1);

        // shopKeywords 관계가 이미 ShopRepository::getFilteredShops 메서드에서 로드됨
        $shops = $this->shopService->list($filters)->orderBy('created_at', 'desc')->paginate($perPage, ['*'], 'page', $page);

        $result = $shops->map(function (Shop $shop) {
            $keyword = $shop->keywords->first();

            return [
                'id' => $shop->id,
                'name' => $shop->name,
                'total_visit_count' => (int)($keyword->total_visit_count ?? 0),
                'total_save_count' => (int)($keyword->total_save_count ?? 0),
                'available_visit_count' => (int)($keyword->available_visit_count ?? 0),
                'available_save_count' => (int)($keyword->available_save_count ?? 0),
                'is_active' => $shop->is_active,
                'mission_active_status' => $shop->mission_active_status,
                'start_date' => $shop->created_at,
            ];
        });

        $meta = ApiResponse::getPaginationMeta($shops);

        try {
            // ShopResource 컬렉션을 사용하여 페이지네이션 정보 유지
            return ApiResponse::success($result, $meta);
        } catch (\Exception $e) {
            \Log::error('가맹점 키워드 통계 조회 중 오류 발생: ' . $e->getMessage());
            throw $e;
        }
    }

    /**
     * @OA\Post(
     *     path="/api/admin/shops",
     *     summary="가맹점 생성",
     *     description="새로운 가맹점을 생성합니다.",
     *     tags={"Admin Shops"},
     *     security={{"bearerAuth":{}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"name", "shop_type_id", "address", "phone_number", "place_id", "place_url", "attraction", "is_active", "keywords"},
     *             @OA\Property(property="name", type="string", example="테스트 가맹점"),
     *             @OA\Property(property="shop_type_id", type="integer", example=1),
     *             @OA\Property(property="address", type="string", example="서울시 강남구"),
     *             @OA\Property(property="phone_number", type="string", example="02-1234-5678"),
     *             @OA\Property(property="place_id", type="string", example="12345"),
     *             @OA\Property(property="place_url", type="string", example="https://place.example.com/12345"),
     *             @OA\Property(property="attraction", type="string", example="첫번쨰 명소"),
     *             @OA\Property(property="is_active", type="boolean", example=true),
     *         )
     *     ),
     *     @OA\Response(
     *         response=201,
     *         description="가맹점 생성 성공",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="status", type="string", example="success"),
     *             @OA\Property(property="data", ref="#/components/schemas/Shop")
     *         )
     *     ),
     *     @OA\Response(
     *         response=422,
     *         description="유효성 검사 실패",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="status", type="string", example="fail"),
     *             @OA\Property(
     *                 property="data",
     *                 type="object",
     *                 @OA\Property(property="errors", type="object")
     *             )
     *         )
     *     )
     * )
     */
    public function store(StoreShopRequest $request): JsonResponse
    {
        $shop = $this->shopService->store($request->validated());

        return ApiResponse::success(new ShopResource($shop));
    }

    /**
     * @OA\Get(
     *     path="/api/admin/shops/{id}",
     *     summary="가맹점 상세 조회",
     *     description="특정 가맹점의 상세 정보를 조회합니다.",
     *     tags={"Admin Shops"},
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         description="가맹점 ID",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="가맹점 조회 성공",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="status", type="string", example="success"),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="result", type="object",
     *                     @OA\Property(property="shop", type="object", ref="#/components/schemas/Shop"),
     *                     @OA\Property(property="daily_mission_statistics", type="object",
     *                         @OA\Property(property="date", type="string", example="2025-01-01"),
     *                         @OA\Property(property="contracted_visit_mission_count", type="integer", example=10),
     *                         @OA\Property(property="contracted_place_mission_count", type="integer", example=5),
     *                         @OA\Property(property="visit_mission_count", type="integer", example=15),
     *                         @OA\Property(property="completed_visit_mission_count", type="integer", example=6),
     *                         @OA\Property(property="place_mission_count", type="integer", example=4),
     *                         @OA\Property(property="completed_place_mission_count", type="integer", example=3),
     *                         @OA\Property(property="participant_visit_count", type="integer", example=12),
     *                         @OA\Property(property="participant_place_count", type="integer", example=15),
     *                         @OA\Property(property="wrong_answer_visit_count", type="integer", example=8),
     *                         @OA\Property(property="wrong_answer_place_count", type="integer", example=8),
     *                         @OA\Property(property="correct_visit_rate", type="integer", example=81.82),
     *                         @OA\Property(property="correct_place_rate", type="integer", example=81.82),
     *                         @OA\Property(property="visit_completion_rate", type="integer", example=75),
     *                         @OA\Property(property="place_completion_rate", type="integer", example=75),
     *                         @OA\Property(property="daily_visit_start_date", type="date", example="2025-01-01"),
     *                         @OA\Property(property="daily_visit_end_date", type="date", example="2025-01-01"),
     *                         @OA\Property(property="daily_place_start_date", type="date", example="2025-01-01"),
     *                         @OA\Property(property="daily_place_end_date", type="date", example="2025-01-01"),
     *                         )
     *                     ),
     *                     @OA\Property(property="total_mission_statistics", type="object",
     *                         @OA\Property(property="contracted_visit_mission_count", type="integer", example=10),
     *                         @OA\Property(property="contracted_place_mission_count", type="integer", example=10),
     *                         @OA\Property(property="visit_mission_count", type="integer", example=15),
     *                         @OA\Property(property="completed_visit_mission_count", type="integer", example=6),
     *                         @OA\Property(property="place_mission_count", type="integer", example=6),
     *                         @OA\Property(property="completed_place_mission_count", type="integer", example=6),
     *                         @OA\Property(property="participant_visit_count", type="integer", example=8),
     *                         @OA\Property(property="participant_place_count", type="integer", example=8),
     *                         @OA\Property(property="wrong_answer_visit_count", type="integer", example=81.82),
     *                         @OA\Property(property="wrong_answer_place_count", type="integer", example=81.82),
     *                         @OA\Property(property="correct_visit_rate", type="integer", example=75),
     *                         @OA\Property(property="correct_place_rate", type="integer", example=75),
     *                         @OA\Property(property="visit_completion_rate", type="integer", example=75),
     *                         @OA\Property(property="place_completion_rate", type="integer", example=75),
     *                         )
     *                     ),
     *                     @OA\Property(property="daily_mission_statistics", type="array",
     *                         @OA\Items(
     *                             @OA\Property(property="date", type="string", example="2025-01-01"),
     *                             @OA\Property(property="contracted_visit_mission_count", type="integer", example=10),
     *                             @OA\Property(property="contracted_place_mission_count", type="integer", example=10),
     *                             @OA\Property(property="visit_mission_count", type="integer", example=15),
     *                             @OA\Property(property="completed_visit_mission_count", type="integer", example=6),
     *                             @OA\Property(property="place_mission_count", type="integer", example=4),
     *                             @OA\Property(property="completed_place_mission_count", type="integer", example=3),
     *                             @OA\Property(property="participant_visit_count", type="integer", example=12),
     *                             @OA\Property(property="participant_place_count", type="integer", example=15),
     *                             @OA\Property(property="wrong_answer_visit_count", type="integer", example=8),
     *                             @OA\Property(property="wrong_answer_place_count", type="integer", example=8),
     *                             @OA\Property(property="correct_visit_rate", type="integer", example=75),
     *                             @OA\Property(property="correct_place_rate", type="integer", example=75),
     *                             @OA\Property(property="visit_completion_rate", type="integer", example=75),
     *                             @OA\Property(property="place_completion_rate", type="integer", example=75),
     *                             @OA\Property(property="daily_visit_start_date", type="date", example="2025-01-01"),
     *                             @OA\Property(property="daily_visit_end_date", type="date", example="2025-01-01"),
     *                             @OA\Property(property="daily_place_start_date", type="date", example="2025-01-01"),
     *                             @OA\Property(property="daily_place_end_date", type="date", example="2025-01-01"),
     *                         )
     *                     ),
     *                     @OA\Property(property="present_contract", type="object",
     *                         @OA\Property(property="id", type="integer", example=1),
     *                         @OA\Property(property="shop_id", type="integer", example=1),
     *                         @OA\Property(property="visit_mission", type="integer", example=1000),
     *                         @OA\Property(property="place_mission", type="integer", example=1000),
     *                         @OA\Property(property="visit_mission_reward", type="integer", example=5),
     *                         @OA\Property(property="place_mission_reward", type="integer", example=10),
     *                         @OA\Property(property="contract_start_date", type="string", example="2025-01-01"),
     *                         @OA\Property(property="contract_end_date", type="string", example="2025-12-31"),
     *                         @OA\Property(property="content", type="string", example="계약 내용"),
     *                     ),
     *                     @OA\Property(property="contracts", type="array",
     *                         @OA\Items(
     *                             @OA\Property(property="id", type="integer", example=1),
     *                             @OA\Property(property="shop_id", type="integer", example=1),
     *                             @OA\Property(property="visit_mission", type="integer", example=1000),
     *                             @OA\Property(property="place_mission", type="integer", example=1000),
     *                             @OA\Property(property="visit_mission_reward", type="integer", example=5),
     *                             @OA\Property(property="place_mission_reward", type="integer", example=10),
     *                             @OA\Property(property="contract_start_date", type="string", example="2025-01-01"),
     *                             @OA\Property(property="contract_end_date", type="string", example="2025-12-31"),
     *                             @OA\Property(property="content", type="string", example="계약 내용"),
     *                             @OA\Property(property="status", type="string", example="active"),
     *                         ),
     *                     ),
     *                 ),
     *             ),
     *         ),
     *     ),
     * )
     */
    public function show(Shop $shop): JsonResponse
    {
        // shopType과 keywords 관계를 로드
        $shop = $this->shopService->detail($shop->id);

        return ApiResponse::success( $shop);
    }

    /**
     * @OA\Post(
     *     path="/api/admin/shops/{id}",
     *     summary="가맹점 수정",
     *     description="특정 가맹점 정보를 수정합니다.",
     *     tags={"Admin Shops"},
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         description="가맹점 ID",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"name", "shop_type_id", "address", "phone_number", "place_id", "place_url", "attraction", "is_active", "keywords"},
     *             @OA\Property(property="name", type="string", example="테스트 가맹점"),
     *             @OA\Property(property="shop_type_id", type="integer", example=1),
     *             @OA\Property(property="address", type="string", example="서울시 강남구"),
     *             @OA\Property(property="phone_number", type="string", example="02-1234-5678"),
     *             @OA\Property(property="place_id", type="string", example="12345"),
     *             @OA\Property(property="place_url", type="string", example="https://place.example.com/12345"),
     *             @OA\Property(property="attraction", type="string", example="첫번쨰 명소"),
     *             @OA\Property(property="mission_active_status", type="string", example="active"),
     *             @OA\Property(property="is_active", type="boolean", example=true),
     *             @OA\Property(property="_method", type="string", example="PUT"),
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="가맹점 수정 성공",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="status", type="string", example="success"),
     *             @OA\Property(property="data", ref="#/components/schemas/Shop")
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="가맹점을 찾을 수 없음"
     *     ),
     *     @OA\Response(
     *         response=422,
     *         description="유효성 검사 실패"
     *     )
     * )
     */
    public function update(UpdateShopRequest $request, Shop $shop): JsonResponse
    {
        $shop = $this->shopService->update($shop, $request->validated());

        return ApiResponse::success(new ShopResource($shop));
    }

    /**
     * @OA\Delete(
     *     path="/api/admin/shops/{id}",
     *     summary="가맹점 삭제",
     *     description="특정 가맹점을 삭제합니다.",
     *     tags={"Admin Shops"},
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         description="가맹점 ID",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="가맹점 삭제 성공",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="status", type="string", example="success"),
     *             @OA\Property(property="data", type="null"),
     *             @OA\Property(property="message", type="string", example="가맹점이 삭제되었습니다.")
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="가맹점을 찾을 수 없음"
     *     )
     * )
     */
    public function destroy(Shop $shop): JsonResponse
    {
        $shop->delete();

        return ApiResponse::success('가맹점이 삭제되었습니다.');
    }

    /**
     * @OA\Get(
     *     path="/api/admin/shops/types",
     *     summary="가맹점 카테고리 목록 조회",
     *     description="가맹점 카테고리 목록을 조회합니다.",
     *     tags={"Admin Shops"},
     *     security={{"bearerAuth":{}}},
     *     @OA\Response(
     *         response=200,
     *         description="가맹점 카테고리 목록 조회 성공",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="status", type="string", example="success"),
     *             @OA\Property(
     *                 property="data",
     *                 type="array",
     *                 @OA\Items(ref="#/components/schemas/ShopType")
     *             )
     *         )
     *     )
     * )
     */
    public function types(): JsonResponse
    {
        $types = ShopType::all();

        return ApiResponse::success(ShopTypeResource::collection($types));
    }

    /**
     * @OA\Post(
     *     path="/api/admin/shops/import",
     *     summary="가맹점 정보 Excel 파일 가져오기",
     *     description="Excel 파일을 업로드하여 가맹점 정보를 저장합니다.",
     *     tags={"Admin Shops"},
     *     @OA\RequestBody(
     *         description="Excel 파일 업로드",
     *         required=true,
     *         @OA\MediaType(
     *             mediaType="multipart/form-data",
     *             @OA\Schema(type="object",
     *                 required={"file"},
     *                 @OA\Property(property="file", type="file", description="Excel 파일", format="binary")
     *             ),
     *         ),
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="가맹점 정보 저장 성공",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="status", type="string", example="success"),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="result", type="string", example="가맹점 정보가 성공적으로 저장되었습니다."),
     *             ),
     *             @OA\Property(property="meta", type="object",
     *                 @OA\Property(property="timestamp", type="string", example="2025-01-06T12:00:30Z"),
     *                 @OA\Property(property="processing_time", type="integer", example=35)
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=400,
     *         description="유효하지 않은 파일 형식",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="status", type="string", example="fail"),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="result", type="null"),
     *                 @OA\Property(property="error", type="string", example="유효하지 않은 파일 형식입니다.")
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=500,
     *         description="서버 오류",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="status", type="string", example="fail"),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="result", type="null"),
     *                 @OA\Property(property="error", type="string", example="서버 오류가 발생했습니다.")
     *             )
     *         )
     *     )
     * )
     */
    public function import(Request $request)
    {
        try {
            // 파일 유효성 검사
            $request->validate([
                'file' => 'required|file|mimes:xlsx,csv,xls',
            ]);

            // Excel 파일 가져오기
            Excel::import(new ShopImport, $request->file('file'));
            return ApiResponse::success(null, ['message' => '가맹점 정보가 성공적으로 저장되었습니다.']);
        } catch (\Exception $e) {
            \Log::error('가맹점 정보 Excel 파일 가져오기 중 오류 발생: ' . $e->getMessage());
            return ApiResponse::error(500, '서버 오류가 발생했습니다.');
        }
    }

    /**
     * @OA\Get(
     *     path="/api/admin/shops/{id}/mission-statistics/daily",
     *     summary="가맹점 일별 미션 통계 조회",
     *     description="특정 가맹점의 일별 미션 통계를 조회합니다.",
     *     tags={"Admin Shops"},
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         description="가맹점 ID",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Parameter(
     *         name="date",
     *         in="query",
     *         description="조회할 날짜 (Y-m-d 형식, 기본값: 오늘)",
     *         required=false,
     *         @OA\Schema(type="string", format="date")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="가맹점 일별 미션 통계 조회 성공",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="status", type="string", example="success"),
     *             @OA\Property(
     *                 property="data",
     *                 type="object",
     *                 @OA\Property(property="date", type="string", format="date", example="2023-06-01"),
     *                 @OA\Property(property="contracted_visit_mission_count", type="integer", example=10),
     *                 @OA\Property(property="contracted_place_mission_count", type="integer", example=5),
     *                 @OA\Property(property="total_contracted_mission_count", type="integer", example=15),
     *                 @OA\Property(property="visit_mission_count", type="integer", example=8),
     *                 @OA\Property(property="completed_visit_mission_count", type="integer", example=6),
     *                 @OA\Property(property="place_mission_count", type="integer", example=4),
     *                 @OA\Property(property="completed_place_mission_count", type="integer", example=3),
     *                 @OA\Property(property="total_mission_count", type="integer", example=12),
     *                 @OA\Property(property="total_completed_mission_count", type="integer", example=9),
     *                 @OA\Property(property="participant_count", type="integer", example=7),
     *                 @OA\Property(property="wrong_answer_count", type="integer", example=2),
     *                 @OA\Property(property="correct_rate", type="number", format="float", example=81.82),
     *                 @OA\Property(property="visit_completion_rate", type="number", format="float", example=75),
     *                 @OA\Property(property="place_completion_rate", type="number", format="float", example=75),
     *                 @OA\Property(property="total_completion_rate", type="number", format="float", example=75)
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="가맹점을 찾을 수 없음"
     *     )
     * )
     */
    public function dailyMissionStatistics(Request $request, int $id): JsonResponse
    {
        try {
            $date = $request->input('date');
            $statistics = $this->shopService->getDailyMissionStatistic($id, $date);

            return ApiResponse::success($statistics);
        } catch (\Exception $e) {
            \Log::error('가맹점 일별 미션 통계 조회 중 오류 발생: ' . $e->getMessage());
            return ApiResponse::error(null, '가맹점 일별 미션 통계 조회 중 오류가 발생했습니다.');
        }
    }

    /**
     * @OA\Get(
     *     path="/api/admin/shops/{id}/mission-statistics/daily-list",
     *     summary="가맹점 일별 미션 통계 목록 조회",
     *     description="특정 가맹점의 일별 미션 통계 목록을 조회합니다.",
     *     tags={"Admin Shops"},
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         description="가맹점 ID",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Parameter(
     *         name="start_date",
     *         in="query",
     *         description="시작 날짜 (Y-m-d 형식, 기본값: 30일 전)",
     *         required=false,
     *         @OA\Schema(type="string", format="date")
     *     ),
     *     @OA\Parameter(
     *         name="end_date",
     *         in="query",
     *         description="종료 날짜 (Y-m-d 형식, 기본값: 오늘)",
     *         required=false,
     *         @OA\Schema(type="string", format="date")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="가맹점 일별 미션 통계 목록 조회 성공",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="status", type="string", example="success"),
     *             @OA\Property(
     *                 property="data",
     *                 type="array",
     *                 @OA\Items(
     *                     type="object",
     *                     @OA\Property(property="date", type="string", format="date", example="2023-06-01"),
     *                     @OA\Property(property="contracted_visit_mission_count", type="integer", example=10),
     *                     @OA\Property(property="contracted_place_mission_count", type="integer", example=5),
     *                     @OA\Property(property="total_contracted_mission_count", type="integer", example=15),
     *                     @OA\Property(property="visit_mission_count", type="integer", example=8),
     *                     @OA\Property(property="completed_visit_mission_count", type="integer", example=6),
     *                     @OA\Property(property="place_mission_count", type="integer", example=4),
     *                     @OA\Property(property="completed_place_mission_count", type="integer", example=3),
     *                     @OA\Property(property="total_mission_count", type="integer", example=12),
     *                     @OA\Property(property="total_completed_mission_count", type="integer", example=9),
     *                     @OA\Property(property="participant_count", type="integer", example=7),
     *                     @OA\Property(property="wrong_answer_count", type="integer", example=2),
     *                     @OA\Property(property="correct_rate", type="number", format="float", example=81.82),
     *                     @OA\Property(property="visit_completion_rate", type="number", format="float", example=75),
     *                     @OA\Property(property="place_completion_rate", type="number", format="float", example=75),
     *                     @OA\Property(property="total_completion_rate", type="number", format="float", example=75)
     *                 )
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="가맹점을 찾을 수 없음"
     *     )
     * )
     */
    public function dailyMissionStatisticsList(Request $request, int $id): JsonResponse
    {
        try {
            $startDate = $request->input('start_date');
            $endDate = $request->input('end_date');
            $statistics = $this->shopService->getDailyMissionStatisticList($id, $startDate, $endDate);

            return ApiResponse::success($statistics);
        } catch (\Exception $e) {
            \Log::error('가맹점 일별 미션 통계 목록 조회 중 오류 발생: ' . $e->getMessage());
            return ApiResponse::error(null, '가맹점 일별 미션 통계 목록 조회 중 오류가 발생했습니다.');
        }
    }

    /**
     * @OA\Get(
     *     path="/api/admin/shops/{id}/mission-statistics/total",
     *     summary="가맹점 전체 미션 통계 조회",
     *     description="특정 가맹점의 전체 미션 통계를 조회합니다.",
     *     tags={"Admin Shops"},
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         description="가맹점 ID",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="가맹점 전체 미션 통계 조회 성공",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="status", type="string", example="success"),
     *             @OA\Property(
     *                 property="data",
     *                 type="object",
     *                 @OA\Property(property="contracted_visit_mission_count", type="integer", example=100),
     *                 @OA\Property(property="contracted_place_mission_count", type="integer", example=50),
     *                 @OA\Property(property="total_contracted_mission_count", type="integer", example=150),
     *                 @OA\Property(property="visit_mission_count", type="integer", example=80),
     *                 @OA\Property(property="completed_visit_mission_count", type="integer", example=60),
     *                 @OA\Property(property="place_mission_count", type="integer", example=40),
     *                 @OA\Property(property="completed_place_mission_count", type="integer", example=30),
     *                 @OA\Property(property="total_mission_count", type="integer", example=120),
     *                 @OA\Property(property="total_completed_mission_count", type="integer", example=90),
     *                 @OA\Property(property="participant_count", type="integer", example=70),
     *                 @OA\Property(property="wrong_answer_count", type="integer", example=20),
     *                 @OA\Property(property="correct_rate", type="number", format="float", example=81.82),
     *                 @OA\Property(property="visit_completion_rate", type="number", format="float", example=75),
     *                 @OA\Property(property="place_completion_rate", type="number", format="float", example=75),
     *                 @OA\Property(property="total_completion_rate", type="number", format="float", example=75)
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="가맹점을 찾을 수 없음"
     *     )
     * )
     */
    public function totalMissionStatistics(int $id): JsonResponse
    {
        try {
            $statistics = $this->shopService->getTotalMissionStatistic($id);

            return ApiResponse::success($statistics);
        } catch (\Exception $e) {
            \Log::error('가맹점 전체 미션 통계 조회 중 오류 발생: ' . $e->getMessage());
            return ApiResponse::error(null, '가맹점 전체 미션 통계 조회 중 오류가 발생했습니다.');
        }
    }

    /**
     * @OA\Get(
     *     path="/api/admin/shops/{id}/mission-statistics/monthly",
     *     summary="가맹점 월별 미션 통계 조회",
     *     description="특정 가맹점의 월별 미션 통계를 조회합니다.",
     *     tags={"Admin Shops"},
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         description="가맹점 ID",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Parameter(
     *         name="year",
     *         in="query",
     *         description="연도 (기본값: 현재 연도)",
     *         required=false,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Parameter(
     *         name="month",
     *         in="query",
     *         description="월 (기본값: 현재 월)",
     *         required=false,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="가맹점 월별 미션 통계 조회 성공",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="status", type="string", example="success"),
     *             @OA\Property(
     *                 property="data",
     *                 type="object",
     *                 @OA\Property(property="year", type="integer", example=2023),
     *                 @OA\Property(property="month", type="integer", example=6),
     *                 @OA\Property(property="contracted_visit_mission_count", type="integer", example=100),
     *                 @OA\Property(property="contracted_place_mission_count", type="integer", example=50),
     *                 @OA\Property(property="total_contracted_mission_count", type="integer", example=150),
     *                 @OA\Property(property="visit_mission_count", type="integer", example=80),
     *                 @OA\Property(property="completed_visit_mission_count", type="integer", example=60),
     *                 @OA\Property(property="place_mission_count", type="integer", example=40),
     *                 @OA\Property(property="completed_place_mission_count", type="integer", example=30),
     *                 @OA\Property(property="total_mission_count", type="integer", example=120),
     *                 @OA\Property(property="total_completed_mission_count", type="integer", example=90),
     *                 @OA\Property(property="participant_count", type="integer", example=70),
     *                 @OA\Property(property="wrong_answer_count", type="integer", example=20),
     *                 @OA\Property(property="correct_rate", type="number", format="float", example=81.82),
     *                 @OA\Property(property="visit_completion_rate", type="number", format="float", example=75),
     *                 @OA\Property(property="place_completion_rate", type="number", format="float", example=75),
     *                 @OA\Property(property="total_completion_rate", type="number", format="float", example=75),
     *                 @OA\Property(
     *                     property="daily_stats",
     *                     type="array",
     *                     @OA\Items(
     *                         type="object",
     *                         @OA\Property(property="date", type="string", format="date", example="2023-06-01"),
     *                         @OA\Property(property="contracted_visit_mission_count", type="integer", example=10),
     *                         @OA\Property(property="contracted_place_mission_count", type="integer", example=5),
     *                         @OA\Property(property="total_contracted_mission_count", type="integer", example=15),
     *                         @OA\Property(property="visit_mission_count", type="integer", example=8),
     *                         @OA\Property(property="completed_visit_mission_count", type="integer", example=6),
     *                         @OA\Property(property="place_mission_count", type="integer", example=4),
     *                         @OA\Property(property="completed_place_mission_count", type="integer", example=3),
     *                         @OA\Property(property="total_mission_count", type="integer", example=12),
     *                         @OA\Property(property="total_completed_mission_count", type="integer", example=9),
     *                         @OA\Property(property="participant_count", type="integer", example=7),
     *                         @OA\Property(property="wrong_answer_count", type="integer", example=2),
     *                         @OA\Property(property="correct_rate", type="number", format="float", example=81.82),
     *                         @OA\Property(property="visit_completion_rate", type="number", format="float", example=75),
     *                         @OA\Property(property="place_completion_rate", type="number", format="float", example=75),
     *                         @OA\Property(property="total_completion_rate", type="number", format="float", example=75)
     *                     )
     *                 )
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="가맹점을 찾을 수 없음"
     *     )
     * )
     */
    public function monthlyMissionStatistics(Request $request, int $id): JsonResponse
    {
        try {
            $year = $request->input('year');
            $month = $request->input('month');
            $statistics = $this->shopService->getMonthlyMissionStatistic($id, $year, $month);

            return ApiResponse::success($statistics);
        } catch (\Exception $e) {
            \Log::error('가맹점 월별 미션 통계 조회 중 오류 발생: ' . $e->getMessage());
            return ApiResponse::error(null, '가맹점 월별 미션 통계 조회 중 오류가 발생했습니다.');
        }
    }
}
