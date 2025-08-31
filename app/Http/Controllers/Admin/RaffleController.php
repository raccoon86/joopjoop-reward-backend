<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Raffle\SelectWinnersRequest;
use App\Http\Requests\Admin\Raffle\StoreRaffleRequest;
use App\Http\Requests\Admin\Raffle\UpdateRaffleRequest;
use App\Http\Requests\Admin\Raffle\UpdateRaffleStatusRequest;
use App\Http\Requests\Admin\Raffle\UpdateWinnerStatusRequest;
use App\Http\Resources\Admin\Raffle\RaffleDetailResource;
use App\Http\Resources\Admin\Raffle\RaffleEntrantResource;
use App\Http\Resources\Admin\Raffle\RaffleWinnerResource;
use App\Http\Resources\Admin\Raffle\ReaffleResource;
use App\Http\Responses\ApiResponse;
use App\Services\Raffle\RaffleService;
use App\Services\Voucher\VoucherService;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class RaffleController extends Controller
{
    protected RaffleService $raffleService;
    protected VoucherService $voucherService;

    /**
     * 생성자
     *
     * @param RaffleService $raffleService
     */
    public function __construct(RaffleService $raffleService, VoucherService $voucherService)
    {
        $this->raffleService = $raffleService;
        $this->voucherService = $voucherService;
    }

    /**
     * @OA\Get(
     *     path="/api/admin/raffles",
     *     summary="응모 이벤트 목록 조회",
     *     description="모든 응모 이벤트 목록을 조회합니다.",
     *     tags={"Admin Raffle"},
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="status",
     *         in="query",
     *         description="상태 필터 (pending, active, completed, canceled)",
     *         required=false,
     *         @OA\Schema(type="string")
     *     ),
     *     @OA\Parameter(
     *         name="search",
     *         in="query",
     *         description="검색 키워드",
     *         required=false,
     *         @OA\Schema(type="string")
     *     ),
     *     @OA\Parameter(
     *         name="per_page",
     *         in="query",
     *         description="페이지당 항목 수",
     *         required=false,
     *         @OA\Schema(type="integer", default=10)
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="응모 이벤트 목록 조회 성공",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="result", type="array",
     *                     @OA\Items(
     *                         @OA\Property(property="id", type="integer"),
     *                         @OA\Property(property="episode", type="integer"),
     *                         @OA\Property(property="voucher_id", type="integer"),
     *                         @OA\Property(property="voucher_name", type="string"),
     *                         @OA\Property(property="total_winners", type="integer"),
     *                         @OA\Property(property="entry_limit_per_user", type="integer"),
     *                         @OA\Property(property="start_at", type="string", format="date-time"),
     *                         @OA\Property(property="end_at", type="string", format="date-time"),
     *                         @OA\Property(property="entry_count", type="integer"),
     *                         @OA\Property(property="unique_entrants_count", type="integer"),
     *                         @OA\Property(property="winner_count", type="integer"),
     *                         @OA\Property(property="is_active", type="boolean"),
     *                         @OA\Property(property="status", type="string"),
     *                         @OA\Property(property="remaining_time", type="integer"),
     *                         @OA\Property(property="created_at", type="string", format="date-time"),
     *                         @OA\Property(property="updated_at", type="string", format="date-time")
     *                     )
     *                 ),
     *                 @OA\Property(property="meta", type="object",
     *                     @OA\Property(property="pagination", type="object",
     *                         @OA\Property(property="current_page", type="integer", example=1),
     *                         @OA\Property(property="total_pages", type="integer", example=10),
     *                         @OA\Property(property="total_items", type="integer", example=100),
     *                         @OA\Property(property="per_page", type="integer", example=10)
     *                     ),
     *                     @OA\Property(property="timestamp", type="string", example="2025-01-06T12:00:30Z"),
     *                     @OA\Property(property="processing_time", type="integer", example=35)
     *                 )
     *             )
     *         )
     *     )
     * )
     * 모든 응모 이벤트 목록 조회 (관리자용)
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function index(Request $request): JsonResponse
    {
        try {
            $perPage = $request->input('per_page', 10);
            $page = $request->input('page', 1);
            $filters = [
                'status' => $request->input('status'),
                'search' => $request->input('search'),
            ];

            $raffles = $this->raffleService->getAllRaffles($filters, $perPage, $page);
            $meta = [
                'pagination' => [
                    'current_page' => $raffles->currentPage(),
                    'total_pages' => $raffles->lastPage(),
                    'total_items' => $raffles->total(),
                ],
            ];

            return ApiResponse::success(ReaffleResource::collection($raffles), meta: $meta);
        } catch (Exception $e) {
            return ApiResponse::error($e->getMessage(),  '응모 이벤트 목록 조회에 실패했습니다.');
        }
    }

    /**
     * @OA\Get(
     *     path="/api/admin/raffles/{id}",
     *     summary="응모 이벤트 상세 정보 조회",
     *     description="특정 응모 이벤트의 상세 정보를 조회합니다.",
     *     tags={"Admin Raffle"},
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="응모 이벤트 ID",
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="응모 이벤트 상세 정보 조회 성공",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="result", type="object",
     *                     @OA\Property(property="id", type="integer"),
     *                     @OA\Property(property="episode", type="integer"),
     *                     @OA\Property(property="voucher_id", type="integer"),
     *                     @OA\Property(property="voucher_name", type="string"),
     *                     @OA\Property(property="voucher_value", type="integer"),
     *                     @OA\Property(property="total_winners", type="integer"),
     *                     @OA\Property(property="entry_limit_per_user", type="integer"),
     *                     @OA\Property(property="start_at", type="string", format="date-time"),
     *                     @OA\Property(property="end_at", type="string", format="date-time"),
     *                     @OA\Property(property="is_active", type="boolean"),
     *                     @OA\Property(property="status", type="string"),
     *                     @OA\Property(property="remaining_time", type="integer"),
     *                     @OA\Property(property="created_at", type="string", format="date-time"),
     *                     @OA\Property(property="updated_at", type="string", format="date-time"),
     *                     @OA\Property(property="entry", type="array",
     *                         @OA\Items(
     *                             @OA\Property(property="id", type="integer"),
     *                             @OA\Property(property="user_id", type="integer"),
     *                             @OA\Property(property="nickname", type="string"),
     *                             @OA\Property(property="profile_image", type="string"),
     *                             @OA\Property(property="entries_count", type="integer"),
     *                             @OA\Property(property="status", type="string"),
     *                             @OA\Property(property="created_at", type="string", format="date-time"),
     *                             @OA\Property(property="updated_at", type="string", format="date-time")
     *                         )
     *                     ),
     *                     @OA\Property(property="winner", type="array",
     *                         @OA\Items(
     *                             @OA\Property(property="id", type="integer"),
     *                             @OA\Property(property="user_id", type="integer"),
     *                             @OA\Property(property="nickname", type="string"),
     *                             @OA\Property(property="profile_image", type="string"),
     *                             @OA\Property(property="prize_status", type="string"),
     *                             @OA\Property(property="awarded_at", type="string", format="date-time"),
     *                             @OA\Property(property="claimed_at", type="string", format="date-time"),
     *                             @OA\Property(property="prize_data", type="object"),
     *                             @OA\Property(property="created_at", type="string", format="date-time"),
     *                             @OA\Property(property="updated_at", type="string", format="date-time")
     *                         )
     *                     )
     *                 ),
     *                 @OA\Property(property="meta", type="object",
     *                     @OA\Property(property="timestamp", type="string", example="2025-01-06T12:00:30Z"),
     *                     @OA\Property(property="processing_time", type="integer", example=35)
     *                 )
     *             )
     *         )
     *     )
     * )
     * 특정 응모 이벤트 상세 정보 조회 (관리자용)
     *
     * @param int $id
     * @return JsonResponse
     */
    public function show(int $id): JsonResponse
    {
        try {
            $result = $this->raffleService->getRaffleDetails($id);

            return ApiResponse::success(new RaffleDetailResource($result));
        } catch (Exception $e) {
            return ApiResponse::error($e->getMessage(), '응모 이벤트 상세 조회에 실패했습니다.');
        }
    }

    /**
     * @OA\Post(
     *     path="/api/admin/raffles",
     *     summary="응모 이벤트 생성",
     *     description="새 응모 이벤트를 생성합니다.",
     *     tags={"Admin Raffle"},
     *     security={{"bearerAuth":{}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="episode", type="integer", example=1),
     *             @OA\Property(property="voucher_id", type="integer", example=1),
     *             @OA\Property(property="voucher_value", type="integer", example=50000),
     *             @OA\Property(property="total_winners", type="integer", example=10),
     *             @OA\Property(property="entry_limit_per_user", type="integer", example=1),
     *             @OA\Property(property="start_at", type="string", format="date-time", example="2025-01-06T12:00:30Z"),
     *             @OA\Property(property="end_at", type="string", format="date-time", example="2025-01-06T12:00:30Z"),
     *             @OA\Property(property="is_active", type="boolean", example=true),
     *             @OA\Property(property="status", type="string", example="pending"),
     *         ),
     *     ),
     *     @OA\Response(
     *         response=201,
     *         description="응모 이벤트 생성 성공",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="result", type="object",
     *                     @OA\Property(property="id", type="integer"),
     *                     @OA\Property(property="episode", type="integer"),
     *                     @OA\Property(property="voucher_id", type="integer"),
     *                     @OA\Property(property="voucher_name", type="string"),
     *                     @OA\Property(property="voucher_value", type="integer"),
     *                     @OA\Property(property="total_winners", type="integer"),
     *                     @OA\Property(property="entry_limit_per_user", type="integer"),
     *                     @OA\Property(property="start_at", type="string", format="date-time"),
     *                     @OA\Property(property="end_at", type="string", format="date-time"),
     *                     @OA\Property(property="is_active", type="boolean"),
     *                     @OA\Property(property="status", type="string"),
     *                     @OA\Property(property="remaining_time", type="integer"),
     *                     @OA\Property(property="entries", type="array",
     *                         @OA\Items(
     *                             @OA\Property(property="id", type="integer"),
     *                             @OA\Property(property="user_id", type="integer"),
     *                             @OA\Property(property="nickname", type="string"),
     *                             @OA\Property(property="profile_image", type="string"),
     *                             @OA\Property(property="entries_count", type="integer"),
     *                             @OA\Property(property="status", type="string"),
     *                             @OA\Property(property="created_at", type="string", format="date-time"),
     *                             @OA\Property(property="updated_at", type="string", format="date-time")
     *                         )
     *                     ),
     *                     @OA\Property(property="winners", type="array",
     *                         @OA\Items(
     *                             @OA\Property(property="id", type="integer"),
     *                             @OA\Property(property="user_id", type="integer"),
     *                             @OA\Property(property="nickname", type="string"),
     *                             @OA\Property(property="profile_image", type="string"),
     *                             @OA\Property(property="prize_status", type="string"),
     *                             @OA\Property(property="awarded_at", type="string", format="date-time"),
     *                             @OA\Property(property="claimed_at", type="string", format="date-time"),
     *                             @OA\Property(property="prize_data", type="object"),
     *                             @OA\Property(property="created_at", type="string", format="date-time"),
     *                             @OA\Property(property="updated_at", type="string", format="date-time")
     *                         )
     *                     )
     *                 ),
     *                 @OA\Property(property="meta", type="object",
     *                     @OA\Property(property="timestamp", type="string", example="2025-01-06T12:00:30Z"),
     *                     @OA\Property(property="processing_time", type="integer", example=35)
     *                 )
     *             )
     *         )
     *     )
     * )
     *
     * 새 응모 이벤트 생성 (관리자용)
     *
     * @param StoreRaffleRequest $request
     * @return JsonResponse
     */
    public function store(StoreRaffleRequest $request): JsonResponse
    {
        try {
            $raffle = $this->raffleService->createRaffle($request->validated());

            return ApiResponse::success(new RaffleDetailResource($raffle));
        } catch (Exception $e) {
            return ApiResponse::error($e->getMessage(), '응모 이벤트 생성에 실패했습니다.');
        }
    }

    /**
     * 응모 이벤트 수정 (관리자용)
     *
     * @OA\Post(
     *     path="/api/admin/raffles/{id}",
     *     summary="응모 이벤트 수정",
     *     description="응모 이벤트를 수정합니다.",
     *     tags={"Admin Raffle"},
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="응모 이벤트 ID",
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="episode", type="integer", example=1),
     *             @OA\Property(property="voucher_id", type="integer", example=1),
     *             @OA\Property(property="voucher_value", type="integer", example=50000),
     *             @OA\Property(property="total_winners", type="integer", example=10),
     *             @OA\Property(property="entry_limit_per_user", type="integer", example=1),
     *             @OA\Property(property="start_at", type="string", format="date-time", example="2025-01-06T12:00:30Z"),
     *             @OA\Property(property="end_at", type="string", format="date-time", example="2025-01-06T12:00:30Z"),
     *             @OA\Property(property="is_active", type="boolean", example=true),
     *             @OA\Property(property="status", type="string", example="pending"),
     *             @OA\Property(property="_method", type="string", example="PUT")
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="응모 이벤트 수정 성공",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="result", type="object",
     *                     @OA\Property(property="id", type="integer"),
     *                     @OA\Property(property="episode", type="integer"),
     *                     @OA\Property(property="voucher_id", type="integer"),
     *                     @OA\Property(property="voucher_name", type="string"),
     *                     @OA\Property(property="voucher_value", type="integer"),
     *                     @OA\Property(property="total_winners", type="integer"),
     *                     @OA\Property(property="entry_limit_per_user", type="integer"),
     *                     @OA\Property(property="start_at", type="string", format="date-time"),
     *                     @OA\Property(property="end_at", type="string", format="date-time"),
     *                     @OA\Property(property="is_active", type="boolean"),
     *                     @OA\Property(property="status", type="string"),
     *                     @OA\Property(property="remaining_time", type="integer"),
     *                     @OA\Property(property="entries", type="array",
     *                         @OA\Items(
     *                             @OA\Property(property="id", type="integer"),
     *                             @OA\Property(property="user_id", type="integer"),
     *                             @OA\Property(property="nickname", type="string"),
     *                             @OA\Property(property="profile_image", type="string"),
     *                             @OA\Property(property="entries_count", type="integer"),
     *                             @OA\Property(property="status", type="string"),
     *                             @OA\Property(property="created_at", type="string", format="date-time"),
     *                             @OA\Property(property="updated_at", type="string", format="date-time")
     *                         )
     *                     ),
     *                     @OA\Property(property="winners", type="array",
     *                         @OA\Items(
     *                             @OA\Property(property="id", type="integer"),
     *                             @OA\Property(property="user_id", type="integer"),
     *                             @OA\Property(property="nickname", type="string"),
     *                             @OA\Property(property="profile_image", type="string"),
     *                             @OA\Property(property="prize_status", type="string"),
     *                             @OA\Property(property="awarded_at", type="string", format="date-time"),
     *                             @OA\Property(property="claimed_at", type="string", format="date-time"),
     *                             @OA\Property(property="prize_data", type="object"),
     *                             @OA\Property(property="created_at", type="string", format="date-time"),
     *                             @OA\Property(property="updated_at", type="string", format="date-time")
     *                         )
     *                     )
     *                 ),
     *                 @OA\Property(property="meta", type="object",
     *                     @OA\Property(property="timestamp", type="string", example="2025-01-06T12:00:30Z"),
     *                     @OA\Property(property="processing_time", type="integer", example=35)
     *                 )
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="응모 이벤트를 찾을 수 없음",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="응모 이벤트를 찾을 수 없습니다.")
     *         )
     *     ),
     *     @OA\Response(
     *         response=500,
     *         description="서버 오류",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="응모 이벤트 수정에 실패했습니다.")
     *         )
     *     )
     * )
     *
     * @param UpdateRaffleRequest $request
     * @param int $id
     * @return JsonResponse
     */
    public function update(UpdateRaffleRequest $request, int $id): JsonResponse
    {
        try {
            $raffle = $this->raffleService->updateRaffle($id, $request->validated());

            return ApiResponse::success(new RaffleDetailResource($raffle));
        } catch (Exception $e) {
            return ApiResponse::error($e->getMessage(), '응모 이벤트 수정에 실패했습니다.');
        }
    }

    /**
     * @OA\Delete(
     *     path="/api/admin/raffles/{id}",
     *     summary="응모 이벤트 삭제",
     *     description="응모 이벤트를 삭제합니다.",
     *     tags={"Admin Raffle"},
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="응모 이벤트 ID",
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="응모 이벤트 삭제 성공",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="result", type="string", example="응모 이벤트가 성공적으로 삭제되었습니다."),
     *                 @OA\Property(property="meta", type="object",
     *                     @OA\Property(property="timestamp", type="string", example="2025-01-06T12:00:30Z"),
     *                     @OA\Property(property="processing_time", type="integer", example=35)
     *                 )
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="응모 이벤트를 찾을 수 없음",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="응모 이벤트를 찾을 수 없습니다.")
     *         )
     *     ),
     *     @OA\Response(
     *         response=500,
     *         description="서버 오류",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="응모 이벤트 삭제에 실패했습니다.")
     *         )
     *     )
     * )
     *
     * 응모 이벤트 삭제 (관리자용)
     *
     * @param int $id
     * @return JsonResponse
     */
    public function destroy(int $id): JsonResponse
    {
        try {
            $this->raffleService->deleteRaffle($id);

            return ApiResponse::success( '응모 이벤트가 성공적으로 삭제되었습니다.');
        } catch (Exception $e) {
            return ApiResponse::error($e->getMessage(), '응모 이벤트 삭제에 실패했습니다.');
        }
    }

    /**
     * 응모 이벤트 상태 변경 (관리자용)
     *
     * @param UpdateRaffleStatusRequest $request
     * @param int $id
     * @return JsonResponse
     */
    public function updateStatus(UpdateRaffleStatusRequest $request, int $id): JsonResponse
    {
        try {
            $raffle = $this->raffleService->updateRaffleStatus($id, $request->validated());

            return ApiResponse::success(new RaffleDetailResource($raffle), '응모 이벤트 상태가 성공적으로 변경되었습니다.');
        } catch (Exception $e) {
            return ApiResponse::error($e->getMessage(), '응모 이벤트 상태 변경에 실패했습니다.');
        }
    }

    /**
     * @OA\Post(
     *     path="/api/admin/raffles/{id}/winners/select",
     *     summary="당첨자 선정",
     *     description="응모 이벤트 당첨자를 선정합니다.",
     *     tags={"Admin Raffle"},
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="응모 이벤트 ID",
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="count", type="integer", example=10)
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="당첨자 선정 성공",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="result", type="string", example="당첨자 선정 성공"),
     *                 @OA\Property(property="meta", type="object",
     *                     @OA\Property(property="timestamp", type="string", example="2025-01-06T12:00:30Z"),
     *                     @OA\Property(property="processing_time", type="integer", example=35)
     *                 )
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="응모 이벤트를 찾을 수 없음",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="응모 이벤트를 찾을 수 없습니다.")
     *         )
     *     ),
     *     @OA\Response(
     *         response=500,
     *         description="서버 오류",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="당첨자 선정에 실패했습니다.")
     *         )
     *     )
     * )
     *
     * 당첨자 선정 (관리자용)
     *
     * @param SelectWinnersRequest $request
     * @param int $id
     * @return JsonResponse
     */
    public function selectWinners(SelectWinnersRequest $request, int $id): JsonResponse
    {
        try {
            $winners = $this->raffleService->selectWinners($id, $request->count);

            $this->raffleService->updateRaffleStatus($id, ['status' => 'awarded']);

            return ApiResponse::success(RaffleWinnerResource::collection($winners));
        } catch (Exception $e) {
            return ApiResponse::error($e->getMessage(), '당첨자 선정에 실패했습니다.');
        }
    }

    /**
     * 당첨자 상태 업데이트 (관리자용)
     *
     * @param UpdateWinnerStatusRequest $request
     * @param int $id
     * @param int $winnerId
     * @return JsonResponse
     */
    public function updateWinnerStatus(UpdateWinnerStatusRequest $request, int $id, int $winnerId): JsonResponse
    {
        try {
            $winner = $this->raffleService->updateWinnerStatus($id, $winnerId, $request->validated());

            return ApiResponse::success(
                new RaffleWinnerResource($winner),
                200,
                '당첨자 상태가 성공적으로 업데이트되었습니다.'
            );
        } catch (Exception $e) {
            $statusCode = $e->getCode() === 404 ? 404 : 500;
            return ApiResponse::error($e->getMessage(), $statusCode, '당첨자 상태 업데이트에 실패했습니다.');
        }
    }

    /**
     * @OA\Post(
     *     path="/api/admin/raffles/{id}/entrants",
     *     summary="응모 이벤트 참여자 목록 조회",
     *     description="응모 이벤트 참여자 목록을 조회합니다.",
     *     tags={"Admin Raffle"},
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="응모 이벤트 ID",
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Parameter(
     *         name="per_page",
     *         in="query",
     *         required=false,
     *         description="페이지당 조회 수",
     *         @OA\Schema(type="integer", default=10)
     *     ),
     *     @OA\Parameter(
     *         name="page",
     *         in="query",
     *         required=false,
     *         description="페이지 번호",
     *         @OA\Schema(type="integer", default=1)
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="응모 이벤트 참여자 목록 조회 성공",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="result", type="array",
     *                     @OA\Items(
     *                         @OA\Property(property="id", type="integer"),
     *                         @OA\Property(property="user_id", type="integer"),
     *                         @OA\Property(property="nickname", type="string"),
     *                         @OA\Property(property="entries_count", type="integer"),
     *                         @OA\Property(property="status", type="string"),
     *                         @OA\Property(property="created_at", type="string", format="date-time"),
     *                         @OA\Property(property="updated_at", type="string", format="date-time")
     *                     )
     *                 ),
     *                 @OA\Property(property="meta", type="object",
     *                     @OA\Property(property="pagination", type="object",
     *                         @OA\Property(property="current_page", type="integer", example=1),
     *                         @OA\Property(property="total_pages", type="integer", example=10),
     *                         @OA\Property(property="total_items", type="integer", example=100),
     *                         @OA\Property(property="per_page", type="integer", example=10)
     *                     ),
     *                     @OA\Property(property="timestamp", type="string", example="2025-01-06T12:00:30Z"),
     *                     @OA\Property(property="processing_time", type="integer", example=35)
     *                 )
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="응모 이벤트를 찾을 수 없음",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="응모 이벤트를 찾을 수 없습니다.")
     *         )
     *     ),
     *     @OA\Response(
     *         response=500,
     *         description="서버 오류",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="참여자 목록 조회에 실패했습니다.")
     *         )
     *     )
     * )
     * 응모 이벤트 참여자 목록 조회 (관리자용)
     *
     * @param Request $request
     * @param int $id
     * @return JsonResponse
     */
    public function getEntrants(Request $request, int $id): JsonResponse
    {
        try {
            $perPage = $request->input('per_page', 10);
            $page = $request->input('page', 1);
            $entries = $this->raffleService->getRaffleEntrants($id, $perPage, $page);

            $meta = [
                'pagination' => [
                    'current_page' => $entries->currentPage(),
                    'total_pages' => $entries->lastPage(),
                    'total_items' => $entries->total(),
                ],
            ];

            return ApiResponse::success(
                RaffleEntrantResource::collection($entries),
                200,
                '응모 이벤트 참여자 목록을 성공적으로 조회했습니다.',
                $meta
            );
        } catch (Exception $e) {
            $statusCode = $e->getCode() === 404 ? 404 : 500;
            return ApiResponse::error($e->getMessage(), $statusCode, '참여자 목록 조회에 실패했습니다.');
        }
    }

    /**
     * @OA\Get(
     *     path="/api/admin/raffles/{id}/winners",
     *     summary="응모 이벤트 당첨자 목록 조회",
     *     description="응모 이벤트 당첨자 목록을 조회합니다.",
     *     tags={"Admin Raffle"},
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="응모 이벤트 ID",
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Parameter(
     *         name="per_page",
     *         in="query",
     *         required=false,
     *         description="페이지당 조회 수",
     *         @OA\Schema(type="integer", default=10)
     *     ),
     *     @OA\Parameter(
     *         name="page",
     *         in="query",
     *         required=false,
     *         description="페이지 번호",
     *         @OA\Schema(type="integer", default=1)
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="응모 이벤트 당첨자 목록 조회 성공",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="result", type="array",
     *                     @OA\Items(
     *                         @OA\Property(property="id", type="integer"),
     *                         @OA\Property(property="user_id", type="integer"),
     *                         @OA\Property(property="nickname", type="string"),
     *                         @OA\Property(property="profile_image", type="string"),
     *                         @OA\Property(property="entries_count", type="integer"),
     *                         @OA\Property(property="status", type="string"),
     *                         @OA\Property(property="created_at", type="string", format="date-time"),
     *                         @OA\Property(property="updated_at", type="string", format="date-time")
     *                     )
     *                 ),
     *                 @OA\Property(property="meta", type="object",
     *                     @OA\Property(property="pagination", type="object",
     *                         @OA\Property(property="current_page", type="integer", example=1),
     *                         @OA\Property(property="total_pages", type="integer", example=10),
     *                         @OA\Property(property="total_items", type="integer", example=100),
     *                         @OA\Property(property="per_page", type="integer", example=10)
     *                     ),
     *                     @OA\Property(property="timestamp", type="string", example="2025-01-06T12:00:30Z"),
     *                     @OA\Property(property="processing_time", type="integer", example=35)
     *                 )
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="응모 이벤트를 찾을 수 없음",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="응모 이벤트를 찾을 수 없습니다.")
     *         )
     *     ),
     *     @OA\Response(
     *         response=500,
     *         description="서버 오류",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="당첨자 목록 조회에 실패했습니다.")
     *         )
     *     )
     * )
     * 응모 이벤트 당첨자 목록 조회 (관리자용)
     *
     * @param Request $request
     * @param int $id
     * @return JsonResponse
     */
    public function getWinners(Request $request, int $id): JsonResponse
    {
        try {
            $perPage = $request->input('per_page', 10);
            $page = $request->input('page', 1);
            $winners = $this->raffleService->getRaffleWinners($id, $perPage, $page);

            $meta = [
                'pagination' => [
                    'current_page' => $winners->currentPage(),
                    'total_pages' => $winners->lastPage(),
                    'total_items' => $winners->total(),
                ],
            ];

            return ApiResponse::success(
                RaffleWinnerResource::collection($winners),
                200,
                '응모 이벤트 당첨자 목록을 성공적으로 조회했습니다.',
                $meta
            );
        } catch (Exception $e) {
            $statusCode = $e->getCode() === 404 ? 404 : 500;
            return ApiResponse::error($e->getMessage(), $statusCode, '당첨자 목록 조회에 실패했습니다.');
        }
    }
}
