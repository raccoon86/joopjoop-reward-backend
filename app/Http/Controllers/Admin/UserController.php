<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\User\UserFilterRequest;
use App\Http\Requests\Admin\User\UserUpdateRequest;
use App\Http\Resources\Admin\User\UserDetailResource;
use App\Http\Resources\Admin\User\UserResource;
use App\Http\Responses\ApiResponse;
use App\Services\User\UserService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;

/**
 * 어드민 유저 관리 컨트롤러
 */
class UserController extends Controller
{
    /**
     * 유저 서비스 인스턴스
     *
     * @var UserService
     */
    protected UserService $userService;

    /**
     * 생성자
     *
     * @param UserService $userService
     */
    public function __construct(UserService $userService)
    {
        $this->userService = $userService;
    }

    /**
     * @OA\Get(
     *     path="/api/admin/users",
     *     summary="사용자 목록 조회",
     *     tags={"Admin Users"},
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="page",
     *         in="query",
     *         required=false,
     *         @OA\Schema(type="integer", default=1)
     *     ),
     *     @OA\Parameter(
     *         name="per_page",
     *         in="query",
     *         required=false,
     *         @OA\Schema(type="integer", default=15)
     *     ),
     *     @OA\Parameter(
     *         name="search",
     *         in="query",
     *         required=false,
     *         @OA\Schema(type="string", default="")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="성공",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="success"),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="result", type="array",
     *                     @OA\Items(
     *                         @OA\Property(property="id", type="integer", example=1),
     *                         @OA\Property(property="name", type="string", example="홍길동"),
     *                         @OA\Property(property="nickname", type="string", example="닉네임"),
     *                         @OA\Property(property="email", type="string", example="test@example.com"),
     *                         @OA\Property(property="phone_number", type="string", example="01011111133"),
     *                         @OA\Property(property="gender", type="string", example="male"),
     *                         @OA\Property(property="birth_date", type="integer", example=20200404),
     *                         @OA\Property(property="user_role", type="string", example="user"),
     *                         @OA\Property(property="profile_photo_url", type="string", example="https://s3.ap-northeast-2.amazonaws.com/s3.joop/zodiacs/1.png"),
     *                         @OA\Property(property="is_active", type="boolean", example=true),
     *                         @OA\Property(property="is_marketing_agreed", type="boolean", example=false),
     *                         @OA\Property(property="last_login_at", type="string", example="2025-03-13T16:22:09.000000Z"),
     *                         @OA\Property(property="currency", type="integer", example=1),
     *                         @OA\Property(property="created_at", type="string", example="2021-01-01 00:00:00"),
     *                         @OA\Property(property="updated_at", type="string", example="2021-01-01 00:00:00"),
     *                     ),
     *                 ),
     *                 @OA\Property(property="meta", type="object",
     *                     @OA\Property(property="timestamp", type="string"),
     *                     @OA\Property(property="processing_time", type="integer"),
     *                     @OA\Property(property="pagination", type="object",
     *                         @OA\Property(property="current_page", type="integer"),
     *                         @OA\Property(property="last_page", type="integer"),
     *                         @OA\Property(property="per_page", type="integer"),
     *                         @OA\Property(property="total", type="integer")
     *                     ),
     *                 ),
     *             ),
     *         ),
     *     ),
     *     @OA\Response(response=401, description="인증 실패"),
     *     @OA\Response(response=500, description="서버 오류")
     * )
     */
    public function index(UserFilterRequest $request): JsonResponse
    {
        try {
            // 디버깅: 컨트롤러에서 요청 파라미터 로깅
            Log::debug('Admin UserController: index method called', ['request' => $request->all()]);

            $filters = $request->validated();
            $perPage = (int) $request->input('per_page', 15);
            $page = (int) $request->input('page', 1);

            $users = $this->userService->getAllUsers($filters, $perPage, $page);

            $meta = ApiResponse::getPaginationMeta($users);

            return ApiResponse::success(UserResource::collection($users), $meta);
        } catch (\Exception $e) {
            Log::error('Error in UserController::index', [
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'request' => $request->all()
            ]);

            return ApiResponse::error(null, '사용자 목록을 불러오는 중 오류가 발생했습니다.');
        }
    }

    /**
     * @OA\Get(
     *     path="/api/admin/users/{id}",
     *     summary="사용자 상세 조회",
     *     tags={"Admin Users"},
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="성공",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="success"),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="id", type="integer", example=1),
     *                 @OA\Property(property="name", type="string", example="홍길동"),
     *                 @OA\Property(property="nickname", type="string", example="닉네임"),
     *                 @OA\Property(property="email", type="string", example="test@example.com"),
     *                 @OA\Property(property="phone_number", type="string", example="01011111133"),
     *                 @OA\Property(property="gender", type="string", example="male"),
     *                 @OA\Property(property="birth_date", type="integer", example=20200404),
     *                 @OA\Property(property="lunar_birth_date", type="integer", example=20200312),
     *                 @OA\Property(property="is_leap_month", type="integer", example=0),
     *                 @OA\Property(property="referral_code", type="string", example="BDCL4FHL"),
     *                 @OA\Property(property="user_role", type="string", example="user"),
     *                 @OA\Property(property="provider", type="string", example="email"),
     *                 @OA\Property(property="profile_photo_url", type="string", example="https://s3.ap-northeast-2.amazonaws.com/s3.joop/zodiacs/1.png"),
     *                 @OA\Property(property="social_nickname", type="string", example="null"),
     *                 @OA\Property(property="social_email", type="string", example="null"),
     *                 @OA\Property(property="is_active", type="boolean", example=true),
     *                 @OA\Property(property="is_marketing_agreed", type="boolean", example=false),
     *                 @OA\Property(property="last_login_at", type="string", example="2025-03-13T16:22:09.000000Z"),
     *                 @OA\Property(property="email_verified_at", type="string", example="null"),
     *                 @OA\Property(property="currency", type="integer", example=1),
     *                 @OA\Property(property="created_at", type="string", example="2021-01-01 00:00:00"),
     *                 @OA\Property(property="updated_at", type="string", example="2021-01-01 00:00:00")
     *             ),
     *             @OA\Property(property="meta", type="object",
     *                 @OA\Property(property="timestamp", type="string"),
     *                 @OA\Property(property="processing_time", type="integer")
     *             )
     *         )
     *     ),
     *     @OA\Response(response=401, description="인증 실패"),
     *     @OA\Response(response=404, description="사용자를 찾을 수 없음"),
     *     @OA\Response(response=500, description="서버 오류")
     * )
     */
    public function show(int $id): JsonResponse
    {
        try {
            Log::debug('Admin UserController: show method called', ['id' => $id]);

            $user = $this->userService->getUserById($id);

            if (!$user) {
                return ApiResponse::fail(null, '사용자를 찾을 수 없습니다.');
            }

            return ApiResponse::success(new UserDetailResource($user));
        } catch (\Exception $e) {
            Log::error('Error in UserController::show', [
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'id' => $id
            ]);

            return ApiResponse::error(null, '사용자 정보를 불러오는 중 오류가 발생했습니다.');
        }
    }

    /**
     * @OA\Get(
     *     path="/api/admin/users/profiles",
     *     summary="사용자 프로필 이미지 URL 목록 조회",
     *     tags={"Admin Users"},
     *     @OA\Response(
     *         response=200,
     *         description="성공",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="success"),
     *             @OA\Property(property="data", type="array",
     *                 @OA\Items(type="string", example="https://s3.ap-northeast-2.amazonaws.com/s3.joop/zodiacs/1.png")
     *             )
     *         )
     *     ),
     *     @OA\Response(response=401, description="인증 실패"),
     *     @OA\Response(response=500, description="서버 오류")
     * )
     */
    public function getProfiles(): JsonResponse
    {
        $profiles = $this->userService->getProfiles();
        return ApiResponse::success($profiles);
    }

    /**
     * @OA\Post(
     *     path="/api/admin/users/{id}",
     *     summary="사용자 정보 업데이트",
     *     tags={"Admin Users"},
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             @OA\Property(property="name", type="string", example="홍길동"),
     *             @OA\Property(property="nickname", type="string", example="닉네임"),
     *             @OA\Property(property="email", type="string", example="test@example.com"),
     *             @OA\Property(property="lunar_birth_date", type="integer", example=20200312),
     *             @OA\Property(property="is_leap_month", type="integer", example=0),
     *             @OA\Property(property="user_role", type="string", example="user"),
     *             @OA\Property(property="provider", type="string", example="email"),
     *             @OA\Property(property="profile_photo_url", type="string", example="https://s3.ap-northeast-2.amazonaws.com/s3.joop/zodiacs/1.png"),
     *             @OA\Property(property="social_nickname", type="string", example="null"),
     *             @OA\Property(property="social_email", type="string", example="null"),
     *             @OA\Property(property="is_active", type="integer", example=1),
     *             @OA\Property(property="is_marketing_agreed", type="integer", example=0),
     *             @OA\Property(property="_method", type="string", example="PUT"),
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="성공",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="success"),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="id", type="integer", example=1),
     *                 @OA\Property(property="name", type="string", example="홍길동"),
     *                 @OA\Property(property="nickname", type="string", example="닉네임"),
     *                 @OA\Property(property="email", type="string", example="test@example.com"),
     *                 @OA\Property(property="phone_number", type="string", example="01011111133"),
     *                 @OA\Property(property="gender", type="string", example="male"),
     *                 @OA\Property(property="birth_date", type="integer", example=20200404),
     *                 @OA\Property(property="lunar_birth_date", type="integer", example=20200312),
     *                 @OA\Property(property="is_leap_month", type="integer", example=0),
     *                 @OA\Property(property="referral_code", type="string", example="BDCL4FHL"),
     *                 @OA\Property(property="user_role", type="string", example="user"),
     *                 @OA\Property(property="provider", type="string", example="email"),
     *                 @OA\Property(property="profile_photo_url", type="string", example="https://s3.ap-northeast-2.amazonaws.com/s3.joop/zodiacs/1.png"),
     *                 @OA\Property(property="social_nickname", type="string", example="null"),
     *                 @OA\Property(property="social_email", type="string", example="null"),
     *                 @OA\Property(property="is_active", type="boolean", example=true),
     *                 @OA\Property(property="is_marketing_agreed", type="boolean", example=false),
     *                 @OA\Property(property="last_login_at", type="string", example="2025-03-13T16:22:09.000000Z"),
     *                 @OA\Property(property="email_verified_at", type="string", example="null"),
     *                 @OA\Property(property="created_at", type="string", example="2021-01-01 00:00:00"),
     *                 @OA\Property(property="updated_at", type="string", example="2021-01-01 00:00:00")
     *             ),
     *             @OA\Property(property="meta", type="object",
     *                 @OA\Property(property="timestamp", type="string"),
     *                 @OA\Property(property="processing_time", type="integer")
     *             )
     *         )
     *     ),
     *     @OA\Response(response=401, description="인증 실패"),
     *     @OA\Response(response=404, description="사용자를 찾을 수 없음"),
     *     @OA\Response(response=422, description="유효성 검증 실패"),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="id", type="integer", example=1),
     *                 @OA\Property(property="name", type="string", example="홍길동"),
     *                 @OA\Property(property="nickname", type="string", example="닉네임"),
     *                 @OA\Property(property="email", type="string", example="test@example.com"),
     *                 @OA\Property(property="phone_number", type="string", example="01011111133"),
     *                 @OA\Property(property="gender", type="string", example="male"),
     *                 @OA\Property(property="birth_date", type="integer", example=20200404),
     *                 @OA\Property(property="lunar_birth_date", type="integer", example=20200312),
     *                 @OA\Property(property="is_leap_month", type="integer", example=0),
     *                 @OA\Property(property="referral_code", type="string", example="BDCL4FHL"),
     *                 @OA\Property(property="user_role", type="string", example="user"),
     *                 @OA\Property(property="provider", type="string", example="email"),
     *                 @OA\Property(property="profile_photo_url", type="string", example="https://s3.ap-northeast-2.amazonaws.com/s3.joop/zodiacs/1.png"),
     *                 @OA\Property(property="social_nickname", type="string", example="null"),
     *                 @OA\Property(property="social_email", type="string", example="null"),
     *                 @OA\Property(property="is_active", type="boolean", example=true),
     *                 @OA\Property(property="is_marketing_agreed", type="boolean", example=false),
     *                 @OA\Property(property="last_login_at", type="string", example="2025-03-13T16:22:09.000000Z"),
     *                 @OA\Property(property="email_verified_at", type="string", example="null"),
     *                 @OA\Property(property="created_at", type="string", example="2021-01-01 00:00:00"),
     *                 @OA\Property(property="updated_at", type="string", example="2021-01-01 00:00:00")
     *             ),
     *             @OA\Property(property="meta", type="object",
     *                 @OA\Property(property="timestamp", type="string"),
     *                 @OA\Property(property="processing_time", type="integer")
     *             )
     *         )
     *     ),
     *     @OA\Response(response=401, description="인증 실패"),
     *     @OA\Response(response=404, description="사용자를 찾을 수 없음"),
     *     @OA\Response(response=500, description="서버 오류")
     * )
     */
    public function update(UserUpdateRequest $request, int $id): JsonResponse
    {
        try {
            Log::debug('Admin UserController: update method called', ['id' => $id, 'request' => $request->all()]);

            $data = $request->validated();

            $user = $this->userService->getUserById($id);
            if (!$user) {
                return ApiResponse::fail(null, '사용자를 찾을 수 없습니다.');
            }

            $success = $this->userService->updateUser($id, $data);

            if (!$success) {
                return ApiResponse::fail(null, '사용자 정보 업데이트에 실패했습니다.');
            }

            // 업데이트 후 최신 정보 조회
            $updatedUser = $this->userService->getUserById($id);

            return ApiResponse::success('사용자가 활성화되었습니다.');
        } catch (\Exception $e) {
            Log::error('Error in UserController::update', [
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'id' => $id,
                'request' => $request->all()
            ]);

            return ApiResponse::error(null, '사용자 정보 업데이트 중 오류가 발생했습니다.');
        }
    }

    /**
     * @OA\Post(
     *     path="/api/admin/users/{id}/deactivate",
     *     summary="사용자 비활성화",
     *     tags={"Admin Users"},
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             @OA\Property(property="_method", type="string", example="PUT")
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="성공",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="success"),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="result", type="string", example="사용자가 성공적으로 비활성화되었습니다."),
     *                 @OA\Property(property="meta", type="object",
     *                     @OA\Property(property="timestamp", type="string"),
     *                     @OA\Property(property="processing_time", type="integer")
     *                 ),
     *             ),
     *         )
     *     ),
     *     @OA\Response(response=401, description="인증 실패"),
     *     @OA\Response(response=404, description="사용자를 찾을 수 없음"),
     *     @OA\Response(response=500, description="서버 오류")
     * )
     */
    public function deactivate(int $id): JsonResponse
    {
        try {
            Log::debug('Admin UserController: deactivate method called', ['id' => $id]);

            $user = $this->userService->getUserById($id);
            if (!$user) {
                return ApiResponse::fail(null, '사용자를 찾을 수 없습니다.');
            }

            $success = $this->userService->deactivateUser($id);

            if (!$success) {
                return ApiResponse::fail(null, '사용자 비활성화에 실패했습니다.');
            }

            return ApiResponse::success('사용자가 비활성화되었습니다.');
        } catch (\Exception $e) {
            Log::error('Error in UserController::deactivate', [
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'id' => $id
            ]);

            return ApiResponse::error(null, '사용자 비활성화 중 오류가 발생했습니다.');
        }
    }

    /**
     * @OA\Post(
     *     path="/api/admin/users/{id}/activate",
     *     summary="사용자 활성화",
     *     tags={"Admin Users"},
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             @OA\Property(property="_method", type="string", example="PUT")
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="성공",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="success"),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="result", type="string", example="사용자가 성공적으로 활성화되었습니다."),
     *                 @OA\Property(property="meta", type="object",
     *                     @OA\Property(property="timestamp", type="string"),
     *                     @OA\Property(property="processing_time", type="integer")
     *                 ),
     *             ),
     *         )
     *     ),
     *     @OA\Response(response=401, description="인증 실패"),
     *     @OA\Response(response=404, description="사용자를 찾을 수 없음"),
     *     @OA\Response(response=500, description="서버 오류")
     * )
     */
    public function activate(int $id): JsonResponse
    {
        try {
            Log::debug('Admin UserController: activate method called', ['id' => $id]);

            $user = $this->userService->getUserById($id);
            if (!$user) {
                return ApiResponse::fail(null, '사용자를 찾을 수 없습니다.');
            }

            $success = $this->userService->activateUser($id);

            if (!$success) {
                return ApiResponse::fail(null, '사용자 활성화에 실패했습니다.');
            }

            return ApiResponse::success(null, ['message' => '사용자가 성공적으로 활성화되었습니다.']);
        } catch (\Exception $e) {
            Log::error('Error in UserController::activate', [
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'id' => $id
            ]);

            return ApiResponse::error(null, '사용자 활성화 중 오류가 발생했습니다.');
        }
    }
}
