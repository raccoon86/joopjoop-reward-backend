<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use App\Models\Invitation;
use App\Models\InvitationPoint;
use App\Models\User;
use App\Services\Invitation\InvitationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class InvitationController extends Controller
{
    protected $invitationService;

    public function __construct(InvitationService $invitationService)
    {
        $this->invitationService = $invitationService;
    }

    /**
     * @OA\Get(
     *     path="/api/invitations",
     *     summary="초대 목록 조회",
     *     tags={"Invitation"},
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
     *         description="페이지당 아이템 수",
     *         required=false,
     *         @OA\Schema(type="integer", default=15)
     *     ),
     *     @OA\Parameter(
     *         name="user_id",
     *         in="query",
     *         description="사용자 ID",
     *         required=false,
     *         @OA\Schema(type="integer", default=1)
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="초대 목록 조회 성공",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="success"),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="result", type="object",
     *                     @OA\Property(property="total_points", type="integer", example=1000),
     *                     @OA\Property(property="invitations", type="array",
     *                         @OA\Items(
     *                             @OA\Property(property="id", type="integer", example=1),
     *                             @OA\Property(property="invited_user", type="object",
     *                                 @OA\Property(property="id", type="integer", example=2),
     *                                 @OA\Property(property="name", type="string", example="사용자01"),
     *                                 @OA\Property(property="email", type="string", example="user01@example.com"),
     *                                 @OA\Property(property="profile_photo_url", type="string", example="https://example.com/profile.jpg")
     *                             ),
     *                             @OA\Property(property="total_points", type="integer", example=500),
     *                             @OA\Property(property="created_at", type="string", example="2025-01-06 12:00:30"),
     *                             @OA\Property(property="updated_at", type="string", example="2025-01-06 12:00:30")
     *                         )
     *                     )
     *                 ),
     *                 @OA\Property(property="meta", type="object",
     *                     @OA\Property(property="timestamp", type="string", example="2025-01-06T12:00:30Z"),
     *                     @OA\Property(property="processing_time", type="integer", example=35),
     *                     @OA\Property(property="pagination", type="object",
     *                         @OA\Property(property="current_page", type="integer", example=1),
     *                         @OA\Property(property="total_pages", type="integer", example=7),
     *                         @OA\Property(property="total_items", type="integer", example=100),
     *                         @OA\Property(property="per_page", type="integer", example=15)
     *                     )
     *                 )
     *             )
     *         )
     *     )
     * )
     */
    public function list(Request $request): JsonResponse
    {
        $user = Auth::user();
        $page = $request->input('page', 1);
        $perPage = $request->input('per_page', 15);
        $userId = $request->input('user_id', $user->id);

        if ($userId) {
            $user = User::find($userId);
        }

        // invitations 테이블 기준으로 초대 정보 조회
        $invitations = DB::table('invitations')
            ->select(
                'invitations.id',
                'invitations.invited_user_id',
                'invitations.created_at',
                'invitations.updated_at'
            )
            ->where('invitations.user_id', $user->id)
            ->get();

        $invitedUserIds = collect($invitations)->pluck('invited_user_id')->toArray();

        // 초대된 사용자 정보 조회
        $invitedUsers = [];
        if (!empty($invitedUserIds)) {
            $invitedUsers = DB::table('users')
                ->whereIn('id', $invitedUserIds)
                ->select('id', 'name', 'email', 'profile_photo_url')
                ->get()
                ->keyBy('id')
                ->toArray();
        }

        // 각 초대에 대한 포인트 정보 조회
        $invitationPointsMap = [];
        $invitationIds = collect($invitations)->pluck('id')->toArray();
        if (!empty($invitationIds)) {
            $pointsData = DB::table('invitation_points')
                ->select(
                    'invitation_points.invitation_id',
                    'invitation_points.invited_user_id',
                    DB::raw('SUM(CASE WHEN mission_id IS NULL THEN points ELSE 0 END) as invitation_points_sum'),
                    DB::raw('SUM(CASE WHEN mission_id IS NOT NULL THEN points ELSE 0 END) as mission_points_sum')
                )
                ->whereIn('invitation_points.invitation_id', $invitationIds)
                ->groupBy('invitation_points.invitation_id', 'invitation_points.invited_user_id')
                ->get();

            foreach ($pointsData as $point) {
                $invitationPointsMap[$point->invitation_id] = [
                    'invitation_points_sum' => $point->invitation_points_sum,
                    'mission_points_sum' => $point->mission_points_sum,
                    'total_calculated_points' => ($point->mission_points_sum / 110) + $point->invitation_points_sum
                ];
            }
        }

        // 사용자의 총 포인트 계산
        $missionPoints = InvitationPoint::where('user_id', $user->id)->whereNotNull('mission_id')->sum('points');
        $invitationBasicPoints = InvitationPoint::where('user_id', $user->id)->whereNull('mission_id')->sum('points');
        $totalPoints = $missionPoints / 110 + $invitationBasicPoints;

        // 결과 매핑 및 정렬
        $mappedInvitations = collect($invitations)->map(function ($invitation) use ($invitedUsers, $invitationPointsMap) {
            $invitedUser = $invitedUsers[$invitation->invited_user_id] ?? null;
            $pointInfo = $invitationPointsMap[$invitation->id] ?? ['total_calculated_points' => 0];

            return [
                'id' => $invitation->id,
                'invited_user' => $invitedUser ? [
                    'id' => $invitedUser->id,
                    'name' => $invitedUser->name,
                    'email' => $invitedUser->email,
                    'profile_photo_url' => $invitedUser->profile_photo_url,
                ] : null,
                'total_points' => (int)($pointInfo['total_calculated_points'] ?? 0),
                'created_at' => $invitation->created_at,
                'updated_at' => $invitation->updated_at,
            ];
        })->sortByDesc('total_points')->values();

        // 페이지네이션 적용
        $page = max(1, $page);
        $offset = ($page - 1) * $perPage;
        $paginatedItems = $mappedInvitations->slice($offset, $perPage)->values();
        $total = $mappedInvitations->count();

        $meta['pagination'] = [
            'current_page' => (int) $page,
            'total_pages' => (int) ceil($total / $perPage),
            'total_items' => (int) $total,
            'per_page' => (int) $perPage,
        ];

        return ApiResponse::success([
            'total_points' => (int)$totalPoints,
            'invitations' => $paginatedItems,
        ], $meta);
    }

    /**
     * 초대를 통해 획득한 총 포인트를 조회합니다.
     *
     * @return JsonResponse
     */
    public function totalPoints(): JsonResponse
    {
        $user = Auth::user();

        $totalPoints = Invitation::where('user_id', $user->id)
            ->join('invitation_points', 'invitations.id', '=', 'invitation_points.invitation_id')
            ->sum('invitation_points.points');

        return response()->json([
            'status' => 'success',
            'message' => '초대 포인트가 성공적으로 조회되었습니다.',
            'data' => [
                'total_points' => $totalPoints,
            ]
        ]);
    }
}
