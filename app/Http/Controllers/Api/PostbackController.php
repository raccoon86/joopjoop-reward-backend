<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\PostbackRequest;
use App\Repositories\UserRepository;
use App\Services\Currency\CurrencyLogService;
use App\Services\Raffle\TicketService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;

class PostbackController extends Controller
{

    protected UserRepository $userRepository;
    protected CurrencyLogService $currencyLogService;
    protected TicketService $ticketService;
    public function __construct(
        UserRepository $userRepository,
        CurrencyLogService $currencyLogService,
        TicketService $ticketService
    )
    {
        $this->userRepository = $userRepository;
        $this->currencyLogService = $currencyLogService;
        $this->ticketService = $ticketService;
    }

    /**
     *
     * @OA\Post(
     *     path="/api/moto/postback",
     *     summary="Postback API",
     *     description="파트너사에서 사용자 액션 완료 시 호출되는 webhook",
     *     tags={"Postback"},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="pubKey", type="string", example="test"),
     *             @OA\Property(property="userId", type="string", example="1234567890"),
     *             @OA\Property(property="reward", type="integer", example=100),
     *             @OA\Property(property="userReward", type="integer", example=50),
     *             @OA\Property(property="transactionId", type="string", example="1234567890"),
     *             @OA\Property(property="campaignTitle", type="string", example="캠페인 제목")
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="성공",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="status", type="string", example="success"),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="result", type="object",
     *                     @OA\Property(property="transactionId", type="string", example="1234567890"),
     *                     @OA\Property(property="processedAt", type="string", format="date-time", example="2024-01-01T00:00:00Z"),
     *                     @OA\Property(property="rewardGranted", type="integer", example=50)
     *                 ),
     *                 @OA\Property(property="meta", type="object",
     *                     @OA\Property(property="timestamp", type="string", format="date-time"),
     *                     @OA\Property(property="processing_time", type="number", format="float")
     *                 )
     *             )
     *         )
     *     )
     * )
     *
     * Postback API 엔드포인트
     * 파트너사에서 사용자 액션 완료 시 호출되는 webhook
     *
     * @param PostbackRequest $request
     * @return JsonResponse
     */
    public function handlePostback(PostbackRequest $request): JsonResponse
    {
        try {
            $validatedData = $request->validated();

            // 요청 로깅
            Log::info('Postback received', [
                'pubKey' => $validatedData['pubKey'],
                'userId' => $validatedData['userId'],
                'reward' => $validatedData['reward'],
                'userReward' => $validatedData['userReward'],
                'transactionId' => $validatedData['transactionId'],
                'campaignTitle' => $validatedData['campaignTitle'],
                'ip' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'timestamp' => now()->toISOString()
            ]);

            // 1. pubKey 검증
            if (!$this->validatePubKey($validatedData['pubKey'])) {
                Log::warning('Invalid pubKey provided', [
                    'pubKey' => $validatedData['pubKey'],
                    'transactionId' => $validatedData['transactionId']
                ]);

                return response()->json([
                    'result' => -1,
                    'message' => 'Invalid pubKey'
                ], 401);
            }

            // 2. 사용자 존재 여부 확인
            if (!$this->validateUser($validatedData['userId'])) {
                Log::warning('User not found', [
                    'userId' => $validatedData['userId'],
                    'transactionId' => $validatedData['transactionId']
                ]);

                return response()->json([
                    'result' => -1,
                    'message' => 'User not found'
                ], 404);
            }

            // 3. 리워드 지급 처리
            $rewardResult = $this->processReward($validatedData);

            if (!$rewardResult['success']) {
                return response()->json([
                    'result' => -1,
                    'message' => 'Failed to process reward'
                ], 500);
            }

            // 5. 트랜잭션 기록 저장
            $this->saveTransaction($validatedData);

            // 성공 응답
            Log::info('Postback processed successfully', [
                'transactionId' => $validatedData['transactionId'],
                'userId' => $validatedData['userId'],
                'userReward' => $validatedData['userReward']
            ]);

            $result = [
                'transactionId' => $validatedData['transactionId'],
                'processedAt' => now()->toISOString(),
                'rewardGranted' => $validatedData['userReward']
            ];

            return response()->json([
                'result' => 0,
                'data' => 'success'
            ], 200);

        } catch (\Exception $e) {

            return response()->json([
                'result' => -1,
                'message' => 'Internal server error'
            ], 500);
        }
    }

    /**
     * pubKey 유효성 검증
     *
     * @param string $pubKey
     * @return bool
     */
    private function validatePubKey(string $pubKey): bool
    {
        $pubKey2 = env('MOTO_APP_KEY');
        return $pubKey === $pubKey2;
    }

    /**
     * 사용자 유효성 검증
     *
     * @param string $userId
     * @return bool
     */
    private function validateUser(string $userId): bool
    {
        $user = $this->userRepository->find((int)$userId);
        if (!$user) {
            return false;
        }
        return true;
    }

    /**
     * 리워드 지급 처리
     *
     * @param array $data
     * @return array
     */
    private function processReward(array $data): array
    {
        try {
            // TODO: 실제 구현 시 사용자에게 userReward만큼 포인트/티켓 지급
            // 예시:
            // $user = User::where('id', $data['userId'])->first();
            // $user->addPoints($data['userReward']);
            // 또는 TicketController의 메서드 활용

            return [
                'success' => true,
                'rewardGranted' => $data['userReward']
            ];
        } catch (\Exception $e) {
            return [
                'success' => false,
                'error' => $e->getMessage()
            ];
        }
    }

    /**
     * 트랜잭션 기록 저장
     *
     * @param array $data
     * @return void
     */
    private function saveTransaction(array $data): void
    {
        Log::info('Transaction saved', [
            'data' => $data
        ]);

        $user = $this->userRepository->find((int)$data['userId']);

        $user->currency->increment('points', (int)$data['userReward']);

        $this->ticketService->awardTickets(
            $user->id,
            1,
            '응모권 1개 지급',
        );

        $this->currencyLogService->createCurrencyLog(
            $user->id,
            'earn',
            (int)$data['userReward'],
            (int)$user->currency->points,
            '모또 미션 완료 보상 지급'
        );
    }
}
