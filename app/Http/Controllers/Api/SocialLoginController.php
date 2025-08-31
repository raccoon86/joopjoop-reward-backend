<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use App\Models\User;
use App\Models\WithdrawUser;
use App\Services\Auth\AppleService;
use App\Services\Discord\DiscordService;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;
use Tymon\JWTAuth\Facades\JWTAuth;

class SocialLoginController extends Controller
{
    /**
     * @var DiscordService
     */
    private $discordService;

    /**
     * @var AppleService
     */
    private $appleService;

    public function __construct(
        DiscordService $discordService,
        AppleService $appleService
    ) {
        $this->discordService = $discordService;
        $this->appleService = $appleService;
    }

    /**
     * @OA\Get(
     *     path="/api/auth/social/{provider}/redirect",
     *     summary="소셜 로그인 URL 반환",
     *     tags={"Auth"},
     *     @OA\Parameter(
     *         name="provider",
     *         in="path",
     *         required=true,
     *         description="소셜 로그인 제공자 (kakao, google, apple 등)",
     *         @OA\Schema(type="string")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="소셜 로그인 URL 반환 성공",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="success"),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="result", type="object",
     *                     @OA\Property(property="url", type="string", example="https://kauth.kakao.com/oauth/authorize?...")
     *                 )
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=400,
     *         description="소셜 로그인 URL 생성 실패",
     *     )
     * )
     */
    public function getAuthUrl(string $provider): JsonResponse
    {
        try {
            $url = Socialite::driver($provider)->stateless()->redirect()->getTargetUrl();
            return ApiResponse::success(['url' => $url]);
        } catch (Exception $e) {
            Log::error('소셜 로그인 URL 생성 오류: ' . $e->getMessage());
            return ApiResponse::fail(null, '소셜 로그인 서비스에 연결할 수 없습니다.');
        }
    }

    /**
     * @OA\Post(
     *     path="/api/auth/social/{provider}/callback",
     *     summary="소셜 로그인 콜백 처리",
     *     tags={"Auth"},
     *     @OA\Parameter(
     *         name="provider",
     *         in="path",
     *         required=true,
     *         description="소셜 로그인 제공자 (kakao, google, apple 등)",
     *         @OA\Schema(type="string")
     *     ),
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             @OA\Property(property="access_token", type="string", description="액세스 토큰"),
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="소셜 로그인 성공",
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
     *     @OA\Response(
     *         response=400,
     *         description="소셜 로그인 처리 실패",
     *     )
     * )
     */
    public function handleCallback(string $provider, Request $request): JsonResponse
    {
        try {
            $accessToken = $request->input('access_token');

            // 소셜 제공자별 로그인 로직
            try {
                if ($provider === 'apple') {
                    $socialUser = $this->appleService->parseAccessToken($accessToken);
                    Log::info('소셜 로그인 사용자 정보 조회', [
                        'provider' => $provider,
                        'socialUser' => $socialUser
                    ]);
                } else {
                    $socialUser = Socialite::driver($provider)
                        ->stateless()
                        ->userFromToken($accessToken);
                }
            } catch (\Exception $e) {
                Log::error('소셜 로그인 사용자 정보 조회 실패', [
                    'provider' => $provider,
                    'error' => $e->getMessage()
                ]);
                return ApiResponse::fail(null, '소셜 로그인 인증에 실패했습니다. 토큰이 유효하지 않거나 만료되었을 수 있습니다.');
            }

            if (!$socialUser) {
                return ApiResponse::fail(null, '소셜 로그인 인증에 실패했습니다.');
            }

            // 탈퇴한 회원 확인
            $deletedUser = WithdrawUser::where('social_id', $socialUser->id)->first();
            if ($deletedUser) {
                $thirtyDaysAgo = now()->subDays(30);

                if ($deletedUser->date >= $thirtyDaysAgo) {
                    Log::warning('최근 30일 이내에 탈퇴한 회원', [
                        'social_id' => $socialUser->id,
                        'deleted_at' => $deletedUser->deleted_at
                    ]);
                    return ApiResponse::fail(null, "최근 30일 이내에 탈퇴한 회원입니다. 30일 이후에 다시 가입해주세요.");
                }
            }

            // 이미 존재하는 계정인지 확인
            $existsUser = User::where('email', $socialUser->email)
                        ->where('provider', '=', User::PROVIDER_EMAIL)
                        ->first();

            if ($existsUser) {
                return ApiResponse::fail(null, '이미 존재하는 계정입니다.');
            }

            // 소셜 ID로 사용자 찾기
            $user = User::where('provider', $provider)
                    ->where('social_id', $socialUser->id)
                    ->first();

            // 사용자가 없으면 새로 생성
            if (!$user) {
                $user = $this->createUser($socialUser, $provider);
                $user->currency()->create();
                // Discord 웹훅 알림 전송
                $this->discordService->sendSignupNotification($user);
            }

            // JWT 토큰 생성
            $token = JWTAuth::fromUser($user);
            $refreshToken = JWTAuth::fromUser($user, ['exp' => now()->addDays(30)->timestamp]);

            return $this->respondWithToken($token, $refreshToken, $user->id);

        } catch (Exception $e) {
            // 이미 존재하는 계정인지 확인
            $existsUser = User::where( 'email', $socialUser->email)->first();
            info('존재하는 계정' , [
                'existsUser' => $existsUser,
                'socialUser' => $socialUser
            ]);
            $provider = $existsUser->provider;
            if ($existsUser) {
                return ApiResponse::fail(null, '이미 존재하는 계정입니다. ' . $provider . ' 로그인 시도해주세요');
            }

            return ApiResponse::fail(null, '소셜 로그인 처리 중 오류가 발생했습니다.');
        }
    }

    /**
     * 소셜 로그인 사용자를 생성합니다.
     *
     * @param mixed $socialUser 소셜 사용자 객체
     * @param string $provider 소셜 제공자 (예: kakao)
     * @return User
     */
    private function createUser(object $socialUser, string $provider): User
    {
        // 소셜 사용자 객체 데이터 접근 방식 확인
        $socialId = $socialUser->id ?? null;
        $socialEmail = $socialUser->email ?? null;
        $socialData = [];

        // 소셜 제공자별 데이터 처리
        if ($provider === 'kakao') {
            $email = $socialEmail ?? ($socialId . '@kakao.com');
            $socialData = property_exists($socialUser, 'user') ? (is_array($socialUser->user) ? $socialUser->user : (array)$socialUser->user) : [];
        } else if ($provider === 'google') {
            $email = $socialEmail ?? ($socialId . '@google.com');
            $socialData = property_exists($socialUser, 'user') ? (is_array($socialUser->user) ? $socialUser->user : (array)$socialUser->user) : [];
        } else if ($provider === 'apple') {
            $email = $socialEmail ?? ($socialId . '@apple.com');
            $socialData = property_exists($socialUser, 'user') ? (is_array($socialUser->user) ? $socialUser->user : (array)$socialUser->user) : [];
        } else {
            // 기본 처리
            $email = $socialEmail ?? ($socialId . '@' . $provider . '.com');
            $socialData = property_exists($socialUser, 'user') ? (is_array($socialUser->user) ? $socialUser->user : (array)$socialUser->user) : [];
        }

        // 소셜 ID 확인
        if (!$socialId) {
            Log::error('소셜 ID가 없습니다', ['provider' => $provider]);
            throw new \Exception('소셜 로그인 사용자 ID를 확인할 수 없습니다.');
        }

        return User::create([
            'name' => $this->getName(),
            'nickname' => $this->getNickname(),
            'email' => $email,
            'password' => Hash::make(Str::random(16)), // 랜덤 비밀번호 생성
            'provider' => $provider,
            'social_id' => $socialId,
            'social_email' => $email,
            'referral_code' => $this->generateUniqueReferralCode(),
            'profile_photo_url' => "https://s3.ap-northeast-2.amazonaws.com/s3.joop/zodiacs/0.png",
            'social_data' => $socialData,
            'is_active' => true,
            'email_verified_at' => now(), // 소셜 로그인은 이미 검증된 것으로 간주
        ]);
    }

    /**
     * JWT 토큰 응답 생성
     *
     * @param string $token JWT 액세스 토큰
     * @param string $refreshToken JWT 리프레시 토큰
     * @param int $userId 사용자 ID
     * @return JsonResponse
     */
    protected function respondWithToken(string $token, string $refreshToken, int $userId): JsonResponse
    {
        $response = ApiResponse::success([
            'access_token' => $token,
            'token_type' => 'bearer',
            'expires_in' => config('jwt.ttl') * 60,
            'user_id' => $userId,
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

    private function getName(): string
    {
        do {
            $name = '줍줍_' . Str::random(12);
        } while (User::where('name', $name)->exists());

        return $name;
    }

    private function getNickname(): string
    {
        $prefixes = [
            '점치는', '띠보는', '사주보는', '운탓하는', '신내림', '부적쓰는',
            '복채내는', '운세보는', '길몽보는', '띠바꾸는', '기받는', '삼재피함',
            '별보는', '손금보는', '타로보는', '운뽑는', '궁합보는', '사주까는',
            '신점보는', '운명바꿈', '부적만듦', '운세뽑는', '띠따지는',
            '별자리봄', '길일찾음', '기운쌓음', '운명찾음', '점괘찢음', '점치는',
            '사주봄', '운길찾음', '별자리딴', '기운냄', '복받음',
            '사주풀음', '삼재고침', '운명찾음', '점괘봄', '신내림',
            '팔자고침', '사주바꿈', '명리풀음', '길몽기원', '띠분석',
            '운세풀음', '기운받음', '점괘읽음', '운명점침', '복채받음', '신점기원',
            '운명개척', '신점마법', '별자리해', '사주풀이', '타로카드',
            '부적제작', '복채나눔', '길흉판단', '궁합분석', '명리연구',
            '신통방술', '팔자풀이', '띠별운세', '삼재벗기', '점성해석',
            '주술결계', '관상분석', '역학연구', '신비한', '영험한',
            '날카로운', '귀신같은', '영적인', '통찰력', '선견자', '예지력',
            '운이좋은',
        ];

        $suffixes = [
            '치치', '우비', '호야', '토비', '드라', '슈르', '다다', '루미',
            '바나', '코코', '루키', '푸키' , '누리', '보리', '초코', '구름',
            '바다', '하늘', '미니', '토리', '두리', '까미', '루루', '모모',
            '쿠키', '초롱', '별이', '달이', '뭉치', '방울', '콩이', '꼬미',
            '쫑이', '땡이', '둥이', '파랑', '노랑', '하양', '까망', '달콤',
            '해피', '사랑', '쫀득', '호두', '마루', '산들', '초롱', '은별',
            '꽃송', '토담', '소라', '루나', '초록', '보라', '별밤', '햇살',
            '단비', '솔이', '조이', '디디', '키키', '리리', '해찬', '아리',
            '메리', '요미', '바람', '쿄쿄', '투투', '밀크', '포포', '자몽',
            '깜이', '다롱', '쥬니', '몽글', '랑이', '코코', '푸딩', '찹쌀',
            '복이', '치즈', '감자', '호빵', '순두', '탱이', '루리', '초이',
            '옹이', '민트', '달콩', '나비', '꼬꼬', '링고', '폴라', '봉봉',
            '짜리', '몽이', '방울', '미소', '깜냥', '투명', '아롱', '별솔',
            '강이', '나로', '찡이', '쪼리', '바리', '찰떡', '두리', '담이'
        ];

        do {
            $prefix = $prefixes[array_rand($prefixes)];
            $suffix = $suffixes[array_rand($suffixes)];
            $nickname = $prefix . $suffix;
        } while (User::where('nickname', $nickname)->exists());

        return $nickname;
    }
}
