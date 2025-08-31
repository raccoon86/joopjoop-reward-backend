<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use App\Services\Raffle\TicketService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * @OA\Tag(
 *     name="Ticket",
 *     description="응모권 관련 API"
 * )
 */
class TicketController extends Controller
{
    protected TicketService $ticketService;

    public function __construct(TicketService $ticketService)
    {
        $this->ticketService = $ticketService;
    }

    /**
     * @OA\Post(
     *     path="/api/tickets/award/one",
     *     summary="1개 응모권 지급",
     *     description="사용자에게 1개의 응모권을 지급합니다.",
     *     tags={"Ticket"},
     *     security={{"bearerAuth":{}}},
     *     @OA\Response(
     *         response=200,
     *         description="응모권 지급 성공",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="message", type="string", example="1개의 응모권이 지급되었습니다.")
     *             ),
     *             @OA\Property(property="meta", type="object",
     *                 @OA\Property(property="timestamp", type="string", example="2025-01-06T12:00:30Z"),
     *                 @OA\Property(property="processing_time", type="integer", example=35)
     *             )
     *         )
     *     ),
     *     @OA\Response(response=401, description="인증 실패"),
     *     @OA\Response(response=500, description="서버 오류")
     * )
     *
     * 1개 응모권 지급
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function awardOneTicket(Request $request): JsonResponse
    {
        try {
            $user = $request->user();
            $result = $this->ticketService->awardTickets(
                $user->id,
                1,
                '응모권 1개 지급',
            );

            return ApiResponse::success($result['message']);
        } catch (\Exception $e) {
            return ApiResponse::error($e->getMessage());
        }
    }

    /**
     * @OA\Post(
     *     path="/api/tickets/award/five",
     *     summary="5개 응모권 지급",
     *     description="사용자에게 5개의 응모권을 지급합니다.",
     *     tags={"Ticket"},
     *     security={{"bearerAuth":{}}},
     *     @OA\Response(
     *         response=200,
     *         description="응모권 지급 성공",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="status", type="string", example="success"),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="result", type="string", example="5개의 응모권이 지급되었습니다."),
     *                 @OA\Property(property="meta", type="object",
     *                     @OA\Property(property="timestamp", type="string", example="2025-01-06T12:00:30Z"),
     *                     @OA\Property(property="processing_time", type="integer", example=35)
     *                 )
     *             )
     *         )
     *     ),
     *     @OA\Response(response=401, description="인증 실패"),
     *     @OA\Response(response=500, description="서버 오류")
     * )
     *
     * 5개 응모권 지급
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function awardFiveTickets(Request $request): JsonResponse
    {
        try {
            $user = $request->user();
            $result = $this->ticketService->awardTickets(
                $user->id,
                5,
                '응모권 5개 지급',
            );

            return ApiResponse::success($result['message']);
        } catch (\Exception $e) {
            return ApiResponse::error($e->getMessage());
        }
    }

    /**
     * @OA\Post(
     *     path="/api/tickets/award/ten",
     *     summary="10개 응모권 지급",
     *     description="사용자에게 10개의 응모권을 지급합니다.",
     *     tags={"Ticket"},
     *     security={{"bearerAuth":{}}},
     *     @OA\Response(
     *         response=200,
     *         description="응모권 지급 성공",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="status", type="string", example="success"),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="result", type="string", example="10개의 응모권이 지급되었습니다."),
     *                 @OA\Property(property="meta", type="object",
     *                     @OA\Property(property="timestamp", type="string", example="2025-01-06T12:00:30Z"),
     *                     @OA\Property(property="processing_time", type="integer", example=35)
     *                 )
     *             )
     *         )
     *     ),
     *     @OA\Response(response=401, description="인증 실패"),
     *     @OA\Response(response=500, description="서버 오류")
     * )
     *
     * 10개 응모권 지급
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function awardTenTickets(Request $request): JsonResponse
    {
        try {
            $user = $request->user();
            $result = $this->ticketService->awardTickets(
                $user->id,
                10,
                '응모권 10개 지급',
            );

            return ApiResponse::success($result['message']);
        } catch (\Exception $e) {
            return ApiResponse::error($e->getMessage());
        }
    }

    /**
     * @OA\Post(
     *     path="/api/tickets/award/custom",
     *     summary="사용자 지정 개수 응모권 지급",
     *     description="사용자에게 지정한 개수의 응모권을 지급합니다.",
     *     tags={"Ticket"},
     *     security={{"bearerAuth":{}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"amount"},
     *             @OA\Property(property="amount", type="integer", example=3, description="지급할 응모권 개수 (1-100)"),
     *             @OA\Property(property="reason", type="string", example="이벤트 보상", description="응모권 지급 이유 (선택)")
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="응모권 지급 성공",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="status", type="string", example="success"),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="user_id", type="integer", example=1),
     *                 @OA\Property(property="amount", type="integer", example=3),
     *                 @OA\Property(property="reason", type="string", example="이벤트 보상"),
     *                 @OA\Property(property="total_tickets", type="integer", example=8),
     *                 @OA\Property(property="message", type="string", example="3개의 응모권이 지급되었습니다.")
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=400,
     *         description="잘못된 요청",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="status", type="string", example="error"),
     *             @OA\Property(property="message", type="string", example="응모권은 1개 이상 100개 이하로 지급 가능합니다.")
     *         )
     *     ),
     *     @OA\Response(response=401, description="인증 실패"),
     *     @OA\Response(response=500, description="서버 오류")
     * )
     *
     * 사용자 지정 개수 응모권 지급
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function awardCustomTickets(Request $request): JsonResponse
    {
        try {
            $validated = $request->validate([
                'amount' => 'required|integer|min:1|max:100',
                'reason' => 'nullable|string|max:100',
            ]);

            $amount = $validated['amount'];
            $reason = $validated['reason'] ?? '사용자 지정 응모권 지급';

            $user = $request->user();
            $result = $this->ticketService->awardTickets(
                $user->id,
                $amount,
                $reason,
            );

            return ApiResponse::success($result['message']);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return ApiResponse::error($e->getMessage());
        } catch (\Exception $e) {
            return ApiResponse::error($e->getMessage());
        }
    }
}
