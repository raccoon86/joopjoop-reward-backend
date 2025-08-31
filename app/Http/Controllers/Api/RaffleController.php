<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\Raffle\RaffleResource;
use App\Http\Responses\ApiResponse;
use App\Services\Raffle\RaffleService;
use App\Services\UserService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class RaffleController extends Controller
{
    protected RaffleService $raffleService;
    protected UserService $userService;

    /**
     * 생성자
     *
     * @param RaffleService $raffleService
     * @param UserService $userService
     */
    public function __construct(RaffleService $raffleService, UserService $userService)
    {
        $this->raffleService = $raffleService;
        $this->userService = $userService;
    }

    /**
     * @OA\Get(
     *     path="/api/raffles/init",
     *     summary="현재 응모 이벤트 조회",
     *     tags={"Raffle"},
     *     security={{"bearerAuth":{}}},
     *     @OA\Response(
     *         response=200,
     *         description="현재 응모 이벤트 조회 성공",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="success", type="boolean"),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="result", type="object",
     *                     @OA\Property(property="episode", type="integer"),
     *                     @OA\Property(property="voucher_name", type="string"),
     *                     @OA\Property(property="voucher_image", type="string"),
     *                     @OA\Property(property="voucher_value", type="integer"),
     *                     @OA\Property(property="total_winners", type="integer"),
     *                     @OA\Property(property="remaining_time", type="integer"),
     *                     @OA\Property(property="total_entries", type="integer"),
     *                     @OA\Property(property="user_entry", type="integer"),
     *                     @OA\Property(property="user_tickets", type="integer"),
     *                     @OA\Property(property="is_active", type="boolean"),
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
     * 현재 응모 이벤트 조회
     * @param Request $request
     * @return JsonResponse
     */
    public function init(): JsonResponse
    {
        try {
            // 필터 설정
            // 응모 이벤트 조회
            $raffle = $this->raffleService->getRaffleActiveByToDay();

            if (!$raffle) {
                return ApiResponse::fail(
                    '현재 진행 중인 응모 이벤트가 없습니다.',
                    '응모 이벤트 조회 실패'
                );
            }

            // 사용자 로그인 여부 확인
            $user = request()->attributes->get('user');
            $totalEntries = $this->raffleService->getTotalEntries($raffle->id);
            $raffle->total_entries = $totalEntries;

            if ($user) {
                // 로그인한 경우 사용자의 응모 정보 추가
                $userId = $user->id;
                // 사용자의 해당 이벤트 응모 정보 조회
                $userEntry = $this->raffleService->getUserRaffleEntry($userId, $raffle->id);
                $raffle->user_entry = $userEntry ? $userEntry->entries_count : 0;
                // 사용자의 응모권 정보 조회
                $raffle->user_tickets = $this->userService->getUserTickets($userId);
            } else {
                // 로그인하지 않은 경우 기본값 설정
                $raffle->user_entry = 0;
                $raffle->user_tickets = 0;
            }

            // 리소스로 변환하여 반환
            return ApiResponse::success(new RaffleResource($raffle));
        } catch (\Exception $e) {
            return ApiResponse::fail(
                $e->getMessage(),
                '현재 응모 이벤트 조회 실패'
            );
        }
    }

    /**
     * 응모 이벤트 상세 조회
     *
     * - 당첨 상품권 이미지
     * - 당첨 상품권 이름
     * - 당첨 상품권 금액
     * - 최대 당첨자 수
     * - 남은 시간 (초)
     * - 전체 응모 현황
     * - 나의 응모 현황 (로그인 시)
     * - 보유 응모권 (로그인 시)
     *
     * @param int $id
     * @return JsonResponse
     */
    public function show(int $id): JsonResponse
    {
        try {
            // 응모 이벤트 상세 정보 조회
            $raffle = $this->raffleService->getRaffleDetails($id);

            // 사용자 로그인 여부 확인
            $userId = auth()->check() ? auth()->id() : null;

            if ($userId) {
                // 사용자의 해당 이벤트 응모 정보 조회
                $userEntry = $this->raffleService->getUserRaffleEntry($userId, $id);
                $raffle->user_entry = $userEntry;

                // 사용자의 응모권 정보 조회 (필요시 구현)
                $raffle->user_tickets = $this->userService->getUserTickets($userId);
            }

            // 리소스로 변환하여 반환
            return response()->json([
                'success' => true,
                'data' => new RaffleResource($raffle)
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 404);
        }
    }

    /**
     * @OA\Post(
     *     path="/api/raffles/{id}/enter",
     *     summary="응모 이벤트에 응모하기",
     *     tags={"Raffle"},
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
     *             @OA\Property(property="tickets", type="integer", example=1),
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="응모 이벤트에 응모하기 성공",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="success", type="boolean"),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="result", type="string", example="응모 이벤트에 응모하기 성공"),
     *                 @OA\Property(property="meta", type="object",
     *                     @OA\Property(property="timestamp", type="string", example="2025-01-06T12:00:30Z"),
     *                     @OA\Property(property="processing_time", type="integer", example=35)
     *                 )
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=401,
     *         description="응모 이벤트에 응모하기 실패",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="success", type="boolean"),
     *             @OA\Property(property="message", type="string", example="응모 이벤트에 응모하기 실패")
     *         )
     *     ),
     *     @OA\Response(
     *         response=400,
     *         description="응모 이벤트에 응모하기 실패",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="success", type="boolean"),
     *             @OA\Property(property="message", type="string", example="응모 이벤트에 응모하기 실패")
     *         )
     *     )
     * )
     *
     * 응모 이벤트에 응모하기
     *
     * @param Request $request
     * @param int $id
     * @return JsonResponse
     */
    public function enter(Request $request, int $id): JsonResponse
    {
        try {
            // 로그인 확인
            if (!auth()->check()) {
                return ApiResponse::fail('로그인이 필요한 서비스입니다.', '응모 이벤트에 응모하기 실패');
            }

            $userId = auth()->id();
            $tickets = $request->input('tickets');

            if($tickets > 0) {
                // 응모하기
                $result = $this->raffleService->enterRaffle($userId, $id, $tickets);
            } else {
               return ApiResponse::fail('응모권이 부족합니다.', '응모 이벤트에 응모하기 실패');
            }

            return ApiResponse::success(
                $result['message']
            );

        } catch (\Exception $e) {
            return ApiResponse::fail(
                $e->getMessage(),
                '응모 이벤트에 응모하기 실패'
            );
        }
    }
}
