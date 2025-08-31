<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Http\Requests\Auth\UpdateRequest;
use App\Http\Resources\Api\User\MeResource;
use App\Http\Responses\ApiResponse;
use App\Models\Invitation;
use App\Models\StampMission;
use App\Models\User;
use App\Repositories\UserRepository;
use App\Services\Auth\AuthService;
use App\Services\Fortune\FortuneMessageService;
use App\Services\Fortune\FortuneService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tymon\JWTAuth\Facades\JWTAuth;
use function Pest\Laravel\instance;

class AuthController extends Controller
{
    protected AuthService $authService;
    protected FortuneService $fortuneService;
    protected FortuneMessageService $fortuneMessageService;
    protected UserRepository $userRepository;

    public function __construct(
        AuthService $authService,
        FortuneService $fortuneService,
        FortuneMessageService $fortuneMessageService,
        UserRepository $userRepository
    ) {
        $this->authService = $authService;
        $this->fortuneService = $fortuneService;
        $this->fortuneMessageService = $fortuneMessageService;
        $this->userRepository = $userRepository;
    }

    /**
     * @OA\Post(
     *     path="/api/auth/certification",
     *     summary="본인 인증",
     *     tags={"Auth"},
     *     security={{"bearerAuth":{}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             @OA\Property(property="is_email", type="boolean", description="이메일 여부"),
     *             @OA\Property(property="is_marketing_agreed", type="boolean", description="마케팅 동의 여부"),
     *             @OA\Property(property="verification", type="string", description="본인 인증 ID")
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="본인 인증 성공",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="success"),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="result", type="object",
     *                     @OA\Property(property="provider", type="string", description="로그인 방식"),
     *                     @OA\Property(property="name", type="string", description="이름"),
     *                     @OA\Property(property="birth_date", type="string", description="생년월일"),
     *                     @OA\Property(property="phone_number", type="string", description="전화번호"),
     *                     @OA\Property(property="phone_token", type="string", description="본인 인증 ID")
     *                 ),
     *                 @OA\Property(property="meta", type="object",
     *                     @OA\Property(property="timestamp", type="string", example="2025-01-06T12:00:30Z"),
     *                     @OA\Property(property="processing_time", type="integer", example=35)
     *                 )
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=400,
     *         description="본인 인증 실패",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="fail"),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="result", type="null"),
     *                 @OA\Property(property="error", type="string", example="본인 인증에 실패했습니다."),
     *                 @OA\Property(property="meta", type="object",
     *                     @OA\Property(property="timestamp", type="string", example="2025-01-06T12:00:30Z"),
     *                     @OA\Property(property="processing_time", type="integer", example=35)
     *                 )
     *             )
     *         )
     *     )
     * )
     */
    public function certification(Request $request)
    {
        $result = $this->authService->certification($request);

        if (!$result['success']) {
            return ApiResponse::fail(null, $result['message']);
        }

        return ApiResponse::success($result['data']);
    }

    /**
     * @OA\Post(
     *     path="/api/auth/find-user",
     *     summary="본인 인증 후 유저 조회",
     *     tags={"Auth"},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             @OA\Property(property="verification", type="string", description="본인 인증 ID")
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="본인 인증 후 유저 조회 성공",
     *     )
     * )
     */
    public function findUser(Request $request)
    {
        \Log::debug('유저 조회 요청 시작', ['request' => $request->all()]);
        $verificationId = $request->verification;

        $portoneSecret = env('PORTONE_SECRET');
        \Log::debug('PortOne API 호출 준비', ['verification_id' => $verificationId]);

        $verificationResponse = Http::withHeaders([
            'Authorization' => "PortOne {$portoneSecret}"
        ])->get("https://api.portone.io/identity-verifications/{$verificationId}");

        if($verificationResponse->successful()) {
            \Log::debug('PortOne API 호출 성공', ['status' => $verificationResponse->status()]);

            $verificationData = $verificationResponse->body();
            $verificationData = json_decode($verificationData, true);
            \Log::debug('PortOne 응답 데이터', ['data' => $verificationData]);

            if($verificationData['status'] == 'VERIFIED') {
                \Log::debug('본인 인증 성공', ['status' => 'VERIFIED']);

                $phoneNumber = $verificationData['verifiedCustomer']['phoneNumber'];
                \Log::debug('전화번호로 유저 조회 시도', ['phone_number' => $phoneNumber]);

                $user = User::where('phone_number', $phoneNumber)->first();
                if (!$user) {
                    \Log::warning('유저를 찾을 수 없음', ['phone_number' => $phoneNumber]);
                    return ApiResponse::fail(null, '유저를 찾을 수 없습니다.');
                }

                \Log::debug('유저 조회 성공', ['user_id' => $user->id]);
                return ApiResponse::success(['email' => $user->email]);
            }
        }

        \Log::error('유저 조회 실패', ['response_status' => $verificationResponse->status()]);
        return ApiResponse::fail(null, '유저 조회에 실패했습니다.');
    }

    /**
     * @OA\Post(
     *     path="/api/auth/check-account",
     *     summary="유저 존재 여부 확인",
     *     tags={"Auth"},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             @OA\Property(property="verification", type="string", description="본인 인증 ID")
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="유저 존재 여부 확인 성공",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="success"),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="result", type="string", example="유저가 존재합니다."),
     *                 @OA\Property(property="meta", type="object",
     *                     @OA\Property(property="timestamp", type="string", example="2025-01-06T12:00:30Z"),
     *                     @OA\Property(property="processing_time", type="integer", example=35)
     *                 )
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=400,
     *         description="유저 존재 여부 확인 실패",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="fail"),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="result", type="null"),
     *                 @OA\Property(property="error", type="string", example="본인 인증에 실패했습니다.")
     *             )
     *         )
     *     )
     * )
     */
    public function checkAccount(Request $request)
    {
        \Log::debug('유저 조회 요청 시작', ['request' => $request->all()]);
        $verificationId = $request->verification;

        $portoneSecret = env('PORTONE_SECRET');
        \Log::debug('PortOne API 호출 준비', ['verification_id' => $verificationId]);

        $verificationResponse = Http::withHeaders([
            'Authorization' => "PortOne {$portoneSecret}"
        ])->get("https://api.portone.io/identity-verifications/{$verificationId}");

        if($verificationResponse->successful()) {
            $verificationData = $verificationResponse->body();
            $verificationData = json_decode($verificationData, true);
            \Log::debug('PortOne 응답 데이터', ['data' => $verificationData]);

            if($verificationData['status'] == 'VERIFIED') {
                $phoneNumber = $verificationData['verifiedCustomer']['phoneNumber'];
                \Log::debug('본인 인증 성공', ['status' => 'VERIFIED']);

                $isUserExists = User::where('phone_number', $phoneNumber)->exists();
                if (!$isUserExists) {
                    \Log::warning('유저를 찾을 수 없음', ['phone_number' => $phoneNumber]);
                    return ApiResponse::fail(null, '유저를 찾을 수 없습니다.');
                }

                return ApiResponse::success('유저가 존재합니다.');
            }
        } else {
            return ApiResponse::fail(null, '본인 인증에 실패했습니다.');
        }
    }

    /**
     * @OA\Post(
     *     path="/api/auth/reset-password",
     *     summary="비밀번호 재설정",
     *     tags={"Auth"},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             @OA\Property(property="verification", type="string", description="본인 인증 ID"),
     *             @OA\Property(property="password", type="string", description="비밀번호")
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="비밀번호 초기화 성공",
     *     )
     * )
     */
    public function resetPassword(Request $request)
    {
        \Log::debug('비밀번호 초기화 요청 시작', ['request' => $request->all()]);
        $verificationId = $request->verification;

        $portoneSecret = env('PORTONE_SECRET');
        \Log::debug('PortOne API 호출 준비', ['verification_id' => $verificationId]);

        $verificationResponse = Http::withHeaders([
            'Authorization' => "PortOne {$portoneSecret}"
        ])->get("https://api.portone.io/identity-verifications/{$verificationId}");

        if($verificationResponse->successful()) {
            \Log::debug('PortOne API 호출 성공', ['status' => $verificationResponse->status()]);

            $verificationData = $verificationResponse->body();
            $verificationData = json_decode($verificationData, true);
            \Log::debug('PortOne 응답 데이터', ['data' => $verificationData]);

            if($verificationData['status'] == 'VERIFIED') {
                \Log::debug('본인 인증 성공', ['status' => 'VERIFIED']);

                $phoneNumber = $verificationData['verifiedCustomer']['phoneNumber'];
                \Log::debug('전화번호로 유저 조회 시도', ['phone_number' => $phoneNumber]);

                $user = User::where('phone_number', $phoneNumber)->first();
                if (!$user) {
                    \Log::warning('유저를 찾을 수 없음', ['phone_number' => $phoneNumber]);
                    return ApiResponse::fail(null, '유저를 찾을 수 없습니다.');
                }

                $user->password = Hash::make($request->password);
                $user->save();
                return ApiResponse::success(['message' => '비밀번호가 재설정되었습니다.']);
            } else {
                return ApiResponse::fail(null, '본인 인증에 실패했습니다.');
            }
        }
    }

    /**
     * @OA\Post(
     *     path="/api/auth/register",
     *     summary="회원가입",
     *     tags={"Auth"},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             @OA\Property(property="email", type="string", format="email", description="이메일"),
     *             @OA\Property(property="password", type="string", format="password", description="비밀번호"),
     *             @OA\Property(property="name", type="string", description="이름"),
     *             @OA\Property(property="nickname", type="string", description="닉네임"),
     *             @OA\Property(property="phone_number", type="integer", description="전화번호"),
     *             @OA\Property(property="gender", type="string", enum={"male","female","other"}, description="성별"),
     *             @OA\Property(property="birth_date", type="integer", format="date", description="생년월일"),
     *             @OA\Property(property="is_marketing_agreed", type="boolean", description="마케팅 동의 여부"),
     *             @OA\Property(property="referral_code", type="string", description="추천 코드"),
     *             @OA\Property(property="provider", type="string", description="로그인 방식"),
     *             @OA\Property(property="phone_token", type="string", description="본인 인증 ID")
     *         )
     *     ),
     *     @OA\Response(
     *         response=201,
     *         description="회원가입 성공",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="success"),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="result", type="object",
     *                     @OA\Property(property="access_token", type="string", example="eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9..."),
     *                     @OA\Property(property="token_type", type="string", example="bearer"),
     *                     @OA\Property(property="expires_in", type="integer", example=3600)
     *                 ),
     *                 @OA\Property(property="meta", type="object",
     *                     @OA\Property(property="timestamp", type="string", example="2025-01-06T12:00:30Z"),
     *                     @OA\Property(property="processing_time", type="integer", example=35)
     *                 )
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=422,
     *         description="유효성 검사 실패",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="fail"),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="result", type="null"),
     *                 @OA\Property(property="error", type="string", example="필수 필드가 누락되었습니다.")
     *             )
     *         )
     *     )
     * )
     */
    public function register(RegisterRequest $request)
    {
        $result = $this->authService->register($request->validated());

        if (!$result['success']) {
            return ApiResponse::fail(null, $result['message']);
        }

        return $this->respondWithToken($result['token'], $result['refreshToken'], $result['user_id'])
            ->setStatusCode(201);
    }

    /**
     * @OA\Post(
     *     path="/api/auth/login",
     *     summary="로그인",
     *     tags={"Auth"},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"email","password"},
     *             @OA\Property(property="email", type="string", format="email"),
     *             @OA\Property(property="password", type="string", format="password")
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="로그인 성공",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="success"),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="result", type="object",
     *                     @OA\Property(property="access_token", type="string", example="eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9..."),
     *                     @OA\Property(property="expires_in", type="integer", example=3600),
     *                     @OA\Property(property="token_type", type="string", example="bearer"),
     *                 ),
     *                 @OA\Property(property="meta", type="object",
     *                     @OA\Property(property="timestamp", type="string", example="2025-01-06T12:00:30Z"),
     *                     @OA\Property(property="processing_time", type="integer", example=35)
     *                 )
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=400,
     *         description="유효성 검사 실패",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="fail"),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="result", type="null"),
     *                 @OA\Property(property="error", type="string", example="이메일 또는 비밀번호가 일치하지 않습니다.")
     *             )
     *         )
     *     )
     * )
     */
    public function login(LoginRequest $request)
    {
        $result = $this->authService->login($request->validated());

        if (!$result['success']) {
            return ApiResponse::fail(null, $result['message']);
        }

        return $this->respondWithToken($result['token'], $result['refreshToken']);
    }

    /**
     * @OA\Post(
     *     path="/api/auth/logout",
     *     summary="로그아웃",
     *     tags={"Auth"},
     *     security={{"bearerAuth":{}}},
     *     @OA\Response(
     *         response=200,
     *         description="로그아웃 성공",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="success"),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="result", type="null"),
     *                 @OA\Property(property="meta", type="object",
     *                     @OA\Property(property="timestamp", type="string", example="2025-01-06T12:00:30Z"),
     *                     @OA\Property(property="processing_time", type="integer", example=35)
     *                 )
     *             )
     *         )
     *     )
     * )
     */
    public function logout()
    {
        auth()->logout();

        return ApiResponse::success(['message' => '로그아웃되었습니다.'])
            ->withCookie(cookie()->forget('refresh_token'));
    }


    /**
     * @OA\Post(
     *     path="/api/auth/withdraw",
     *     summary="회원 탈퇴",
     *     tags={"Auth"},
     *     security={{"bearerAuth":{}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string", description="탈퇴 메시지")
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="회원 탈퇴 성공",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="success"),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="result", type="string", example="회원 탈퇴가 완료되었습니다."),
     *                 @OA\Property(property="meta", type="object",
     *                     @OA\Property(property="timestamp", type="string", example="2025-01-06T12:00:30Z"),
     *                     @OA\Property(property="processing_time", type="integer", example=35)
     *                 )
     *             )
     *         )
     *     ),
     *     @OA\Response(response=401, description="인증 실패")
     * )
     */
    public function withdraw(Request $request): JsonResponse
    {
        $result = $this->authService->withdraw($request->message);

        if (!$result['success']) {
            return ApiResponse::fail(null, $result['message'], 404);
        }

        return ApiResponse::success(['message' => $result['message']])
            ->withCookie(cookie()->forget('refresh_token'));
    }

    /**
     * @OA\Post(
     *     path="/api/auth/refresh",
     *     summary="액세스 토큰 재발급",
     *     tags={"Auth"},
     *     security={{"cookieAuth":{}}},
     *     @OA\Response(
     *         response=200,
     *         description="토큰 재발급 성공",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="success"),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="result", type="object",
     *                     @OA\Property(property="access_token", type="string"),
     *                     @OA\Property(property="token_type", type="string", example="bearer"),
     *                     @OA\Property(property="expires_in", type="integer", example=3600)
     *                 )
     *             )
     *         )
     *     ),
     *     @OA\Response(response=401, description="리프레시 토큰이 만료되었거나 유효하지 않습니다.")
     * )
     */
    public function refresh(Request $request): JsonResponse
    {
        $refreshToken = $request->cookie(key: 'refresh_token');

        if (!$refreshToken) {
            return ApiResponse::fail(null, '리프레시 토큰이 없습니다.', 401);
        }

        $result = $this->authService->refreshToken($refreshToken);

        if (!$result['success']) {
            return ApiResponse::fail(null, $result['message'], 401);
        }

        return $this->respondWithToken($result['token'], $result['refreshToken']);
    }
    /**
     * @OA\Get(
     *     path="/api/auth/me",
     *     summary="내 정보 조회",
     *     tags={"Auth"},
     *     security={{"bearerAuth":{}}},
     *     @OA\Response(
     *         response=200,
     *         description="내 정보 조회 성공",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="success"),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="result", type="object",
     *                     @OA\Property(property="user", type="object",
     *                         @OA\Property(property="id", type="integer", example=1),
     *                         @OA\Property(property="email", type="string", example="user@example.com"),
     *                         @OA\Property(property="name", type="string", example="홍길동"),
     *                         @OA\Property(property="nickname", type="string", example="길동이"),
     *                         @OA\Property(property="phone_number", type="string", example="01012345678"),
     *                         @OA\Property(property="profile", type="string", example="이미지 URL"),
     *                         @OA\Property(property="gender", type="string", example="male"),
     *                         @OA\Property(property="birth_date", type="string", example="19900101"),
     *                         @OA\Property(property="lunar_birth_date", type="string", example="19900101"),
     *                         @OA\Property(property="is_leap_month", type="boolean", example=false),
     *                         @OA\Property(property="points", type="integer", example=10000),
     *                         @OA\Property(property="tickets", type="integer", example=10),
     *                         @OA\Property(property="is_marketing_agreed", type="boolean", example=true),
     *                         @OA\Property(property="is_active", type="boolean", example=true),
     *                         @OA\Property(property="is_referral_used", type="boolean", example=false),
     *                         @OA\Property(property="is_phone_verified", type="boolean", example=false),
     *                         @OA\Property(property="referral_code", type="string", example="1234567890"),
     *                         @OA\Property(property="provider", type="string", example="email"),
     *                         @OA\Property(property="created_at", type="string", example="2025-01-06T12:00:30Z")
     *                     ),
     *                     @OA\Property(property="is_fortune_cookie", type="boolean", example=false),
     *                     @OA\Property(property="is_fortune", type="boolean", example=false),
     *                     @OA\Property(property="total_invited_users", type="integer", example=10),
     *                     @OA\Property(property="total_stamp_missions", type="integer", example=10),
     *                     @OA\Property(property="is_app_review", type="boolean", example=false),
     *                     @OA\Property(property="game", type="object",
     *                         @OA\Property(property="gem_count", type="integer", example=1),
     *                     ),
     *                 )
     *             ),
     *             @OA\Property(property="meta", type="object",
     *                 @OA\Property(property="timestamp", type="string", example="2025-01-06T12:00:30Z"),
     *                 @OA\Property(property="processing_time", type="integer", example=35)
     *             )
     *         )
     *     )
     * )
     */
    public function me()
    {
        // 목표 설정 달성 퍼센테이지
        $user = auth()->user();
        $isFortuneMessage = $this->fortuneMessageService->checkFortuneCookieMessage($user->id);
        $isFortune = $this->fortuneService->checkFortune($user->id);
        // 초대한 총 인원 수 조회
        $totalInvitedUsers = Invitation::where('user_id', $user->id)->count();
        $totalStampMissions = StampMission::where('user_id', $user->id)->where('is_completed', true)->count();

        $getRemainingAttempts = $user->userGemGame ? $user->userGemGame->getRemainingAttempts() : 30;
        return ApiResponse::success([
            'user' => new MeResource(auth()->user()),
            'is_fortune_cookie' => $isFortuneMessage,
            'is_fortune' => $isFortune,
            'total_invited_users' => $totalInvitedUsers,
            'total_stamp_missions' => $totalStampMissions,
            'is_app_review' => $user->appReview ? $user->appReview->is_reviewed : false,
            'game' => [
                'gem_count' => $getRemainingAttempts
            ],
        ]);
    }

    /**
     * @OA\Post(
     *     path="/api/auth/update-profile",
     *     summary="프로필 수정",
     *     tags={"Auth"},
     *     security={{"bearerAuth":{}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             @OA\Property(property="nickname", type="string", example="길동이"),
     *             @OA\Property(property="password", type="string", example="password"),
     *             @OA\Property(property="_method", type="string", example="PUT"),
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="프로필 수정 성공",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="success"),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="result", type="object",
     *                     @OA\Property(property="user", type="object",
     *                         @OA\Property(property="id", type="integer", example=1),
     *                         @OA\Property(property="email", type="string", example="user@example.com"),
     *                         @OA\Property(property="name", type="string", example="홍길동"),
     *                         @OA\Property(property="nickname", type="string", example="길동이"),
     *                         @OA\Property(property="phone_number", type="string", example="01012345678"),
     *                         @OA\Property(property="profile", type="string", example="이미지 URL"),
     *                         @OA\Property(property="gender", type="string", example="male"),
     *                         @OA\Property(property="birth_date", type="string", example="19900101"),
     *                     ),
     *                 ),
     *                 @OA\Property(property="meta", type="object",
     *                     @OA\Property(property="timestamp", type="string", example="2025-01-06T12:00:30Z"),
     *                     @OA\Property(property="processing_time", type="integer", example=35)
     *                 )
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=400,
     *         description="프로필 수정 실패",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="fail"),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="error", type="string", example="프로필 수정 실패")
     *             )
     *         )
     *     )
     * )
     */
    public function updateProfile(UpdateRequest $request)
    {
        $user = auth()->user();
        $user->update($request->validated());
        return ApiResponse::success($user);
    }

    /**
     * @OA\Get(
     *     path="/api/auth/check-nickname",
     *     summary="닉네임 중복 체크",
     *     tags={"Auth"},
     *     @OA\Parameter(
     *         name="nickname",
     *         in="query",
     *         required=true,
     *         @OA\Schema(type="string")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="닉네임 사용 가능",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="success"),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="is_available", type="boolean", example=true),
     *                 @OA\Property(property="meta", type="object",
     *                     @OA\Property(property="timestamp", type="string", example="2025-01-06T12:00:30Z"),
     *                     @OA\Property(property="processing_time", type="integer", example=35)
     *                 )
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=409,
     *         description="닉네임 중복",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="fail"),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="is_available", type="boolean", example=false),
     *                 @OA\Property(property="error", type="string", example="닉네임이 이미 사용 중입니다.")
     *             )
     *         )
     *     )
     * )
     */
    public function checkNickname(Request $request)
    {
        $nickname = $request->query('nickname');

        // 닉네임 중복 체크
        $exists = User::where('nickname', $nickname)->exists();

        if ($exists) {
            return ApiResponse::fail(null, '닉네임이 이미 사용 중입니다.')
                ->setStatusCode(409);
        }

        return ApiResponse::success(['is_available' => true]);
    }

    /**
     * @OA\Post(
     *     path="/api/auth/birth-info",
     *     summary="생년월일 정보 조회",
     *     tags={"Auth"},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"birth_date"},
     *             @OA\Property(property="birth_date", type="string", example="19900101"),
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="생년월일 정보 조회 성공",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="success"),
     *             @OA\Property(
     *                 property="data",
     *                 type="object",
     *                 @OA\Property(property="solar_date", type="string", example="1990-01-01"),
     *                 @OA\Property(property="lunar_date", type="string", example="1989-12-05"),
     *                 @OA\Property(property="is_leap_month", type="boolean", example=false),
     *                 @OA\Property(
     *                     property="korean_ganji",
     *                     type="object",
     *                     @OA\Property(property="year", type="string", example="경오년"),
     *                     @OA\Property(property="month", type="string", example="병인월"),
     *                     @OA\Property(property="day", type="string", example="갑진일")
     *                 ),
     *                 @OA\Property(property="zodiac", type="string", example="말")
     *             )
     *         )
     *     )
     * )
     */
    public function getBirthInfo(Request $request): JsonResponse
    {
        try {
            $birthDate = $request->input('birth_date');

            $birthInfo = $this->lunarCalendarService->getBirthInfo($birthDate);

            return ApiResponse::success($birthInfo);
        } catch (\Exception $e) {
            return ApiResponse::fail(null, $e->getMessage());
        }
    }

    /**
     * @OA\Post(
     *     path="/api/auth/use-referral-code",
     *     summary="초대 코드 사용",
     *     tags={"Auth"},
     *     security={{"bearerAuth":{}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"referral_code"},
     *             @OA\Property(property="referral_code", type="string", example="ABCD1234", description="초대 코드")
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="초대 코드 적용 성공",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="success"),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="result", type="object",
     *                     @OA\Property(property="message", type="string", example="초대 코드가 성공적으로 적용되었습니다."),
     *                     @OA\Property(property="points_earned", type="integer", example=1000)
     *                 ),
     *                 @OA\Property(property="meta", type="object",
     *                     @OA\Property(property="timestamp", type="string", example="2025-01-06T12:00:30Z"),
     *                     @OA\Property(property="processing_time", type="integer", example=35)
     *                 )
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=400,
     *         description="초대 코드 적용 실패",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="fail"),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="result", type="null"),
     *                 @OA\Property(property="error", type="string", example="유효하지 않은 초대 코드입니다.")
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=409,
     *         description="이미 초대 코드를 사용했습니다",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="fail"),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="result", type="null"),
     *                 @OA\Property(property="error", type="string", example="이미 초대 코드를 사용했습니다.")
     *             )
     *         )
     *     )
     * )
     */
    public function useReferralCode(Request $request): JsonResponse
    {
        \Log::debug('초대 코드 사용 요청 시작', ['request' => $request->all()]);

        $request->validate([
            'referral_code' => 'required|string'
        ]);

        $result = $this->authService->useReferralCode($request->referral_code);

        if (!$result['success']) {
            return ApiResponse::fail(null, $result['message']);
        }

        return ApiResponse::success($result['message']);
    }

    /**
     * JWT 토큰 응답 생성
     */
    protected function respondWithToken($token, $refreshToken, $userId = null)
    {
        $tokenResponse = $this->authService->createTokenResponse($token, $refreshToken);

        $response = ApiResponse::success([
            'access_token' => $tokenResponse['access_token'],
            'token_type' => $tokenResponse['token_type'],
            'expires_in' => $tokenResponse['expires_in'],
            'user_id' => $userId ?? auth()->id(),
        ]);

        $isProduction = app()->environment('production');

        return $response->withCookie(cookie(
            'refresh_token',
            $refreshToken,
            60 * 24 * 30,
            '/',
            null,
            $isProduction,
            true,
            false,
            'Lax'
        ));
    }

    private function generateUniqueReferralCode(): string
    {
        do {
            $code = strtoupper(Str::random(8));
        } while (User::where('referral_code', $code)->exists());

        return $code;
    }
}
