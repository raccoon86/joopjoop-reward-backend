<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\Notification\NotificationResource;
use App\Http\Resources\Api\Ranking\RankingResource;
use App\Http\Responses\ApiResponse;
use App\Repositories\Goal\GoalRepository;
use App\Services\Currency\CurrencyService;
use App\Services\Goal\GoalService;
use App\Services\Notification\NotificationService;
use App\Services\Ranking\RankingService;
use App\Services\Voucher\VoucherService;
use Illuminate\Http\JsonResponse;

class MainController extends Controller
{
    protected CurrencyService $currencyService;
    protected GoalService $goalService;
    protected VoucherService $voucherService;
    protected RankingService $rankingService;
    protected GoalRepository $goalRepository;
    protected NotificationService $notificationService;
    public function __construct(
        CurrencyService $currencyService,
        GoalService $goalService,
        VoucherService $voucherService,
        RankingService $rankingService,
        GoalRepository $goalRepository,
        NotificationService $notificationService
    ) {
        $this->currencyService = $currencyService;
        $this->goalService = $goalService;
        $this->voucherService = $voucherService;
        $this->rankingService = $rankingService;
        $this->goalRepository = $goalRepository;
        $this->notificationService = $notificationService;
    }

    /**
     * @OA\Get(
     *     path="/api/main",
     *     summary="메인 페이지 데이터 조회",
     *     tags={"Main"},
     *     security={{"bearerAuth":{}}},
     *     @OA\Response(
     *         response=200,
     *         description="메인 페이지 데이터 조회 성공",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="success"),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="result", type="object",
     *                     @OA\Property(property="notification", type="array",
     *                         @OA\Items(
     *                             @OA\Property(property="id", type="integer", example=1),
     *                             @OA\Property(property="notification_type_id", type="integer", example=1),
     *                             @OA\Property(property="notification_type_name", type="string", example="알림 타입 이름"),
     *                             @OA\Property(property="notification_type_color", type="string", example="#000000"),
     *                             @OA\Property(property="thumbnail", type="string", example="알림 썸네일 이미지 경로"),
     *                             @OA\Property(property="title", type="string", example="알림 제목"),
     *                             @OA\Property(property="date", type="string", example="2025-01-01"),
     *                             @OA\Property(property="start_date", type="date", example="2025-01-01"),
     *                             @OA\Property(property="end_date", type="date", example="2025-01-01"),
     *                         ),
     *                     ),
     *                     @OA\Property(property="user_points", type="integer", example=10000),
     *                     @OA\Property(property="goal", type="object",
     *                         @OA\Property(property="id", type="integer", example=1),
     *                         @OA\Property(property="voucher_id", type="integer", example=1),
     *                         @OA\Property(property="voucher_name", type="string", example="이마트 모바일 상품권 5000원"),
     *                         @OA\Property(property="voucher_image", type="string", example="https://example.com/voucher.jpg"),
     *                         @OA\Property(property="target_points", type="integer", example=5000),
     *                     ),
     *                     @OA\Property(property="goal_percentage", type="integer", example=50),
     *                     @OA\Property(property="vouchers", type="array",
     *                         @OA\Items(
     *                             @OA\Property(property="id", type="integer", example=1),
     *                             @OA\Property(property="name", type="string", example="이마트 모바일 상품권 5000원"),
     *                             @OA\Property(property="value", type="integer", example=5000),
     *                             @OA\Property(property="is_active", type="boolean", example=true)
     *                         ),
     *                     ),
     *                     @OA\Property(property="rankings", type="array",
     *                         @OA\Items(
     *                             @OA\Property(property="rank", type="integer", example=1),
     *                             @OA\Property(property="user_id", type="integer", example=1),
     *                             @OA\Property(property="nickname", type="string", example="길동이"),
     *                             @OA\Property(property="profile", type="string", example="프로필 이미지"),
     *                             @OA\Property(property="total_points", type="integer", example=100)
     *                         ),
     *                     ),
     *                 ),
     *             ),
     *         ),
     *     ),
     *     @OA\Response(response=500, description="서버 오류")
     * )
     */
    public function index(): JsonResponse
    {
        // OptionalAuth 미들웨어에서 설정한 유저 정보 가져오기
        $user = request()->attributes->get('user');

        // 유저 데이터가 null일 경우 기본값 설정
        $userPoints = $user ? ($user->currency->points ?? 0) : 0;

        // 상품권 정보 4개
        $vouchers = $this->voucherService->getActiveVouchers(4);

        $rankings = $this->rankingService->getTopRankings(3, 1);

        // 랭킹 데이터에서 nickname과 순위를 포함하여 반환
        $rankings = $rankings->map(function ($ranking, $key) {
            // 현재 페이지와 페이지당 항목 수를 기반으로 순위 계산
            $ranking->rank = $key + 1;
            return RankingResource::make($ranking);
        });

        $notification = $this->notificationService->getAllNotifications(10, 1);
        $notification = $notification->map(function ($notification) {
            return NotificationResource::make($notification);
        });

        $result = [
            'notification' => $notification,
            'user_points' => $userPoints,
            'goal' => $resultGoal['goal'] ?? null,
            'goal_percentage' => $resultGoal['goal_percentage'] ?? 0,
            'vouchers' => $vouchers,
            'rankings' => $rankings,
        ];

        return ApiResponse::success($result);
    }
}
